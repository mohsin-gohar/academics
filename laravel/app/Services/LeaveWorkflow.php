<?php

namespace App\Services;

use App\Models\{ActivityLog, LeaveRequest, School, Student, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class LeaveWorkflow
{
    public function submit(User $actor, array $data, ?int $childId = null): LeaveRequest
    {
        abort_unless($actor->school_id && $actor->is_active && ! $actor->isSuperAdmin(), 403);
        $data = validator($data, [
            'leave_type' => ['required', Rule::in(LeaveRequest::TYPES)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ])->validate();
        return DB::transaction(function () use ($actor, $data, $childId) {
            $school = $actor->school_id;
            // Consistent school lock also serializes overlapping submissions from
            // different authorized guardians for the same student.
            $campus = School::whereKey($school)->lockForUpdate()->firstOrFail();
            abort_unless($campus->isAccessible() && User::whereKey($actor->id)->where('school_id', $school)
                ->where('role', $actor->role)->where('is_active', true)->exists(), 403);
            $target = $actor;
            if ($actor->isParent()) {
                abort_unless($childId !== null, 403);
                $student = Student::where('school_id', $school)->active()
                    ->whereHas('parentStudent', fn ($q) => $q->where('school_id', $school)->where('parent_id', $actor->id))
                    ->findOrFail($childId);
                $target = $student->user_id ? User::whereKey($student->user_id)->where('school_id', $school)
                    ->where('role', 'student')->where('is_active', true)->first() : null;
                if (! $target) {
                    throw ValidationException::withMessages(['student_id' => 'This student does not have an active linked portal account yet.']);
                }
            } else {
                abort_unless($childId === null && ($actor->isStudent() || $actor->isStaff()), 403);
                if ($actor->isStudent()) {
                    abort_unless(Student::where('school_id', $school)->active()->where('user_id', $actor->id)->exists(), 403);
                }
            }
            $existing = LeaveRequest::where('school_id', $school)->where('user_id', $target->id)
                ->whereIn('status', ['Pending', 'Approved'])
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])->get();
            foreach ($existing as $record) {
                if ($record->submitted_by === $actor->id && $record->leave_type === $data['leave_type']
                    && $record->start_date->format('Y-m-d') === $data['start_date']
                    && $record->end_date->format('Y-m-d') === $data['end_date'] && $record->reason === $data['reason']) {
                    return $record;
                }
            }
            if ($existing->isNotEmpty()) {
                throw ValidationException::withMessages(['start_date' => 'A pending or approved leave request already overlaps these dates.']);
            }
            $record = LeaveRequest::create(array_merge($data, [
                'school_id' => $school,
                'user_id' => $target->id,
                'submitted_by' => $actor->id,
                'status' => 'Pending',
            ]));
            $this->audit($actor, $record, 'leave.submitted');
            return $record;
        });
    }

    public function decide(User $actor, int $id, string $decision): LeaveRequest
    {
        abort_unless($actor->school_id && $actor->is_active && $actor->can('leave.approve'), 403);
        abort_unless(in_array($decision, ['approve', 'reject'], true), 422);
        return DB::transaction(function () use ($actor, $id, $decision) {
            $campus = School::whereKey($actor->school_id)->lockForUpdate()->firstOrFail();
            abort_unless($campus->isAccessible() && User::whereKey($actor->id)->where('school_id', $actor->school_id)
                ->where('role', $actor->role)->where('is_active', true)->exists(), 403);
            $record = LeaveRequest::where('school_id', $actor->school_id)
                ->whereHas('user', fn ($q) => $q->where('school_id', $actor->school_id))
                ->lockForUpdate()->findOrFail($id);
            abort_if($record->user_id === $actor->id || $record->submitted_by === $actor->id, 403, 'You cannot decide your own request.');
            $status = $decision === 'approve' ? 'Approved' : 'Rejected';
            if ($record->status !== 'Pending') {
                // Exact retry by the same decision maker is harmless.
                if ($record->status === $status && $record->approved_by === $actor->id) {
                    return $record;
                }
                throw ValidationException::withMessages(['decision' => 'This request has already been decided.']);
            }
            $record->update(['status' => $status, 'approved_by' => $actor->id, 'decided_at' => now()]);
            $this->audit($actor, $record, 'leave.'.strtolower($status));
            return $record;
        });
    }

    private function audit(User $actor, LeaveRequest $record, string $action): void
    {
        // Leave reasons can be sensitive: do not copy them into general logs.
        ActivityLog::create(['user_id' => $actor->id, 'action' => $action,
            'entity_type' => 'leave_request', 'entity_id' => $record->id, 'description' => 'Leave request workflow updated.']);
    }
}
