<?php

namespace Tests\Feature;

use App\Models\{Department, Designation, EmployeeProfile, School, User};
use Tests\TestCase;

class HrOrganizationTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test',
            'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => $name, 'email' => $name.'@example.test',
            'role' => $role, 'password' => bcrypt('FakePassword123'), 'is_active' => true]);
    }

    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public function test_school_local_catalog_and_employee_history(): void
    {
        $a = $this->school('A'); $b = $this->school('B');
        $hr = $this->actor($a, 'hr_manager', 'HR');
        $teacher = $this->actor($a, 'teacher', 'Teacher');
        $other = $this->actor($a, 'teacher', 'OtherTeacher');
        $foreign = $this->actor($b, 'teacher', 'ForeignTeacher');
        $foreignHr = $this->actor($b, 'hr_manager', 'ForeignHR');
        $this->asActor($hr)->get('/hr/organization')->assertOk()->assertSee('New department');
        $this->post('/hr/organization/departments', ['name' => 'Teaching', 'code' => 'T'])->assertSessionHas('success');
        $this->post('/hr/organization/departments', ['name' => 'teaching', 'code' => 'T2'])->assertSessionHasErrors('name');
        $this->post('/hr/organization/departments', ['name' => 'Operations', 'code' => 'T'])->assertSessionHasErrors('code');
        $this->post('/hr/organization/departments', ['name' => 'Operations', 'code' => 'O'])->assertSessionHas('success');
        $dept = Department::where('school_id', $a->id)->where('name', 'Teaching')->firstOrFail();
        $ops = Department::where('school_id', $a->id)->where('name', 'Operations')->firstOrFail();
        $this->asActor($foreignHr)->post('/hr/organization/departments', ['name' => 'Teaching', 'code' => 'T'])->assertSessionHas('success');
        $foreignDept = Department::where('school_id', $b->id)->firstOrFail();
        $this->put('/hr/organization/departments/'.$dept->id, ['name'=>'Trying cross-school'])->assertNotFound();
        $this->asActor($hr)->post('/hr/organization/designations', ['title' => 'Class Teacher', 'department_id' => $foreignDept->id])->assertNotFound();
        $this->post('/hr/organization/designations', ['title' => 'Class Teacher', 'department_id' => $dept->id])->assertSessionHas('success');
        $des = Designation::where('school_id',$a->id)->firstOrFail();
        $this->post('/hr/organization/designations', ['title' => 'class teacher', 'department_id' => $ops->id])->assertSessionHasErrors('title');
        $this->get('/hr/employees/create')->assertOk()->assertSee('Teaching')->assertSee('Class Teacher')->assertDontSee('ForeignTeacher');
        $payload = ['user_id' => $teacher->id, 'employee_number' => 'QA-E1', 'department_id' => $dept->id, 'designation_id' => $des->id,
            'employment_type' => 'contract', 'date_joined' => '2026-01-01', 'contract_end' => '2027-01-01', 'status' => 'active'];
        $this->post('/hr/employees', array_replace($payload, ['user_id' => $foreign->id]))->assertNotFound();
        $this->post('/hr/employees', array_replace($payload, ['department_id' => $ops->id]))->assertSessionHasErrors('designation_id');
        $this->post('/hr/employees', array_replace($payload, ['contract_end' => '2025-01-01']))->assertSessionHasErrors('contract_end');
        $this->post('/hr/employees', $payload)->assertSessionHas('success');
        $profile = EmployeeProfile::where('user_id', $teacher->id)->firstOrFail();
        $this->assertSame($dept->id, $profile->department_id);
        $this->get('/hr/employees/'.$profile->id.'/edit')->assertOk()->assertSee('Class Teacher')->assertSee('QA-E1');
        $this->post('/hr/employees', array_replace($payload, ['employee_number' => 'overwrite']))->assertSessionHasErrors('user_id');
        $this->assertSame('QA-E1', $profile->fresh()->employee_number);
        $this->post('/hr/employees', array_replace($payload, ['user_id' => $other->id, 'employee_number' => 'qa-e1']))->assertSessionHasErrors('employee_number');
        $this->put('/hr/organization/designations/'.$des->id, ['title' => 'Class Teacher', 'department_id' => $ops->id])->assertSessionHasErrors('department_id');
        $this->post('/hr/organization/departments/'.$dept->id.'/status', ['is_active' => false])->assertSessionHasErrors('is_active');
        $this->post('/hr/organization/designations/'.$des->id.'/status', ['is_active' => false])->assertSessionHas('success');
        $this->post('/hr/organization/departments/'.$dept->id.'/status', ['is_active' => false])->assertSessionHas('success');
        $this->assertSame($des->id, $profile->fresh()->designation_id);
        $this->get('/hr/employees/create')->assertOk()->assertDontSee('Class Teacher');
        $this->get('/hr/employees/'.$profile->id.'/edit')->assertOk()->assertSee('Class Teacher (archived)');
        $this->post('/hr/employees', array_replace($payload, ['user_id' => $other->id, 'employee_number' => 'QA-E2']))->assertSessionHasErrors('department_id');
        $this->put('/hr/employees/'.$profile->id, ['department_id' => null, 'designation_id' => null, 'contract_end' => null])->assertSessionHas('success');
        $this->assertNull($profile->fresh()->department_id);
        $this->assertNull($profile->fresh()->designation_id);
        $this->assertNull($profile->fresh()->contract_end);
        $this->post('/hr/organization/designations/'.$des->id.'/status', ['is_active' => true])->assertSessionHasErrors('is_active');
        $this->post('/hr/organization/departments/'.$dept->id.'/status', ['is_active' => true])->assertSessionHas('success');
        $this->post('/hr/organization/designations/'.$des->id.'/status', ['is_active' => true])->assertSessionHas('success');
        $this->delete('/hr/employees/'.$profile->id)->assertSessionHas('success');
        $this->assertSame('terminated', $profile->fresh()->status);
        $this->assertTrue($teacher->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'hr.employee.terminated', 'entity_id' => $profile->id, 'user_id' => $hr->id]);
        $this->asActor($teacher)->get('/hr/organization')->assertForbidden();
        $this->asActor($foreignHr)->get('/hr/employees')->assertOk()->assertDontSee('QA-E1');
    }
}
