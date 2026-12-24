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
        $sessionOwner = $request->session()->get('auth_user_id');
        if ($sessionOwner !== null && (int) $sessionOwner !== (int) $fresh->id) {
            // A different authenticated account must not inherit its predecessor's pins.
            $request->session()->forget(['session_version', 'auth_version', 'user_role']);
        }
        $request->session()->put('auth_user_id', $fresh->id);
        if ($fresh->role !== $user->role
            || ($request->session()->has('user_role') && $request->session()->get('user_role') !== $fresh->role)
            || (! $request->session()->has('session_version') && $request->session()->has('auth_version') && $request->session()->get('auth_version') !== (string) $fresh->session_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['email' => 'Your account credentials or role have changed. Please sign in again.']);
        }

        // Session version enforcement: a password reset (or other security
        // event) increments the user's session_version; every session that
        // still holds the previous version is rejected here. Sessions that
        // predate this control (no stored value yet) are grandfathered once,
        // so a legitimate login is never interrupted by the deploy itself.
        $currentVersion = (int) ($fresh->session_version ?? 0);
        if (! $request->session()->has('session_version')) {
            $request->session()->put('session_version', $currentVersion);
        } elseif ((int) $request->session()->get('session_version') !== $currentVersion) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Your password was changed recently. Please sign in again.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }
            return redirect('/login')->withErrors(['email' => $message]);
        }

        // Refresh session school_id.
        $request->session()->put('school_id', $fresh->school_id);
        $request->session()->put('user_role', $fresh->role);
        $request->session()->put('auth_version', (string) $fresh->session_version);

        // School-scoped roles must belong to an active, non-suspended school.
        if (! $fresh->isSuperAdmin()) {
            $school = $fresh->school_id ? $fresh->school : null;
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

        // Defense-in-depth tenant binding: every Eloquent model using the
        // BelongsToSchool concern now scopes itself to this school without
        // each query site having to remember. Super admins are bound to no
        // tenant (they manage all schools by design).
        Auth::setUser($fresh);
        $app = app();
        $hasPreviousTenant = $app->bound('tenant.school_id');
        $previousTenant = $hasPreviousTenant ? $app->make('tenant.school_id') : null;
        $app->instance('tenant.school_id', $fresh->isSuperAdmin() ? null : $fresh->school_id);

        try {
            return $next($request);
        } finally {
            if ($hasPreviousTenant) {
                $app->instance('tenant.school_id', $previousTenant);
            } else {
                $app->forgetInstance('tenant.school_id');
            }
        }
    }
}
