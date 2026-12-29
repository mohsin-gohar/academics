<?php

namespace Tests\Feature;

use App\Models\{Attendance, ClassMembership, Course, Enrollment, LibraryBook, LibraryCopy, LibraryIssue, ParentStudent, School, SchoolClass, Section, Student, User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ReportedAuditRegressionTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>"Regression $code",'school_code'=>$code,'school_email'=>"$code@fixture.test",'owner_name'=>'Fixture','status'=>'active','is_active'=>true]);
    }

    private function actor(?School $school,string $role,string $name): User
    {
        return User::create(['school_id'=>$school?->id,'role'=>$role,'email'=>"$name@fixture.test",'full_name'=>$name,'password'=>bcrypt('SyntheticFixture2026!'),'is_active'=>true]);
    }

    private function student(School $school,string $name,?User $user=null): Student
    {
        return Student::create(['school_id'=>$school->id,'user_id'=>$user?->id,'student_number'=>"QA-$name",'full_name'=>$name,'email'=>$user?->email ?? "$name@fixture.test",'status'=>'Active','date_of_birth'=>'2008-03-15','enrollment_date'=>'2025-09-01']);
    }

    private function classFor(School $school,string $name): SchoolClass
    {
        return SchoolClass::create(['school_id'=>$school->id,'class_code'=>$name,'class_name'=>$name,'status'=>'Active','capacity'=>10]);
    }

    private function section(School $school,SchoolClass $class,string $name): Section
    {
        return Section::create(['school_id'=>$school->id,'class_id'=>$class->id,'section_code'=>$name,'section_name'=>$name,'capacity'=>10]);
    }

    public function test_actual_role_logins_render_each_dashboard_and_logout(): void
    {
        config(['turnstile.enabled'=>false,'clerk.enabled'=>false]);
        $school=$this->school('AUTH');
        foreach (['super_admin'=>'/super-admin','school_admin'=>'/school-admin','admin'=>'/school-admin','principal'=>'/principal','accountant'=>'/accountant','hr_manager'=>'/hr','librarian'=>'/library','transport_manager'=>'/transport','teacher'=>'/teacher','student'=>'/student','parent'=>'/parent'] as $role=>$dashboard) {
            $actor=$this->actor($role==='super_admin'?null:$school,$role,"login-$role");
            $this->post('/login',['email'=>$actor->email,'password'=>'SyntheticFixture2026!'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($actor);
            $this->get('/dashboard')->assertRedirect($dashboard);
            $this->get($dashboard)->assertOk();
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_school_admin_can_create_filter_edit_and_delete_sections_and_unused_classes(): void
    {
        $a=$this->school('ACA-A');$b=$this->school('ACA-B');
        $admin=$this->actor($a,'school_admin','aca-admin');
        $class=$this->classFor($a,'Local class');$foreign=$this->classFor($b,'Foreign class');
        $this->section($b,$foreign,'Foreign section');
        $data=['class_id'=>$class->id,'section_code'=>'QA-LOCAL','section_name'=>'Local section','capacity'=>5];
        $this->actingAs($admin)->get('/academic/classes')->assertOk()->assertSee('Local class')->assertDontSee('Foreign class');
        $this->get('/academic/sections/create')->assertOk()->assertSee('Local class')->assertDontSee('Foreign class');
        $this->post('/academic/sections',array_replace($data,['class_id'=>$foreign->id]))->assertSessionHasErrors('class_id');
        $this->post('/academic/sections',$data)->assertRedirect('/academic/sections')->assertSessionHas('success');
        $section=Section::where('section_code','QA-LOCAL')->firstOrFail();
        $this->get('/academic/sections?search=Local&class_id='.$class->id)->assertOk()->assertSee('Local section')->assertSee('Local class')->assertDontSee('Foreign section')->assertDontSee('Foreign class');
        $this->get('/academic/sections/'.$section->id.'/edit')->assertOk();
        $this->put('/academic/sections/'.$section->id,array_replace($data,['section_name'=>'Updated section']))->assertSessionHas('success');
        $this->assertSame('Updated section',$section->fresh()->section_name);
        $this->delete('/academic/sections/'.$section->id)->assertSessionHas('success');
        $this->delete('/academic/classes/'.$class->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('classes',['id'=>$class->id]);
        $this->assertDatabaseHas('classes',['id'=>$foreign->id]);
    }

    public function test_class_deletion_protects_history_and_inconsistent_foreign_section(): void
    {
        $a=$this->school('HIST-A');$b=$this->school('HIST-B');
        $admin=$this->actor($a,'school_admin','hist-admin');
        $class=$this->classFor($a,'History');
        $section=$this->section($a,$class,'History section');
        $student=$this->student($a,'existing-child');
        ClassMembership::create(['school_id'=>$a->id,'student_id'=>$student->id,'class_id'=>$class->id,'section_id'=>$section->id,'joined_on'=>today(),'current_slot'=>1]);
        $other=$this->classFor($a,'Drift');
        $drift=$this->section($b,$other,'Foreign drift');
        $this->actingAs($admin)->delete('/academic/classes/'.$class->id)->assertSessionHasErrors('class');
        $this->delete('/academic/classes/'.$other->id)->assertSessionHasErrors('class');
        $this->assertDatabaseHas('class_memberships',['student_id'=>$student->id,'class_id'=>$class->id]);
        $this->assertDatabaseHas('sections',['id'=>$drift->id,'school_id'=>$b->id]);
        $this->assertDatabaseHas('classes',['id'=>$other->id]);
    }

    public function test_student_profile_without_portal_account_can_render_and_update_with_correct_dates(): void
    {
        $a=$this->school('STU-A');$b=$this->school('STU-B');
        $admin=$this->actor($a,'school_admin','student-admin');
        $record=$this->student($a,'legacy-profile');
        $foreign=$this->actor($b,'student','foreign-private-account');
        // Imported mismatched linkage must not leak the linked account's email.
        $mislinked=$this->student($a,'legacy-drift');
        DB::table('students')->where('id',$mislinked->id)->update(['user_id'=>$foreign->id]);
        $this->actingAs($admin)->get('/student/students')->assertOk()->assertSee($record->email)->assertDontSee($foreign->email);
        $this->get('/student/students/'.$record->id.'/edit')->assertOk()->assertSee($record->email)
            ->assertSee('value="2008-03-15"',false)->assertSee('value="2025-09-01"',false);
        $this->get('/student/students/'.$mislinked->id.'/edit')->assertOk()->assertDontSee($foreign->email);
        $data=['full_name'=>'Legacy updated','email'=>'legacy-new@fixture.test','date_of_birth'=>'2008-03-15','enrollment_date'=>'2025-09-01','gender'=>'Prefer not to say','status'=>'Graduated'];
        $this->put('/student/students/'.$record->id,$data)->assertSessionHas('success');
        $this->assertDatabaseHas('students',['id'=>$record->id,'user_id'=>null,'email'=>'legacy-new@fixture.test','status'=>'Graduated']);
        $this->put('/student/students/'.$mislinked->id,array_replace($data,['email'=>'drift-new@fixture.test']))->assertStatus(409);
        $this->assertSame($foreign->email,$foreign->fresh()->email);
    }

    public function test_teacher_and_parent_dashboard_render_linked_learner_and_class_without_foreign_data(): void
    {
        $a=$this->school('DASH-A');$b=$this->school('DASH-B');
        $teacher=$this->actor($a,'teacher','assigned-teacher');
        $parent=$this->actor($a,'parent','family');
        $child=$this->student($a,'linked-child');
        $foreign=$this->student($b,'foreign-child-secret');
        $class=$this->classFor($a,'School Grade 7');
        $section=$this->section($a,$class,'Section Amber');
        ClassMembership::create(['school_id'=>$a->id,'student_id'=>$child->id,'class_id'=>$class->id,'section_id'=>$section->id,'joined_on'=>today(),'current_slot'=>1]);
        ParentStudent::create(['school_id'=>$a->id,'parent_id'=>$parent->id,'student_id'=>$child->id,'relationship'=>'Guardian']);
        $course=Course::create(['school_id'=>$a->id,'course_code'=>'MATH','course_name'=>'Regression math','instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'capacity'=>10,'status'=>'Active']);
        Enrollment::create(['school_id'=>$a->id,'student_id'=>$child->id,'course_id'=>$course->id,'enrollment_date'=>today(),'status'=>'Enrolled']);
        Attendance::create(['school_id'=>$a->id,'student_id'=>$child->id,'attendance_date'=>today(),'status'=>'present']);
        $this->actingAs($teacher)->get('/teacher')->assertOk()->assertSee('Regression math')->assertSee('linked-child')->assertDontSee('foreign-child-secret');
        $this->flushSession();
        $this->actingAs($parent)->get('/parent')->assertOk()->assertSee('linked-child')->assertDontSee('foreign-child-secret');
        $this->get('/parent/children/'.$child->id)->assertOk()->assertSee('School Grade 7')->assertSee('Section Amber')->assertSee('Present: 1')->assertSee('No leave requests.');
        $this->get('/parent/children/'.$foreign->id)->assertNotFound();
    }

    public function test_library_issue_form_shows_real_copy_and_member_ids_and_historic_null_issuer_is_safe(): void
    {
        $a=$this->school('LIB-A');$b=$this->school('LIB-B');
        $librarian=$this->actor($a,'librarian','library-operator');
        $member=$this->actor($a,'student','library-student');
        $student=$this->student($a,'local-number',$member);
        $book=LibraryBook::create(['school_id'=>$a->id,'title'=>'Local library book']);
        $copy=LibraryCopy::create(['school_id'=>$a->id,'book_id'=>$book->id,'copy_code'=>'COPY-QA-001','status'=>'available']);
        $foreign=LibraryBook::create(['school_id'=>$b->id,'title'=>'Foreign library secret']);
        LibraryCopy::create(['school_id'=>$a->id,'book_id'=>$foreign->id,'copy_code'=>'BAD-LEGACY','status'=>'available']);
        $this->actingAs($librarian)->get('/library/issues/create')->assertOk()->assertSee('COPY-QA-001')->assertSee($student->student_number)->assertDontSee('BAD-LEGACY')->assertDontSee('Foreign library secret');
        $this->post('/library/issues',['copy_id'=>$copy->id,'member_user_id'=>$member->id,'due_date'=>today()->addWeek()->toDateString()])->assertSessionHas('success');
        // Simulate historic loan issued by a staff account since removed.
        $issue=LibraryIssue::firstOrFail();$issue->update(['issued_by'=>null]);
        $this->get('/library/issues')->assertOk()->assertSee('Unavailable')->assertSee('Local library book');
        $this->get('/library/issues/'.$issue->id.'/edit')->assertOk()->assertSee('COPY-QA-001');
    }

    public function test_parent_composer_uses_scoped_school_contact_type_without_role_selector_mismatch(): void
    {
        $a=$this->school('MSG-A');$b=$this->school('MSG-B');
        $parent=$this->actor($a,'parent','message-parent');
        $teacher=$this->actor($a,'teacher','message-teacher');
        $staff=$this->actor($a,'accountant','message-accountant');
        $foreign=$this->actor($b,'teacher','message-foreign');
        $unlinked=$this->actor($a,'student','message-unlinked');
        $this->actingAs($parent)->get('/parent/messages')->assertOk()->assertSee('value="school_contact"',false)
            ->assertSee('message-teacher')->assertSee('message-accountant')->assertDontSee('message-foreign')->assertDontSee('message-unlinked');
        $data=['receiver_type'=>'school_contact','receiver_id'=>$staff->id,'subject'=>'QA staff message','message'=>'Fixture body'];
        $this->post('/parent/messages',$data)->assertSessionHas('success');
        $this->post('/parent/messages',array_replace($data,['receiver_id'=>$teacher->id]))->assertSessionHas('success');
        $this->post('/parent/messages',array_replace($data,['receiver_id'=>$foreign->id]))->assertSessionHasErrors('receiver_id');
        $this->post('/parent/messages',array_replace($data,['receiver_id'=>$unlinked->id]))->assertSessionHasErrors('receiver_id');
        $this->assertDatabaseCount('messages',2);
    }
}
