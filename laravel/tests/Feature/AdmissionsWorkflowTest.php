<?php

namespace Tests\Feature;

use App\Models\{AdmissionApplication, ActivityLog, School, Student, User};
use Tests\TestCase;

class AdmissionsWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test',
            'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => 'QA '.$role,
            'email' => $school->school_code.$role.'@example.test', 'role' => $role,
            'password' => bcrypt('synthetic-pass'), 'is_active' => true]);
    }

    private function data(string $name='Applicant', string $email='applicant@example.test'): array
    {
        return ['applicant_name' => $name, 'applicant_email' => $email,
            'guardian_name' => 'Synthetic Guardian', 'guardian_phone' => '1234', 'class_interest' => 'Grade 7'];
    }

    public function test_complete_admission_workflow_and_idempotent_enrollment(): void
    {
        $a = $this->school('A'); $admin = $this->actor($a, 'school_admin'); $this->actingAs($admin);
        $this->get('/admissions')->assertOk()->assertSee('Admissions desk');
        $this->post('/admissions', $this->data() + ['school_id' => 999, 'status' => 'enrolled'])->assertRedirect();
        $item = AdmissionApplication::firstOrFail();
        $this->assertSame($a->id, $item->school_id);
        $this->assertSame('submitted', $item->fresh()->status);
        $this->postJson('/admissions/'.$item->id.'/enroll', ['enrolled_on' => today()->toDateString()])->assertUnprocessable();
        $this->postJson('/admissions/'.$item->id.'/status', ['status' => 'accepted'])->assertUnprocessable();
        $this->post('/admissions/'.$item->id.'/status', ['status' => 'under_review'])->assertRedirect();
        $this->put('/admissions/'.$item->id, $this->data('Updated applicant'))->assertRedirect();
        $this->post('/admissions/'.$item->id.'/status', ['status' => 'accepted'])->assertRedirect();
        $this->putJson('/admissions/'.$item->id, $this->data('Not permitted'))->assertUnprocessable();
        $this->post('/admissions/'.$item->id.'/enroll', ['enrolled_on' => today()->toDateString()])->assertRedirect();
        $item->refresh();
        $student = Student::firstOrFail();
        $this->assertSame('enrolled', $item->status);
        $this->assertSame($student->id, $item->student_id);
        $this->assertSame($a->id, $student->school_id);
        $this->assertSame('Updated applicant', $student->full_name);
        $this->assertSame('student', $student->user->role);
        $this->assertNull($student->phone);
        $this->post('/admissions/'.$item->id.'/enroll', ['enrolled_on' => today()->toDateString()])->assertRedirect();
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('users', 2);
        $this->assertSame(1, ActivityLog::where('action', 'admissions.enrolled')->count());
        $this->deleteJson('/student/students/'.$student->id)->assertUnprocessable();
        $this->get('/admissions?status=enrolled')->assertOk()->assertSee($student->student_number);
        $this->get('/student/students')->assertOk()->assertSee('Updated applicant');
    }

    public function test_school_and_role_isolation_and_duplicate_handling(): void
    {
        $a = $this->school('A'); $b = $this->school('B');
        $adminA = $this->actor($a, 'principal'); $adminB = $this->actor($b, 'school_admin');
        $teacher = $this->actor($a, 'teacher');
        $this->actingAs($adminA)->post('/admissions', $this->data('Private Applicant'))->assertRedirect();
        $item = AdmissionApplication::firstOrFail();
        $this->postJson('/admissions', $this->data('Duplicate','APPLICANT@example.test'))->assertUnprocessable();
        $this->flushSession();
        $this->actingAs($adminB)->get('/admissions')->assertOk()->assertDontSee('Private Applicant');
        $this->putJson('/admissions/'.$item->id, $this->data())->assertNotFound();
        $this->postJson('/admissions/'.$item->id.'/status', ['status' => 'under_review'])->assertNotFound();
        $this->postJson('/admissions/'.$item->id.'/enroll', ['enrolled_on' => today()->toDateString()])->assertNotFound();
        $this->flushSession();
        $this->actingAs($teacher)->get('/admissions')->assertForbidden();
        $this->postJson('/admissions', $this->data())->assertForbidden();
        $this->assertDatabaseCount('admission_applications', 1);
    }

    public function test_enrollment_rejects_conflicting_account_and_terminal_states(): void
    {
        $a = $this->school('A'); $b = $this->school('B');
        $admin = $this->actor($a, 'school_admin');
        $foreign = $this->actor($b, 'student');
        $this->actingAs($admin)->post('/admissions', $this->data('Applicant', $foreign->email))->assertRedirect();
        $item = AdmissionApplication::firstOrFail();
        $this->post('/admissions/'.$item->id.'/status', ['status'=>'under_review'])->assertRedirect();
        $this->post('/admissions/'.$item->id.'/status', ['status'=>'accepted'])->assertRedirect();
        $this->postJson('/admissions/'.$item->id.'/enroll', ['enrolled_on'=>today()->toDateString()])->assertUnprocessable();
        $this->assertSame('accepted', $item->fresh()->status);
        $this->assertDatabaseCount('students', 0);
        $this->post('/admissions/'.$item->id.'/status', ['status'=>'withdrawn'])->assertRedirect();
        $this->postJson('/admissions/'.$item->id.'/status', ['status'=>'accepted'])->assertUnprocessable();
        $this->post('/admissions', $this->data('Reapplication', $foreign->email))->assertRedirect();
        $this->assertDatabaseCount('admission_applications', 2);
    }
}
