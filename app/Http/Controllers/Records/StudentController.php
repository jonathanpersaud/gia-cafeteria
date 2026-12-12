<?php

namespace App\Http\Controllers\Records;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\LedgerEntry;
use App\Models\Student;
use App\Rules\ValidFamilyCode;
use App\Services\PhotoService;
use App\Support\FamilyCode;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Student records. GIA Super Admin: full add/edit/archive/delete.
 * Health clinic: view (no money), edit allergies, photos. Vendor manager: view, food preference.
 */
class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'active');

        $students = Student::with('family')
            ->when($status === 'archived', fn ($q) => $q->where('status', StudentStatus::Archived))
            ->when($status === 'withdrawn', fn ($q) => $q->where('status', StudentStatus::Withdrawn))
            ->when($status === 'active', fn ($q) => $q->where('status', StudentStatus::Active))
            ->when($status === 'on_hold' && $this->money($request), fn ($q) => $q->active()->whereNotNull('held_at'))
            ->when($status === 'negative' && $this->money($request), fn ($q) => $q->active()->where('balance', '<', 0))
            ->when($request->filled('class'), fn ($q) => $q->where('class_name', $request->string('class')))
            ->when($request->filled('q'), fn ($q) => $q->search($request->string('q')))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(50)->withQueryString();

        return view('records.students.index', [
            'students' => $students,
            'classes' => Student::whereNotNull('class_name')->distinct()->orderBy('class_name')->pluck('class_name'),
            'status' => $status,
            'money' => $this->money($request),
        ]);
    }

    public function show(Request $request, Student $student): View
    {
        $money = $this->money($request);

        return view('records.students.show', [
            'student' => $student->load('family.guardians', 'family.students'),
            'money' => $money,
            'statement' => $money ? LedgerEntry::with('user')->where('student_id', $student->id)->latest('id')->limit(100)->get() : collect(),
            'role' => $request->user()->role,
        ]);
    }

    public function create(Request $request): View
    {
        $family = $request->filled('family') ? Family::current()->findOrFail($request->integer('family')) : null;

        return view('records.students.create', ['family' => $family, 'families' => Family::current()->orderBy('code')->get(['id', 'code', 'surname'])]);
    }

    public function store(Request $request, PhotoService $photos): RedirectResponse
    {
        $newFamily = $request->input('family_mode') === 'new';
        if ($request->filled('family_code')) {
            $request->merge(['family_code' => strtoupper(trim((string) $request->input('family_code')))]);
        }

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:32'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:15360'],
            'family_mode' => ['required', 'in:existing,new'],
            'family_id' => [Rule::requiredIf(! $newFamily), 'nullable', 'integer', 'exists:families,id'],
            'family_code' => [Rule::requiredIf($newFamily), 'nullable', 'string', $newFamily ? new ValidFamilyCode : 'nullable'],
            'guardian_name' => [Rule::requiredIf($newFamily), 'nullable', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', 'string', 'max:64'],
            'guardian_email' => [Rule::requiredIf($newFamily), 'nullable', 'email', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
        ], ['guardian_phone.regex' => 'Enter the phone with its country code, e.g. +592 600 1234.']);

        $student = DB::transaction(function () use ($data, $newFamily) {
            if ($newFamily) {
                $family = Family::create(['code' => strtoupper($data['family_code']), 'surname' => $data['last_name']]);
                Guardian::create([
                    'family_id' => $family->id, 'name' => $data['guardian_name'], 'relationship' => $data['guardian_relationship'] ?? null,
                    'email' => strtolower($data['guardian_email']), 'phone' => $data['guardian_phone'] ?? null, 'is_primary' => true,
                ]);
                AuditLog::record('family.created', $family);
            } else {
                $family = Family::current()->findOrFail($data['family_id']);
            }

            $duplicate = $family->students()->whereRaw('LOWER(first_name) = ?', [mb_strtolower($data['first_name'])])
                ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($data['last_name'])])->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['first_name' => "{$data['first_name']} {$data['last_name']} is already in {$family->code}."]);
            }

            $student = Student::create([
                'student_code' => Student::nextCode(),
                'family_id' => $family->id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'class_name' => $data['class_name'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'status' => StudentStatus::Active,
            ]);
            AuditLog::record('student.created', $student, ['family' => $family->code]);

            return $student;
        });

        if ($request->hasFile('photo')) {
            $this->savePhoto($student, $request, $photos);
        }

        return redirect()->route('students.show', $student)->with('status', "{$student->full_name} added as {$student->student_code}. They need a barcode sticker.");
    }

    public function edit(Student $student): View
    {
        return view('records.students.edit', ['student' => $student, 'families' => Family::current()->orderBy('code')->get(['id', 'code', 'surname'])]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::enum(StudentStatus::class)],
            'family_id' => ['required', 'integer', 'exists:families,id'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'sticker_issued' => ['sometimes', 'boolean'],
        ]);

        $before = $student->only(['first_name', 'last_name', 'class_name', 'family_id', 'allergies']) + ['status' => $student->status->value];

        $student->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'class_name' => $data['class_name'] ?? null,
            'status' => StudentStatus::from($data['status']),
            'family_id' => $data['family_id'],
            'allergies' => $data['allergies'] ?? null,
            'sticker_issued_at' => $request->boolean('sticker_issued') ? ($student->sticker_issued_at ?? now()) : null,
        ])->save();

        $after = $student->only(['first_name', 'last_name', 'class_name', 'family_id', 'allergies']) + ['status' => $student->status->value];
        AuditLog::record('student.updated', $student, ['before' => array_diff_assoc($before, $after), 'after' => array_diff_assoc($after, $before)]);

        return redirect()->route('students.show', $student)->with('status', 'Saved.');
    }

    /** Clinic and admin: allergies. Admin and vendor: food preference note. */
    public function updateNotes(Request $request, Student $student): RedirectResponse
    {
        $role = $request->user()->role;
        $rules = [];

        if ($role->canEditAllergies()) {
            $rules['allergies'] = ['nullable', 'string', 'max:1000'];
        }

        if ($role->canEditFoodPreference()) {
            $rules['food_preference'] = ['nullable', 'string', 'max:1000'];
        }

        abort_if($rules === [], 403);
        $data = $request->validate($rules);
        $before = $student->only(array_keys($data));
        $student->update($data);
        AuditLog::record('student.notes_updated', $student, ['before' => $before, 'after' => $student->only(array_keys($data))]);

        return back()->with('status', 'Saved.');
    }

    public function archive(Request $request, Student $student): RedirectResponse
    {
        $restore = $student->status === StudentStatus::Archived;
        $student->update(['status' => $restore ? StudentStatus::Active : StudentStatus::Archived]);
        AuditLog::record($restore ? 'student.restored' : 'student.archived', $student);

        return back()->with('status', $restore ? "{$student->full_name} restored." : "{$student->full_name} archived. Their balance and history are kept.");
    }

    /** Withdrawn: left the school. Can't buy; kept for the record. Toggle back to reinstate. */
    public function withdraw(Request $request, Student $student): RedirectResponse
    {
        $reinstate = $student->status === StudentStatus::Withdrawn;
        $student->update(['status' => $reinstate ? StudentStatus::Active : StudentStatus::Withdrawn]);
        AuditLog::record($reinstate ? 'student.reinstated' : 'student.withdrawn', $student);

        return back()->with('status', $reinstate ? "{$student->full_name} reinstated." : "{$student->full_name} withdrawn. Their balance and history are kept.");
    }

    public function destroy(Request $request, Student $student, PhotoService $photos): RedirectResponse
    {
        if ($student->balance !== 0) {
            return back()->withErrors(['delete' => "{$student->full_name} still has a balance of ".Money::format($student->balance).'. Settle it to zero first, or archive instead.']);
        }

        $photos->delete($student);
        $student->update(['photo_path' => null]);
        $student->delete();
        AuditLog::record('student.deleted', $student, ['code' => $student->student_code, 'name' => $student->full_name]);

        return redirect()->route('students.index')->with('status', "{$student->full_name} deleted. Past sales stay in the transaction history.");
    }

    public function uploadPhoto(Request $request, Student $student, PhotoService $photos): RedirectResponse
    {
        abort_unless($request->user()->role->canUploadPhotos(), 403);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360']]);

        return $this->savePhoto($student, $request, $photos)
            ? back()->with('status', 'Photo saved.')
            : back()->withErrors(['photo' => 'That file is not a picture we can read. Use a JPG, PNG or WebP.']);
    }

    public function deletePhoto(Request $request, Student $student, PhotoService $photos): RedirectResponse
    {
        abort_unless($request->user()->role->canUploadPhotos(), 403);
        $photos->delete($student);
        $student->update(['photo_path' => null]);
        AuditLog::record('student.photo_removed', $student);

        return back()->with('status', 'Photo removed.');
    }

    /** Streams the private photo to any signed-in staff member (including the counter). */
    public function photo(Student $student, PhotoService $photos): Response
    {
        abort_unless($student->photo_path && $photos->disk()->exists($student->photo_path), 404);

        return response($photos->disk()->get($student->photo_path), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function suggestFamilyCode(Request $request): array
    {
        return ['code' => FamilyCode::suggest((string) $request->query('surname', ''))];
    }

    private function savePhoto(Student $student, Request $request, PhotoService $photos): bool
    {
        try {
            $path = $photos->store($student, $request->file('photo'));
        } catch (RuntimeException) {
            return false;
        }

        $student->update(['photo_path' => $path]);
        AuditLog::record('student.photo_uploaded', $student);

        return true;
    }

    private function money(Request $request): bool
    {
        return $request->user()->role->canSeeMoney();
    }
}
