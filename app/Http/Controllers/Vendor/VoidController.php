<?php

namespace App\Http\Controllers\Vendor;

use App\Exceptions\LedgerException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\VoidRequest;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Vendor manager approves or rejects void requests from counter staff. */
class VoidController extends Controller
{
    public function index(Request $request): View
    {
        $base = VoidRequest::with(['entry.student.family', 'requester', 'decider'])
            ->where('vendor_id', $request->user()->vendor_id);

        return view('vendor.voids', [
            'pending' => (clone $base)->where('status', VoidRequest::PENDING)->oldest()->get(),
            'recent' => (clone $base)->where('status', '!=', VoidRequest::PENDING)->latest('decided_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, VoidRequest $voidRequest, LedgerService $ledger, ParentNotifier $notifier): RedirectResponse
    {
        $this->authorizeVendor($request, $voidRequest);

        try {
            $void = DB::transaction(function () use ($request, $voidRequest, $ledger) {
                $locked = VoidRequest::whereKey($voidRequest->id)->lockForUpdate()->first();

                if ($locked->status !== VoidRequest::PENDING) {
                    throw new LedgerException('This request has already been decided.');
                }

                $void = $ledger->void($locked->entry, $request->user(), $locked->reason);
                $locked->update(['status' => VoidRequest::APPROVED, 'decided_by' => $request->user()->id, 'decided_at' => now()]);

                return $void;
            });
        } catch (LedgerException $e) {
            return back()->withErrors(['void' => $e->getMessage()]);
        }

        $notifier->saleVoided($void);

        return back()->with('status', 'Void approved. '.$void->student->first_name.' has been refunded.');
    }

    public function reject(Request $request, VoidRequest $voidRequest): RedirectResponse
    {
        $this->authorizeVendor($request, $voidRequest);
        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:255']]);

        $updated = VoidRequest::whereKey($voidRequest->id)->where('status', VoidRequest::PENDING)->update([
            'status' => VoidRequest::REJECTED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $data['decision_note'] ?? null,
        ]);

        if ($updated) {
            AuditLog::record('void.rejected', $voidRequest->fresh());
        }

        return back()->with('status', $updated ? 'Void request rejected.' : 'This request has already been decided.');
    }

    private function authorizeVendor(Request $request, VoidRequest $voidRequest): void
    {
        abort_unless($voidRequest->vendor_id === $request->user()->vendor_id, 403);
    }
}
