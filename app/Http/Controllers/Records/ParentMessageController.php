<?php

namespace App\Http\Controllers\Records;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ParentMessage;
use App\Models\Student;
use App\Services\ParentNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every email sent to parents (parents are not users). Admin and vendor manager
 * can search by child, family ID or TU-/TR- reference, read and resend.
 */
class ParentMessageController extends Controller
{
    public function index(Request $request): View
    {
        $messages = ParentMessage::with('family')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->input('status') === 'failed', fn ($q) => $q->whereNull('sent_at'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->input('q'));
                $studentIds = Student::withTrashed()->search($term)->pluck('id');
                $q->where(function ($w) use ($term, $studentIds) {
                    $w->where('reference', strtoupper($term))
                        ->orWhere('to_email', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%')
                        ->orWhereHas('family', fn ($f) => $f->where('code', strtoupper($term)));
                    foreach ($studentIds->take(50) as $id) {
                        $w->orWhereJsonContains('student_ids', $id);
                    }
                });
            })
            ->latest('id')->paginate(50)->withQueryString();

        return view('records.messages.index', [
            'messages' => $messages,
            'failedCount' => ParentMessage::whereNull('sent_at')->count(),
        ]);
    }

    public function show(ParentMessage $message): View
    {
        return view('records.messages.show', [
            'message' => $message->load('family'),
            'students' => Student::withTrashed()->whereIn('id', $message->student_ids ?? [])->get(),
            'history' => ParentMessage::where('id', '!=', $message->id)
                ->where(fn ($q) => $q->where('resent_from_id', $message->id)->orWhere('id', $message->resent_from_id))
                ->latest('id')->get(),
        ]);
    }

    public function resend(Request $request, ParentMessage $message, ParentNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['to_email' => ['nullable', 'email', 'max:255']]);
        $copy = $notifier->resend($message, $data['to_email'] ?? null);
        AuditLog::record('message.resent', $copy, ['original' => $message->id, 'to' => $copy->to_email]);

        return redirect()->route('messages.show', $copy)->with('status', $copy->sent_at
            ? "Sent again to {$copy->to_email}."
            : "Couldn't send to {$copy->to_email}. Check the address and the mail settings, then try again.");
    }
}
