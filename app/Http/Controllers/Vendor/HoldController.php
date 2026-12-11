<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Services\ParentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Put a student's account on hold (no sales) or release it. The family is emailed either way. */
class HoldController extends Controller
{
    public function index(Request $request): View
    {
        return view('vendor.holds', [
            'held' => Student::active()->whereNotNull('held_at')->with('family')->orderBy('held_at')->get(),
            'results' => $request->filled('q')
                ? Student::active()->whereNull('held_at')->search($request->string('q'))->with('family')->limit(20)->get()
                : collect(),
        ]);
    }

    public function store(Request $request, Student $student, ParentNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        abort_if($student->isOnHold(), 422, 'Already on hold.');

        $student->update(['held_at' => now(), 'hold_reason' => $data['reason']]);
        AuditLog::record('student.hold_placed', $student, ['reason' => $data['reason']]);
        $notifier->holdPlaced($student->load('family'));

        return redirect()->route('vendor.holds.index')->with('status', "{$student->full_name} is on hold. The family has been emailed.");
    }

    public function destroy(Student $student, ParentNotifier $notifier): RedirectResponse
    {
        abort_unless($student->isOnHold(), 422, 'Not on hold.');

        $reason = $student->hold_reason;
        $student->update(['held_at' => null, 'hold_reason' => null]);
        AuditLog::record('student.hold_released', $student, ['was' => $reason]);
        $notifier->holdReleased($student->load('family'));

        return redirect()->route('vendor.holds.index')->with('status', "Hold released for {$student->full_name}.");
    }
}
