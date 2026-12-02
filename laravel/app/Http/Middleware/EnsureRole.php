<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based access control for the admin panel.
 *
 * Usage in routes:  ->middleware('role:ADMIN')
 *   The user must hold the given role or a higher one
 *   (SUPER_ADMIN > ADMIN > EDITOR > VIEWER).
 *
 * VIEWER accounts are read-only: any non-GET/HEAD request is refused
 * unless the route requires a role the user already satisfies above VIEWER.
 *
 * Deactivated accounts are logged out immediately, even mid-session.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $minimum = 'VIEWER'): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        // NULL = not loaded yet (DB default is active); only an explicit false blocks.
        if ($user->getAttribute('is_active') !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been deactivated.',
            ]);
        }

        $required = UserRole::tryFrom(strtoupper($minimum)) ?? UserRole::SUPER_ADMIN;

        if ($user->roleLevel() < $required->level()) {
            abort(403, 'You do not have permission to access this area.');
        }

        $isWrite = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || $request->routeIs('*.create', '*.edit');
        if ($isWrite && $user->roleLevel() < UserRole::EDITOR->level()) {
            abort(403, 'Your account is read-only.');
        }

        return $next($request);
    }
}
