<?php

namespace App\Http\Controllers\Vendor;

use App\Exceptions\LedgerException;
use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Student;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Move money between siblings, only on the parent's request. */
class TransferController extends Controller
{
    public function create(Request $request): View
    {
        $family = $request->filled('family')
            ? Family::current()->with(['students' => fn ($q) => $q->active()->orderBy('first_name'), 'guardians'])->findOrFail($request->integer('family'))
            : null;

        $results = ! $family && $request->filled('q')
            ? Student::active()->search($request->string('q'))->with('family')->limit(20)->get()->unique('family_id')
            : collect();

        return view('vendor.transfer', ['family' => $family, 'results' => $results]);
    }

    public function store(Request $request, LedgerService $ledger, ParentNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'integer', 'different:to'],
            'to' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
            'parent_request' => ['required', 'string', 'max:255'],
        ], ['from.different' => 'Choose two different children.', 'parent_request.required' => "Record how the parent asked (e.g. 'Email from Mrs Persaud, 11 Dec')."]);

        $from = Student::findOrFail($data['from']);
        $to = Student::findOrFail($data['to']);

        try {
            [$out, $in] = $ledger->transfer($from, $to, (int) $data['amount'], $request->user(), $data['parent_request']);
        } catch (LedgerException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        $notifier->transfer($out, $in);

        return redirect()->route('vendor.transfer.create', ['family' => $from->family_id])
            ->with('status', "Moved {$in->reference}: {$from->first_name} → {$to->first_name}. The parent has been emailed.");
    }
}
