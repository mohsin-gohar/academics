<?php

namespace Tests\Feature;

use App\Models\{LeaveRequest, ParentStudent, School, Student, User};
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => $name, 'email' => $name.'@example.test', 'role' => $role, 'password' => bcrypt('SyntheticPassword'), 'is_active' => true]);
    }

    private function child(School $school, User $user, string $number): Student
    {
        return Student::create(['school_id' => $school->id, 'user_id' => $user->id, 'full_name' => $user->full_name, 'email' => $user->email, 'student_number' => $number, 'status' => 'Active']);
    }

    public function test_parent_and_student_submission_is_scoped_idempotent_and_decision_is_audited(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $parent = $this->actor($a, 'parent', 'Parent');
        $student = $this->actor($a, 'student', 'Student');
        $child = $this->child($a, $student, 'A-1');
        $unlinked = $this->child($a, $this->actor($a, 'student', 'Unlinked'), 'A-2');
        $foreign = $this->child($b, $this->actor($b, 'student', 'Foreign'), 'B-1');
        ParentStudent::create(['school_id' => $a->id, 'parent_id' => $parent->id, 'student_id' => $child->id, 'relationship' => 'guardian']);
        $hr = $this->actor($a, 'hr_manager', 'HR');
        $principal = $this->actor($a, 'principal', 'Principal');
        $foreignHr = $this->actor($b, 'hr_manager', 'ForeignHR');
        $payload = ['leave_type' => 'Personal', 'start_date' => '2027-01-03', 'end_date' => '2027-01-05', 'reason' => 'Synthetic family event'];
        $this->asActor($parent)->get('/parent/leave-requests')->assertOk()->assertSee('Submit a leave request');
        $this->get('/parent/leave-requests?student='.$unlinked->id)->assertNotFound();
        $this->post('/parent/leave-requests', $payload + ['student_id' => $unlinked->id])->assertNotFound();
        $this->post('/parent/leave-requests', $payload + ['student_id' => $foreign->id])->assertNotFound();
        $this->post('/parent/leave-requests', $payload + ['student_id' => $child->id])->assertSessionHas('success');
        $this->post('/parent/leave-requests', $payload + ['student_id' => $child->id])->assertSessionHas('success');
        $this->assertDatabaseCount('leave_requests', 1);
        $leave = LeaveRequest::firstOrFail();
        $this->assertSame($student->id, $leave->user_id);
        $this->assertSame($parent->id, $leave->submitted_by);
        $this->asActor($student)->get('/my-leave')->assertOk()->assertSee('Pending');
        $this->post('/my-leave', $payload)->assertSessionHasErrors('start_date');
        $this->post('/my-leave', array_replace($payload, ['start_date' => '2027-01-07', 'end_date' => '2027-01-06']))->assertSessionHasErrors('end_date');
        $this->post('/hr/leave/decide', ['id' => $leave->id, 'decision' => 'approve'])->assertForbidden();
        $this->asActor($foreignHr)->post('/hr/leave/decide', ['id' => $leave->id, 'decision' => 'approve'])->assertNotFound();
        $this->asActor($principal)->get('/principal/workspace')->assertOk()->assertSee('Synthetic family event');
        $this->post('/principal/workspace/decide', ['action' => 'leave_decide', 'id' => $leave->id, 'decision' => 'approve'])->assertSessionHas('success');
        $this->post('/principal/workspace/decide', ['action' => 'leave_decide', 'id' => $leave->id, 'decision' => 'approve'])->assertSessionHas('success');
        $this->assertSame('Approved', $leave->fresh()->status);
        $this->assertNotNull($leave->fresh()->decided_at);
        $this->asActor($hr)->get('/hr/leave')->assertOk()->assertSee('Approved');
        $this->post('/hr/leave/decide', ['id' => $leave->id, 'decision' => 'reject'])->assertSessionHasErrors('decision');
        $this->assertSame('Approved', $leave->fresh()->status);
        $this->asActor($parent)->get('/parent/leave-requests')->assertOk()->assertSee('Approved');
        $this->assertDatabaseHas('activity_logs', ['action' => 'leave.submitted', 'entity_id' => $leave->id, 'user_id' => $parent->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'leave.approved', 'entity_id' => $leave->id, 'user_id' => $principal->id]);
        $this->assertDatabaseCount('activity_logs', 2);
        $this->asActor($principal)->delete('/student/students/'.$child->id)->assertSessionHasErrors('student');
        $this->assertModelExists($child);
        $this->assertModelExists($leave);
    }

    public function test_staff_leave_cannot_be_self_approved_and_retains_rejected_history(): void
    {
        $school = $this->school('A');
        $hr = $this->actor($school, 'hr_manager', 'HR');
        $admin = $this->actor($school, 'school_admin', 'Admin');
        $payload = ['leave_type' => 'Study', 'start_date' => '2027-01-03', 'end_date' => '2027-01-05', 'reason' => 'Synthetic study leave'];
        $this->asActor($hr)->post('/my-leave', $payload)->assertSessionHas('success');
        $record = LeaveRequest::firstOrFail();
        $this->post('/hr/leave/decide', ['id' => $record->id, 'decision' => 'approve'])->assertForbidden();
        $this->asActor($admin)->post('/hr/leave/decide', ['id' => $record->id, 'decision' => 'reject'])->assertSessionHas('success');
        $this->asActor($hr)->post('/my-leave', $payload)->assertSessionHas('success');
        $this->assertDatabaseCount('leave_requests', 2);
        $this->assertSame('Rejected', $record->fresh()->status);
    }
}
