<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * GIA admins, the health clinic and vendor managers sign in with email and
 * password, then a 6-digit code sent to their email.
 */
class StaffLoginController extends Controller
{
    private const CODE_TTL_SECONDS = 600;

    private const MAX_CODE_ATTEMPTS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! $user->is_active || $user->role->usesPin()
            || ! $user->password || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($key);
            AuditLog::create([
                'user_id' => null,
                'action' => 'auth.login_failed',
                'subject_type' => $user?->getMorphClass(),
                'subject_id' => $user?->id,
                'changes' => ['email' => mb_substr(strtolower($credentials['email']), 0, 255)],
                'ip_address' => $request->ip(),
            ]);

            throw ValidationException::withMessages(['email' => 'These details do not match our records.']);
        }

        RateLimiter::clear($key);

        $code = (string) random_int(100000, 999999);

        $request->session()->put('login.pending', [
            'user_id' => $user->id,
            'code' => Hash::make($code),
            'expires_at' => now()->addSeconds(self::CODE_TTL_SECONDS)->timestamp,
            'attempts' => 0,
            'remember' => $request->boolean('remember'),
        ]);

        $user->notify(new LoginCodeNotification($code));

        // Dev/staging only: when mail goes to the log, show the code on screen so
        // testers can sign in. Never in production, never with a real mailer.
        if (self::showsCodeOnScreen()) {
            $request->session()->flash('login.dev_code', $code);
        }

        return redirect()->route('login.code');
    }

    public static function showsCodeOnScreen(): bool
    {
        return ! app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true);
    }

    public function showCode(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.pending')) {
            return redirect()->route('login');
        }

        return view('auth.code');
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $pending = $request->session()->get('login.pending');

        if (! $pending || now()->timestamp > $pending['expires_at']) {
            $request->session()->forget('login.pending');

            return redirect()->route('login')->withErrors(['email' => 'Your code expired. Please sign in again.']);
        }

        if (! Hash::check($request->input('code'), $pending['code'])) {
            $pending['attempts']++;
            AuditLog::create([
                'action' => 'auth.code_failed',
                'subject_type' => (new User)->getMorphClass(),
                'subject_id' => $pending['user_id'],
                'ip_address' => $request->ip(),
            ]);

            if ($pending['attempts'] >= self::MAX_CODE_ATTEMPTS) {
                $request->session()->forget('login.pending');

                return redirect()->route('login')->withErrors(['email' => 'Too many wrong codes. Please sign in again.']);
            }

            $request->session()->put('login.pending', $pending);

            throw ValidationException::withMessages(['code' => 'That code is not right.']);
        }

        $request->session()->forget('login.pending');

        $user = User::findOrFail($pending['user_id']);

        return $this->completeLogin($request, $user, $pending['remember']);
    }

    public static function completeLogin(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('auth.login', $user);

        return redirect()->intended(route($user->role->homeRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        AuditLog::record('auth.logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
