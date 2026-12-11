<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\PaymentMethod;
use App\Exceptions\LedgerException;
use App\Http\Controllers\Controller;
use App\Models\LedgerEntry;
use App\Models\Student;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vendor manager records money received from a parent, for one child or
 * split across siblings. The parent gets one receipt email with TU- numbers.
 */
class TopUpController extends Controller
{
    public function create(Request $request): View
    {
        $results = collect();
        $student = null;

        if ($request->filled('q')) {
            $results = Student::active()->search($request->string('q'))
                ->with('family')->orderBy('last_name')->orderBy('first_name')->limit(25)->get();
        }

        if ($request->filled('student')) {
            $student = Student::active()->with(['family.guardians', 'family.students' => fn ($q) => $q->active()->orderBy('first_name')])
                ->findOrFail($request->integer('student'));
        }

        return view('vendor.top-ups.create', [
            'results' => $results,
            'student' => $student,
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(Request $request, LedgerService $ledger, ParentNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $entries = $ledger->topUp(
                array_map('intval', array_filter($data['amounts'], fn ($a) => $a !== null)),
                PaymentMethod::from($data['method']),
                $request->user(),
                $data['note'] ?? null,
            );
        } catch (LedgerException $e) {
            return back()->withInput()->withErrors(['amounts' => $e->getMessage()]);
        }

        $notifier->topUpReceipt($entries);

        return redirect()->route('vendor.top-ups.receipt', ['ids' => $entries->pluck('id')->implode(',')]);
    }

    public function receipt(Request $request): View
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));

        $entries = LedgerEntry::with('student.family')
            ->whereKey($ids)
            ->where('type', 'top_up')
            ->get();

        abort_if($entries->isEmpty(), 404);

        return view('vendor.top-ups.receipt', ['entries' => $entries]);
    }
}
