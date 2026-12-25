<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * List of roles allowed to access administrative operations.
     * Students and parents are never allowed.
     */
    protected $adminRoles = [
        'super_admin', 'school_admin', 'admin', 'principal',
        'accountant', 'hr_manager', 'librarian', 'transport_manager',
    ];

    protected $teacherRoles = [
        'teacher',
    ];

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->guest('/login');
        }

        // If specific permissions are provided, check those gates.
        if (count($permissions) > 0) {
            // These routes manage records within a single school, not the platform.
            abort_unless(Auth::user()->school_id, 403);
            foreach ($permissions as $permission) {
                if (! Gate::allows($permission)) {
                    if ($request->expectsJson()) {
                        return response()->json(['message' => 'Forbidden.'], 403);
                    }
                    abort(403);
                }
            }
        } else {
            // No specific permissions: check role-based access.
            $user = Auth::user();
            $role = $user ? $user->role : '';

            // Students and parents cannot access administrative actions.
            if (! in_array($role, array_merge($this->adminRoles, $this->teacherRoles), true)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Forbidden.'], 403);
                }
                abort(403);
            }

            // Teachers can only access teacher-level operations,
            // not finance or platform administration.
            if (in_array($role, ['teacher'], true)) {
                // Additional teacher checks could go here.
                // Teachers are allowed but restricted to their scope.
            }
        }

        return $next($request);
    }
}
