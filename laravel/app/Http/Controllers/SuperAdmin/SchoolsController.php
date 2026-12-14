<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Platform-level school lifecycle management.
 *
 * Only super admins reach these actions: the route group carries
 * `role.only:super_admin` and every method re-checks the `platform.manage`
 * gate server-side. Suspension immediately locks school users out via the
 * EnforceSession middleware (fresh user -> school -> isAccessible()).
 */
class SchoolsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePlatform();

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $query = School::query()
            ->withCount([
                'students as active_students_count' => fn ($q) => $q->where('status', 'Active'),
                'users as teachers_count' => fn ($q) => $q->where('role', 'teacher')->where('is_active', 1),
            ])
            ->orderBy('school_name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('school_name', 'like', "%{$search}%")
                    ->orWhere('school_code', 'like', "%{$search}%")
                    ->orWhere('school_email', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['active', 'trial', 'suspended', 'disabled'], true)) {
            $query->where('status', $status);
        }

        return view('super-admin.schools.index', [
            'schools' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(int $id): View
    {
        $this->authorizePlatform();

        $school = School::query()
            ->withCount([
                'students as active_students_count' => fn ($q) => $q->where('status', 'Active'),
                'users as teachers_count' => fn ($q) => $q->where('role', 'teacher')->where('is_active', 1),
                'users',
            ])
            ->findOrFail($id);

        $admins = $school->users()
            ->whereIn('role', ['super_admin', 'school_admin', 'admin'])
            ->where('is_active', 1)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'email', 'role']);

        $history = ActivityLog::query()
            ->where('entity_type', 'school')
            ->where('entity_id', $school->id)
            ->with('user:id,full_name,role')
            ->latest()
            ->limit(50)
            ->get();

        return view('super-admin.schools.show', [
            'school' => $school,
            'admins' => $admins,
            'history' => $history,
        ]);
    }

    public function suspend(Request $request, int $id): RedirectResponse
    {
        $this->authorizePlatform();

        $school = School::findOrFail($id);

        if (! $school->isAccessible()) {
            return redirect()
                ->route('super-admin.schools.show', $school->id)
                ->withErrors(['status' => 'School is already suspended or disabled.']);
        }

        // Never let a platform admin lock themselves out of the workspace
        // they are currently signed in from.
        if ((int) Auth::user()->school_id === (int) $school->id) {
            return redirect()
                ->route('super-admin.schools.show', $school->id)
                ->withErrors(['status' => 'You cannot suspend the school your own account belongs to.']);
        }

        $school->forceFill(['status' => 'suspended', 'is_active' => false])->save();

        $this->logAction('school.suspended', $school, sprintf(
            'School "%s" (%s) suspended by platform admin.',
            $school->school_name,
            $school->school_code
        ));

        return redirect()
            ->route('super-admin.schools.show', $school->id)
            ->with('success', 'School suspended. All of its users are now locked out.');
    }

    public function reactivate(Request $request, int $id): RedirectResponse
    {
        $this->authorizePlatform();

        $school = School::findOrFail($id);

        if ($school->status === 'disabled') {
            return redirect()
                ->route('super-admin.schools.show', $school->id)
                ->withErrors(['status' => 'Disabled schools must be restored through subscription resolution, not reactivation.']);
        }

        if ($school->isAccessible()) {
            return redirect()
                ->route('super-admin.schools.show', $school->id)
                ->withErrors(['status' => 'School is already active.']);
        }

        $school->forceFill(['status' => 'active', 'is_active' => true])->save();

        $this->logAction('school.reactivated', $school, sprintf(
            'School "%s" (%s) reactivated by platform admin.',
            $school->school_name,
            $school->school_code
        ));

        return redirect()
            ->route('super-admin.schools.show', $school->id)
            ->with('success', 'School reactivated. Its users can sign in again.');
    }

    private function authorizePlatform(): void
    {
        if (! Auth::user()?->isSuperAdmin() || ! Auth::user()->can('platform.manage')) {
            abort(403, 'You do not have permission to manage platform schools.');
        }
    }

    private function logAction(string $action, School $school, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => 'school',
            'entity_id' => $school->id,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }
}
