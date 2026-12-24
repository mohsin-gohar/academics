<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, EmergencyAlert, School, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmergencyAlertsController extends Controller
{
    private function canManage(User $user): bool
    {
        return $user->school_id && $user->hasAnyRole(['school_admin', 'admin', 'principal']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->school_id, 403);
        $manage = $this->canManage($user);
        $query = $manage ? EmergencyAlert::where('school_id', $user->school_id) : EmergencyAlert::visibleTo($user);
        $notices = $query->latest('id')->paginate(20);

        return view('school-admin.emergency-alerts', compact('manage', 'notices'));
    }

    public function store(Request $request)
    {
        abort_unless($this->canManage($request->user()), 403);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:3000',
            'alert_type' => ['required', Rule::in(EmergencyAlert::TYPES)],
            'audience' => ['required', Rule::in(EmergencyAlert::AUDIENCES)],
            'effective_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:effective_date',
            'confirm_publish' => 'accepted',
        ]);
        unset($data['confirm_publish']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $this->lockAndCheck($user);
            // Browser resubmission with the same content/window is harmless.
            $existing = EmergencyAlert::where('school_id', $user->school_id)->where('created_by', $user->id)
                ->where('is_active', true)->whereNull('revoked_at')
                ->where('title', $data['title'])->where('message', $data['message'])
                ->where('alert_type', $data['alert_type'])->where('audience', $data['audience'])
                ->whereDate('effective_date', $data['effective_date'])->whereDate('end_date', $data['end_date'])->exists();
            if ($existing) {
                return;
            }
            $notice = EmergencyAlert::create($data + ['school_id' => $user->school_id,
                'is_active' => true, 'created_by' => $user->id, 'updated_by' => $user->id]);
            $this->audit($user, $notice, 'emergency_notice.published');
        });
        return back()->with('success', 'Campus notice scheduled or published in the ERP.');
    }

    public function revoke(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($this->canManage($user), 403);
        DB::transaction(function () use ($user, $id) {
            $this->lockAndCheck($user);
            $notice = EmergencyAlert::where('school_id', $user->school_id)->lockForUpdate()->findOrFail($id);
            if ($notice->is_active && ! $notice->revoked_at) {
                $notice->update(['is_active' => false, 'revoked_at' => now(), 'updated_by' => $user->id]);
                $this->audit($user, $notice, 'emergency_notice.revoked');
            }
        });
        return back()->with('success', 'Campus notice revoked; history retained.');
    }

    private function lockAndCheck(User $user): void
    {
        $school = School::whereKey($user->school_id)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible() && User::whereKey($user->id)->where('school_id', $school->id)
            ->where('role', $user->role)->where('is_active', true)->exists(), 403);
    }

    private function audit(User $user, EmergencyAlert $notice, string $action): void
    {
        ActivityLog::create(['user_id' => $user->id, 'action' => $action, 'entity_type' => 'emergency_notice',
            'entity_id' => $notice->id, 'description' => 'Campus notice lifecycle updated.']);
    }
}
