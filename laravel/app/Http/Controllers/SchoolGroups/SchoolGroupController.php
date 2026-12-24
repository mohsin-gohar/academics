<?php

namespace App\Http\Controllers\SchoolGroups;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolGroupController extends Controller
{
    private function visibleGroups(User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return SchoolGroup::query();
        }

        abort_unless($user->hasAnyRole(['school_admin', 'admin']) && $user->school_id, 403);

        // A grant is not a general tenant switch: its user's current school
        // must still belong to the group. Every ordinary ERP route remains
        // scoped to the user's original school_id.
        return SchoolGroup::whereHas('managers', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('branches', fn ($q) => $q->where('schools.id', $user->school_id));
    }

    public function index(Request $request)
    {
        $groups = $this->visibleGroups($request->user())->withCount('branches')->orderBy('name')->paginate(20);

        return view('school-groups.index', compact('groups'));
    }

    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $group = $this->visibleGroups($user)->findOrFail($id);
        $branches = $group->branches()->withCount(['students' => fn ($q) => $q->where('status', 'Active')])->orderBy('school_name')->get();
        $availableSchools = collect();
        $eligibleManagers = collect();
        $managers = collect();
        if ($user->isSuperAdmin()) {
            $availableSchools = School::whereNotIn('id', DB::table('school_group_branches')->select('school_id'))
                ->orderBy('school_name')->get(['id', 'school_name', 'school_code']);
            $eligibleManagers = User::whereIn('school_id', $branches->pluck('id'))->whereIn('role', ['school_admin', 'admin'])
                ->where('is_active', true)->orderBy('full_name')->get(['id', 'full_name', 'school_id']);
            $managers = $group->managers()->get(['users.id', 'full_name', 'school_id']);
        }

        return view('school-groups.show', compact('group', 'branches', 'availableSchools', 'eligibleManagers', 'managers'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'alpha_dash:ascii', 'max:40', 'unique:school_groups,code'],
        ]);
        $group = DB::transaction(function () use ($request, $data) {
            $group = SchoolGroup::create($data);
            $this->audit($request, $group, 'school_group.create', 'Created school group.');
            return $group;
        });

        return redirect()->route('school-groups.show', $group->id)->with('success', 'School group created.');
    }

    public function attachBranch(Request $request, int $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $group = SchoolGroup::findOrFail($id);
        $data = $request->validate(['school_id' => ['required', 'integer', 'exists:schools,id']]);
        DB::transaction(function () use ($request, $group, $data) {
            $school = School::whereKey($data['school_id'])->lockForUpdate()->firstOrFail();
            if (DB::table('school_group_branches')->where('school_id', $school->id)->exists()) {
                throw ValidationException::withMessages(['school_id' => 'This school already belongs to a group.']);
            }
            $group->branches()->attach($school->id);
            $this->audit($request, $group, 'school_group.attach_branch', 'Linked existing school ID '.$school->id.'.');
        });

        return back()->with('success', 'Branch linked. Existing school records remain isolated.');
    }

    public function grantManager(Request $request, int $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $group = SchoolGroup::findOrFail($id);
        $data = $request->validate(['user_id' => ['required', 'integer']]);
        DB::transaction(function () use ($request, $group, $data) {
            $manager = User::whereKey($data['user_id'])->whereIn('school_id', $group->branches()->pluck('schools.id'))
                ->whereIn('role', ['school_admin', 'admin'])->where('is_active', true)->lockForUpdate()->first();
            if (! $manager || ! $manager->school?->isAccessible()) {
                throw ValidationException::withMessages(['user_id' => 'Select an active administrator in a member school.']);
            }
            $group->managers()->syncWithoutDetaching([$manager->id => ['granted_by' => $request->user()->id]]);
            $this->audit($request, $group, 'school_group.grant_manager', 'Granted aggregate branch access to user ID '.$manager->id.'.');
        });

        return back()->with('success', 'Group summary access granted.');
    }

    public function revokeManager(Request $request, int $id, int $manager)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $group = SchoolGroup::findOrFail($id);
        DB::transaction(function () use ($request, $group, $manager) {
            $group->managers()->detach($manager);
            $this->audit($request, $group, 'school_group.revoke_manager', 'Revoked group access for user ID '.$manager.'.');
        });

        return back()->with('success', 'Group access revoked.');
    }

    private function audit(Request $request, SchoolGroup $group, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'school_group',
            'entity_id' => $group->id,
            'description' => $description,
        ]);
    }
}
