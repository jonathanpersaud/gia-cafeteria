<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/** Super Admin view of sign-ins, failed attempts, password events and staff changes. */
class AccessLogController extends Controller
{
    public function index(Request $request): View
    {
        $group = $request->string('group')->toString();
        $actions = AuditLog::GROUPS[$group] ?? Arr::flatten(AuditLog::GROUPS);

        $logs = AuditLog::with('user')
            ->whereIn('action', $actions)
            ->when($request->filled('user'), fn ($q) => $q->where(fn ($w) => $w
                ->where('user_id', $request->integer('user'))
                ->orWhere(fn ($s) => $s->where('subject_type', (new User)->getMorphClass())->where('subject_id', $request->integer('user')))))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->date('from')->startOfDay()->utc()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->date('to')->endOfDay()->utc()))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        $subjects = User::whereIn('id', $logs->where('subject_type', (new User)->getMorphClass())->pluck('subject_id'))
            ->get(['id', 'name', 'email'])->keyBy('id');

        return view('admin.access-log', [
            'logs' => $logs,
            'subjects' => $subjects,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'failedToday' => AuditLog::whereIn('action', AuditLog::GROUPS['failed'])->where('created_at', '>=', now()->startOfDay())->count(),
        ]);
    }
}
