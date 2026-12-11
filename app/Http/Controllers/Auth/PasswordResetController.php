<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\DevMail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Forgot password?" for staff who sign in with email (not counter staff,
 * who use a PIN that GIA resets). The reply never says whether an email has
 * an account. The link expires after 60 minutes.
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $devLink = null;

        $status = Password::sendResetLink(
            ['email' => strtolower($request->input('email')), 'is_active' => true],
            function (User $user, string $token) use (&$devLink) {
                if ($user->role->usesPin()) {
                    return;
                }

                if (DevMail::showOnScreen()) {
                    $devLink = route('password.reset', ['token' => $token, 'email' => $user->email]);
                } else {
                    $user->sendPasswordResetNotification($token);
                }

                AuditLog::create([
                    'user_id' => null,
                    'action' => 'user.password_reset_requested',
                    'subject_type' => $user->getMorphClass(),
                    'subject_id' => $user->id,
                    'ip_address' => request()->ip(),
                ]);
            }
        );

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Please wait a minute before asking again.']);
        }

        return back()
            ->with('status', 'If that email belongs to a staff account, we have sent a link to reset the password. It expires in 60 minutes.')
            ->with('dev_reset_link', $devLink);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token') + ['is_active' => true],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                AuditLog::create([
                    'action' => 'user.password_reset_completed',
                    'subject_type' => $user->getMorphClass(),
                    'subject_id' => $user->id,
                    'ip_address' => request()->ip(),
                ]);

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Ask for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. Sign in with your new password.');
    }
}
