<?php

namespace Tests\Feature;

use App\Models\{ParentStudent, School, SchoolGroup, Student, User};
use Illuminate\Support\Facades\{Hash, Notification, Password};
use Tests\TestCase;

class SchoolOnboardingTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>"School $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);
    }
    private function account(?School $school,string $name,string $role): User
    {
        return User::create(['school_id'=>$school?->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('password123'),'is_active'=>true]);
    }
    public function test_platform_onboards_branch_without_switching_identity_and_provisioned_admin_sets_password(): void
    {
        Notification::fake();
        $platform=$this->account(null,'platform','super_admin');
        $group=SchoolGroup::create(['name'=>'Synthetic group','code'=>'GROUP']);
        $data=['school_name'=>'New branch','school_code'=>'branch','school_email'=>'branch@example.test','owner_name'=>'Branch owner','admin_email'=>'OWNER@example.test','group_id'=>$group->id];
        $this->actingAs($platform)->get(route('super-admin.schools.index'))->assertOk()->assertSee('Synthetic group');
        $this->post(route('super-admin.schools.store'),$data)->assertSessionHas('success');
        $this->assertAuthenticatedAs($platform);
        $school=School::where('school_code','BRANCH')->firstOrFail();
        $owner=User::where('email','owner@example.test')->firstOrFail();
        $this->assertEquals($school->id,$owner->school_id);
        $this->assertTrue($group->branches()->whereKey($school->id)->exists());
        $this->assertFalse(Hash::check('password123',$owner->password));
        Notification::assertNothingSent();
        $this->post(route('super-admin.schools.store'),$data)->assertSessionHasErrors('school_code');
        $this->assertDatabaseCount('schools',1);
        $this->post(route('super-admin.schools.access',$school->id),['status'=>'suspended'])->assertSessionHas('success');
        $this->assertFalse($school->fresh()->isAccessible());
        $this->post(route('super-admin.schools.access',$school->id),['status'=>'trial'])->assertSessionHas('success');
        $this->assertTrue($school->fresh()->isAccessible());
        // Synthetic access to token; no real mail is dispatched.
        $this->post(route('logout'))->assertRedirect();
        $token=Password::broker()->createToken($owner->fresh());
        $this->post(route('password.update'),['email'=>$owner->email,'token'=>$token,'password'=>'myNewPassword123','password_confirmation'=>'myNewPassword123'])->assertRedirect('/login');
        $this->post(route('login.store'),['email'=>$owner->email,'password'=>'myNewPassword123'])->assertRedirect();
        $this->assertAuthenticatedAs($owner->fresh());
        $this->get(route('school-admin.accounts.index'))->assertOk();
        $this->get(route('super-admin.schools.index'))->assertForbidden();
    }

    public function test_school_role_provisioning_and_guardian_access_scope_and_revocation(): void
    {
        Notification::fake();
        $school=$this->school('A'); $foreign=$this->school('B');
        $admin=$this->account($school,'admin','school_admin'); $foreignAdmin=$this->account($foreign,'foreignadmin','school_admin');
        $studentUser=$this->account($school,'student','student');
        $student=Student::create(['school_id'=>$school->id,'user_id'=>$studentUser->id,'student_number'=>'ST1','full_name'=>'Synthetic child','email'=>$studentUser->email,'status'=>'Active']);
        $foreignUser=$this->account($foreign,'foreignstudent','student');
        $foreignStudent=Student::create(['school_id'=>$foreign->id,'user_id'=>$foreignUser->id,'student_number'=>'ST1','full_name'=>'Foreign child','email'=>$foreignUser->email,'status'=>'Active']);
        $this->actingAs($admin)->get(route('school-admin.accounts.index'))->assertOk()->assertSee('Synthetic child')->assertDontSee('Foreign child');
        $this->post(route('school-admin.accounts.store'),['full_name'=>'Not allowed','email'=>'bad@example.test','role'=>'super_admin'])->assertSessionHasErrors('role');
        $this->post(route('school-admin.accounts.store'),['full_name'=>'Not allowed','email'=>'bad@example.test','role'=>'school_admin'])->assertSessionHasErrors('role');
        $this->post(route('school-admin.accounts.store'),['full_name'=>'Parent','email'=>'parent@example.test','role'=>'parent','school_id'=>$foreign->id])->assertSessionHas('success');
        $parent=User::where('email','parent@example.test')->firstOrFail();
        $this->assertEquals($school->id,$parent->school_id);
        Notification::assertNothingSent();
        $data=['parent_id'=>$parent->id,'student_id'=>$student->id,'relationship'=>'guardian'];
        $this->post(route('school-admin.accounts.link'),$data)->assertSessionHasErrors('verified_guardian');
        $data['verified_guardian']=1;
        $this->post(route('school-admin.accounts.link'),array_replace($data,['student_id'=>$foreignStudent->id]))->assertNotFound();
        $this->post(route('school-admin.accounts.link'),$data)->assertSessionHas('success');
        $this->post(route('school-admin.accounts.link'),$data)->assertSessionHas('success');
        $this->assertDatabaseCount('parent_student',1);
        $link=ParentStudent::firstOrFail();
        $this->post(route('school-admin.accounts.access',$foreignAdmin->id),['is_active'=>false])->assertNotFound();
        $this->post(route('school-admin.accounts.access',$admin->id),['is_active'=>false])->assertNotFound();
        $this->flushSession();
        $this->actingAs($parent)->get(route('parent.child',$student->id))->assertOk();
        $this->get(route('parent.child',$foreignStudent->id))->assertNotFound();
        $this->get(route('school-admin.accounts.index'))->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->delete(route('school-admin.accounts.unlink',$link->id))->assertSessionHas('success');
        $this->assertDatabaseHas('activity_logs',['action'=>'guardian_access_revoked','entity_id'=>$link->id]);
        $this->flushSession();
        $this->actingAs($parent)->get(route('parent.child',$student->id))->assertNotFound();
        $this->flushSession();
        $this->actingAs($admin)->post(route('school-admin.accounts.access',$parent->id),['is_active'=>false])->assertSessionHas('success');
        $this->assertFalse($parent->fresh()->is_active);
        $this->assertDatabaseHas('users',['id'=>$parent->id]);
    }
}
