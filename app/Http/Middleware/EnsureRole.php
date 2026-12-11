<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:super_admin,vendor_manager')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403);
        }

        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        if (! $user->hasRole(...$allowed)) {
            abort(403, 'Your role does not have access to this page.');
        }

        return $next($request);
    }
}
