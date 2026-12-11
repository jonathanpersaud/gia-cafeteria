<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Counter staff pick their name on the counter device and enter a 4-digit PIN.
 */
class CounterLoginController extends Controller
{
    public function create(): View
    {
        $staff = User::where('role', Role::CounterStaff)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('auth.counter', ['staff' => $staff]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'pin' => ['required', 'digits:4'],
        ]);

        $key = 'counter-login:'.$data['user_id'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'pin' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::whereKey($data['user_id'])
            ->where('role', Role::CounterStaff)
            ->where('is_active', true)
            ->first();

        if (! $user || ! $user->pin || ! Hash::check($data['pin'], $user->pin)) {
            RateLimiter::hit($key);
            AuditLog::create([
                'action' => 'auth.pin_failed',
                'subject_type' => $user?->getMorphClass(),
                'subject_id' => $user?->id,
                'ip_address' => $request->ip(),
            ]);

            throw ValidationException::withMessages(['pin' => 'Wrong PIN.']);
        }

        RateLimiter::clear($key);

        return StaffLoginController::completeLogin($request, $user);
    }
}
