<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Re-fetch the user from the database so deactivation, suspension,
        // role changes and password resets take effect immediately.
        $fresh = \App\Models\User::find($user->id);
        if (! $fresh || ! $fresh->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your account is no longer active.'], 401);
            }
            return redirect('/login')->withErrors(['email' => 'Your account has been deactivated.']);
        }

        // Role changed by an administrator: force re-login so UI and server
        // permissions stay in sync.
        if (($request->session()->has('user_role') && $request->session()->get('user_role') !== $fresh->role)
            || ($request->session()->has('auth_version') && $request->session()->get('auth_version') !== (string) $fresh->session_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['email' => 'Your account credentials or role have changed. Please sign in again.']);
        }

        // Refresh session school_id.
        $request->session()->put('school_id', $fresh->school_id);
        $request->session()->put('user_role', $fresh->role);
        $request->session()->put('auth_version', (string) $fresh->session_version);

        // School-scoped roles must belong to an active, non-suspended school.
        if (! $fresh->isSuperAdmin()) {
            $school = $fresh->school;
            if (! $school || ! $school->isAccessible()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $message = $school && $school->status !== 'active'
                    ? 'Your school is currently suspended or disabled.'
                    : 'Your school is not accessible.';
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 401);
                }
                return redirect('/login')->withErrors(['email' => $message]);
            }
        }

        if ($fresh->must_change_password && ! $request->routeIs(
            'profile.edit', 'profile.update', 'logout', 'password.request', 'password.email', 'password.reset', 'password.update'
        )) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Change your password before continuing.'], 403)
                : redirect()->route('profile.edit');
        }

        return $next($request);
    }
}
