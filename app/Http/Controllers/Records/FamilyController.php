<?php

namespace App\Http\Controllers\Records;

use App\Enums\LedgerType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Family;
use App\Models\Guardian;
use App\Models\LedgerEntry;
use App\Rules\ValidFamilyCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Families group siblings under one FAMILYNAME-F## code and hold up to two
 * guardians who receive the emails. Only the GIA Super Admin changes them.
 */
class FamilyController extends Controller
{
    public const MAX_GUARDIANS = 2;

    public function index(Request $request): View
    {
        $archived = $request->input('show') === 'archived';

        $families = Family::withCount('students')
            ->with(['guardians' => fn ($q) => $q->orderByDesc('is_primary')])
            ->withSum('students as balance_total', 'balance')
            ->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->string('q'));
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('surname', 'like', $like)
                    ->orWhereHas('guardians', fn ($g) => $g->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->orderBy('surname')->orderBy('code')
            ->paginate(50)->withQueryString();

        return view('records.families.index', [
            'families' => $families,
            'archived' => $archived,
            'money' => $request->user()->role->canSeeMoney(),
            'canManage' => $request->user()->role->canManageRecords(),
        ]);
    }

    public function show(Request $request, Family $family): View|StreamedResponse
    {
        $money = $request->user()->role->canSeeMoney();
        $family->load(['guardians' => fn ($q) => $q->orderByDesc('is_primary'), 'students' => fn ($q) => $q->orderBy('first_name')]);

        [$from, $to] = $this->range($request);
        $type = $request->input('type');

        $activity = collect();
        if ($money) {
            $activity = LedgerEntry::with('student', 'user')
                ->whereIn('student_id', $family->students()->withTrashed()->pluck('id'))
                ->whereBetween('created_at', [$from->startOfDay()->utc(), $to->endOfDay()->utc()])
                ->when($request->filled('student'), fn ($q) => $q->where('student_id', $request->integer('student')))
                ->when($type === 'top_up', fn ($q) => $q->where('type', LedgerType::TopUp))
                ->when($type === 'sale', fn ($q) => $q->whereIn('type', [LedgerType::Sale, LedgerType::Void]))
                ->when($type === 'transfer', fn ($q) => $q->whereIn('type', [LedgerType::TransferIn, LedgerType::TransferOut]))
                ->latest('id')->limit(500)->get();

            if ($request->query('export') === 'csv') {
                return $this->csv($family, $activity);
            }
        }

        return view('records.families.show', [
            'family' => $family,
            'money' => $money,
            'activity' => $activity,
            'from' => $from,
            'to' => $to,
            'canManage' => $request->user()->role->canManageRecords(),
        ]);
    }

    public function create(): View
    {
        return view('records.families.form', ['family' => new Family, 'guardians' => collect()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $family = DB::transaction(function () use ($data) {
            $family = Family::create(['code' => $data['code'], 'surname' => $data['surname']]);
            $this->syncGuardians($family, $data['guardians']);
            AuditLog::record('family.created', $family);

            return $family;
        });

        return redirect()->route('families.show', $family)->with('status', "Family {$family->code} added. Add the children next.");
    }

    public function edit(Family $family): View
    {
        return view('records.families.form', ['family' => $family, 'guardians' => $family->guardians()->orderByDesc('is_primary')->get()]);
    }

    public function update(Request $request, Family $family): RedirectResponse
    {
        $data = $this->validated($request, $family);
        $oldCode = $family->code;

        DB::transaction(function () use ($family, $data) {
            $family->update(['code' => $data['code'], 'surname' => $data['surname']]);
            $this->syncGuardians($family, $data['guardians']);
        });

        AuditLog::record('family.updated', $family, $oldCode !== $family->code ? ['code' => ['from' => $oldCode, 'to' => $family->code]] : []);
        $note = $oldCode !== $family->code ? " The family ID changed from {$oldCode} to {$family->code}; student stickers are not affected." : '';

        return redirect()->route('families.show', $family)->with('status', 'Saved.'.$note);
    }

    public function archive(Family $family): RedirectResponse
    {
        $restore = $family->isArchived();
        $family->update(['archived_at' => $restore ? null : now()]);
        AuditLog::record($restore ? 'family.restored' : 'family.archived', $family);

        return back()->with('status', $restore ? "{$family->code} restored." : "{$family->code} archived. It no longer appears in pickers; history is kept.");
    }

    public function destroy(Family $family): RedirectResponse
    {
        if ($family->students()->exists()) {
            return back()->withErrors(['delete' => "{$family->code} still has students on record. Archive the family instead."]);
        }

        AuditLog::record('family.deleted', $family, ['code' => $family->code]);
        $family->guardians()->delete();
        $family->delete();

        return redirect()->route('families.index')->with('status', "{$family->code} deleted.");
    }

    /** @return array{code: string, surname: string, guardians: array<int, array<string, mixed>>} */
    private function validated(Request $request, ?Family $family = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', new ValidFamilyCode($family?->id)],
            'surname' => ['required', 'string', 'max:100'],
            'guardians' => ['required', 'array', 'min:1', 'max:'.self::MAX_GUARDIANS],
            'guardians.*.name' => ['nullable', 'string', 'max:255'],
            'guardians.*.relationship' => ['nullable', 'string', 'max:64'],
            'guardians.*.email' => ['nullable', 'email', 'max:255'],
            'guardians.*.phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
        ], [
            'guardians.*.phone.regex' => 'Enter the phone with its country code, e.g. +592 600 1234.',
            'guardians.*.email.email' => 'Enter a valid email address.',
        ]);

        // Drop blank guardian rows; the first filled one is the primary contact.
        $guardians = collect($data['guardians'])
            ->filter(fn ($g) => filled($g['name'] ?? null) || filled($g['email'] ?? null))
            ->values();

        $errors = [];
        foreach ($guardians as $i => $g) {
            if (blank($g['name'] ?? null)) {
                $errors["guardians.{$i}.name"] = 'Enter the guardian’s name.';
            }
        }
        if ($guardians->isEmpty() || blank($guardians[0]['email'] ?? null)) {
            $errors['guardians.0.email'] = 'The primary guardian needs an email address for balance and top-up emails.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $data['guardians'] = $guardians->all();

        return $data;
    }

    private function syncGuardians(Family $family, array $guardians): void
    {
        $family->guardians()->delete();

        foreach ($guardians as $i => $g) {
            Guardian::create([
                'family_id' => $family->id,
                'name' => $g['name'],
                'relationship' => $g['relationship'] ?? null,
                'email' => isset($g['email']) ? strtolower($g['email']) : null,
                'phone' => $g['phone'] ?? null,
                'is_primary' => $i === 0,
            ]);
        }
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} in the school's time zone */
    private function range(Request $request): array
    {
        $tz = config('app.timezone');
        $parse = fn ($v, $fallback) => rescue(fn () => $v ? CarbonImmutable::parse($v, $tz) : $fallback, $fallback, false);
        $to = $parse($request->input('to'), CarbonImmutable::now($tz));
        $from = $parse($request->input('from'), $to->subDays(30));

        return $from->greaterThan($to) ? [$to, $from] : [$from, $to];
    }

    private function csv(Family $family, $entries): StreamedResponse
    {
        $tz = config('app.timezone');

        return response()->streamDownload(function () use ($entries, $tz) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'Student', 'Type', 'Item', 'Reference', 'Amount (G$)', 'Balance after']);
            foreach ($entries as $e) {
                $at = $e->created_at->timezone($tz);
                fputcsv($out, [$at->toDateString(), $at->format('H:i'), $e->student?->full_name, $e->type->value, $e->item, $e->reference, $e->amount, $e->balance_after]);
            }
            fclose($out);
        }, strtolower($family->code).'-activity.csv', ['Content-Type' => 'text/csv']);
    }
}
