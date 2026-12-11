<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/** Changes to records, money operations and settings (sign-ins live in the access log). */
class AuditLogController extends Controller
{
    public const AREAS = [
        'students' => ['student.', 'bulk.', 'labels.'],
        'families' => ['family.'],
        'money' => ['void.', 'cash_up.', 'transfer.', 'top_up.'],
        'messages' => ['message.'],
        'settings' => ['settings.', 'quick_sale.', 'vendor.'],
    ];

    public function index(Request $request): View
    {
        $area = $request->input('area');
        $prefixes = (array) (self::AREAS[$area] ?? []);

        $logs = AuditLog::with('user')
            ->whereNotIn('action', Arr::flatten(AuditLog::GROUPS))
            ->when($prefixes, fn ($q) => $q->where(function ($w) use ($prefixes) {
                foreach ($prefixes as $p) {
                    $w->orWhere('action', 'like', $p.'%');
                }
            }))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->date('from')->startOfDay()->utc()))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->date('to')->endOfDay()->utc()))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.audit-log', ['logs' => $logs, 'users' => User::orderBy('name')->get(['id', 'name'])]);
    }
}
