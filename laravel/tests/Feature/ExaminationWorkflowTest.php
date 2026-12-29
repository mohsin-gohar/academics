<?php

namespace Tests\Feature;

use App\Models\{ClassMembership, Examination, ParentStudent, Result, School, SchoolClass, Section, Student, Subject, User};
use Tests\TestCase;

class ExaminationWorkflowTest extends TestCase
{
    private function makeSchool(string $code): School
    {
        return School::create(['school_name'=>"School $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);
    }
    private function user(School $school,string $name,string $role): User
    {
        return User::create(['school_id'=>$school->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('password123'),'is_active'=>true]);
    }
    private function student(User $user): Student
    {
        return Student::create(['school_id'=>$user->school_id,'user_id'=>$user->id,'student_number'=>"ST-$user->id",'full_name'=>$user->full_name,'email'=>$user->email,'status'=>'Active']);
    }
    private function section(School $school, string $code, int $capacity = 3): Section
    {
        $class = SchoolClass::create(['school_id'=>$school->id,'class_code'=>$code,'class_name'=>"Class $code",'capacity'=>$capacity,'status'=>'Active']);
        return Section::create(['school_id'=>$school->id,'class_id'=>$class->id,'section_code'=>$code,'section_name'=>"Section $code",'capacity'=>$capacity]);
    }

    public function test_roster_transfer_capacity_and_history_are_school_scoped(): void
    {
        $school=$this->makeSchool('A'); $foreign=$this->makeSchool('B');
        $admin=$this->user($school,'admin','school_admin');
        $student=$this->student($this->user($school,'student','student'));
        $other=$this->student($this->user($school,'other','student'));
        $section=$this->section($school,'A1',1); $new=$this->section($school,'A2'); $bad=$this->section($foreign,'B1');
        $data=['student_id'=>$student->id,'section_id'=>$section->id];
        $this->actingAs($admin)->get(route('academic.exam-desk.index'))->assertOk()->assertSee('Section A1')->assertDontSee('Section B1');
        $this->post(route('academic.exam-desk.assign'),array_replace($data,['section_id'=>$bad->id]))->assertNotFound();
        $this->post(route('academic.exam-desk.assign'),$data)->assertSessionHas('success');
        $this->post(route('academic.exam-desk.assign'),$data)->assertSessionHas('success');
        $this->assertDatabaseCount('class_memberships',1);
        $this->post(route('academic.exam-desk.assign'),array_replace($data,['student_id'=>$other->id]))->assertSessionHasErrors('section_id');
        $this->post(route('academic.exam-desk.assign'),array_replace($data,['section_id'=>$new->id]))->assertSessionHas('success');
        $this->assertDatabaseHas('class_memberships',['student_id'=>$student->id,'section_id'=>$section->id,'current_slot'=>null]);
        $this->assertDatabaseHas('class_memberships',['student_id'=>$student->id,'section_id'=>$new->id,'current_slot'=>1]);
        $this->delete(route('academic.sections.destroy',$section->id))->assertSessionHasErrors('section');
        $this->delete(route('academic.classes.destroy',$section->class_id))->assertSessionHasErrors('class');
        $this->delete(route('student.students.destroy',$student->id))->assertSessionHasErrors('student');
        $current=ClassMembership::where('student_id',$student->id)->current()->firstOrFail();
        $this->post(route('academic.exam-desk.close-membership',$current->id))->assertSessionHas('success');
        $this->assertDatabaseHas('class_memberships',['id'=>$current->id,'current_slot'=>null]);
        $this->assertDatabaseCount('class_memberships',2);
    }

    public function test_frozen_exam_roster_drafts_and_admin_publication(): void
    {
        $school=$this->makeSchool('A'); $foreign=$this->makeSchool('B');
        $admin=$this->user($school,'admin','school_admin');
        $principal=$this->user($school,'principal','principal');
        $one=$this->user($school,'student1','student'); $s1=$this->student($one);
        $two=$this->student($this->user($school,'student2','student'));
        $outsider=$this->student($this->user($school,'student3','student'));
        $parent=$this->user($school,'parent','parent');
        ParentStudent::create(['school_id'=>$school->id,'parent_id'=>$parent->id,'student_id'=>$s1->id,'relationship'=>'father']);
        $section=$this->section($school,'A1'); $foreignSection=$this->section($foreign,'B1');
        $this->actingAs($admin)->post(route('academic.exam-desk.subject'),['subject_code'=>'MATH','subject_name'=>'Mathematics','credits'=>1])->assertSessionHas('success');
        $subject=Subject::firstOrFail();
        $this->post(route('academic.exam-desk.assign'),['student_id'=>$s1->id,'section_id'=>$section->id])->assertSessionHas('success');
        $this->post(route('academic.exam-desk.assign'),['student_id'=>$two->id,'section_id'=>$section->id])->assertSessionHas('success');
        $data=['class_id'=>$section->class_id,'subject_id'=>$subject->id,'title'=>'December assessment','exam_date'=>today()->toDateString(),'max_marks'=>20];
        $this->post(route('academic.exam-desk.schedule'),array_replace($data,['class_id'=>$foreignSection->class_id]))->assertNotFound();
        $this->post(route('academic.exam-desk.schedule'),$data)->assertSessionHas('success');
        $exam=Examination::firstOrFail();
        $this->post(route('academic.exam-desk.schedule'),$data)->assertSessionHas('success');
        $this->assertDatabaseCount('examinations',1);
        $this->assertDatabaseCount('results',2);
        $this->post(route('academic.exam-desk.assign'),['student_id'=>$outsider->id,'section_id'=>$section->id])->assertSessionHas('success');
        $this->assertDatabaseCount('results',2);
        $r1=Result::where('student_id',$s1->id)->firstOrFail(); $r2=Result::where('student_id',$two->id)->firstOrFail();
        $this->get(route('academic.exam-desk.show',$exam->id))->assertOk()->assertSee('student1')->assertDontSee('student3');
        $this->post(route('academic.exam-desk.publish',$exam->id))->assertSessionHasErrors('exam');
        $this->post(route('academic.exam-desk.record',[$exam->id,$r1->id]),['outcome_status'=>'marked','total_marks'=>21])->assertSessionHasErrors('total_marks');
        $this->post(route('academic.exam-desk.record',[$exam->id,$r1->id]),['outcome_status'=>'marked','total_marks'=>0,'grade'=>'DRAFTONLY'])->assertSessionHas('success');
        $this->post(route('academic.exam-desk.record',[$exam->id,$r2->id]),['outcome_status'=>'absent'])->assertSessionHas('success');
        $this->flushSession();
        $this->actingAs($one)->get(route('student.dashboard'))->assertOk()->assertSee('December assessment')->assertSee('results not published')->assertDontSee('DRAFTONLY');
        $this->post(route('academic.exam-desk.publish',$exam->id))->assertForbidden();
        $this->flushSession();
        $this->actingAs($parent)->get(route('parent.grades'))->assertOk()->assertSee('December assessment')->assertSee('results not published')->assertDontSee('DRAFTONLY');
        $this->flushSession();
        $this->actingAs($principal)->post(route('academic.exam-desk.publish',$exam->id))->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->post(route('academic.exam-desk.publish',$exam->id))->assertSessionHas('success');
        $this->assertDatabaseHas('results',['id'=>$r1->id,'published'=>1,'total_marks'=>0,'rank'=>null]);
        $this->assertDatabaseHas('results',['id'=>$r2->id,'published'=>1,'total_marks'=>null,'outcome_status'=>'absent']);
        $this->post(route('academic.exam-desk.record',[$exam->id,$r1->id]),['outcome_status'=>'marked','total_marks'=>10])->assertStatus(409);
        $this->flushSession();
        $this->actingAs($one)->get(route('student.dashboard'))->assertOk()->assertSee('December assessment')->assertSee('0 / 20')->assertSee('DRAFTONLY')->assertDontSee('results not published');
        $this->flushSession();
        $this->actingAs($parent)->get(route('parent.grades'))->assertOk()->assertSee('December assessment');
        $this->flushSession();
        $foreignAdmin=$this->user($foreign,'foreignadmin','school_admin');
        $this->actingAs($foreignAdmin)->get(route('academic.exam-desk.show',$exam->id))->assertNotFound();
        $this->post(route('academic.exam-desk.publish',$exam->id))->assertNotFound();
    }
}
