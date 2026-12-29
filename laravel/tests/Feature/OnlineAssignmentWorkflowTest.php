<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, Assessment, AssessmentTextSubmission, Course, Enrollment, School, Student, StudentMark, User};
use Tests\TestCase;

class OnlineAssignmentWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>'QA '.$code,'school_code'=>$code,'school_email'=>$code.'@example.test',
            'owner_name'=>'QA Owner','status'=>'active','is_active'=>true]);
    }
    private function actor(School $school,string $role,string $suffix=''): User
    {
        return User::create(['school_id'=>$school->id,'full_name'=>'QA '.$role.$suffix,'email'=>strtolower($school->school_code.$role.$suffix).'@example.test',
            'role'=>$role,'password'=>bcrypt('SyntheticPassword123'),'is_active'=>true]);
    }
    private function student(User $user): Student
    {
        return Student::create(['school_id'=>$user->school_id,'user_id'=>$user->id,'student_number'=>'QA-'.$user->id,'full_name'=>$user->full_name,'email'=>$user->email,'status'=>'Active']);
    }
    private function course(User $teacher): Course
    {
        return Course::create(['school_id'=>$teacher->school_id,'course_code'=>'QA-'.$teacher->id,'course_name'=>'QA Maths',
            'instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'credits'=>1,'capacity'=>20,'status'=>'Active','start_date'=>today(),'end_date'=>today()->addMonth()]);
    }
    private function enroll(Student $student,Course $course): void
    {
        Enrollment::create(['school_id'=>$student->school_id,'course_id'=>$course->id,'student_id'=>$student->id,'enrollment_date'=>today(),'status'=>'Enrolled']);
    }
    private function switch(User $user): void {$this->flushSession();$this->actingAs($user);}
    private function publish(Course $course): Assessment
    {
        $this->post('/teacher/online-assignments',['course_id'=>$course->id,'title'=>'QA Text Prompt','description'=>'Calculate 1+1','due_date'=>today()->toDateString(),'max_marks'=>20])->assertRedirect();
        return Assessment::where('accepts_text_submissions',true)->latest('id')->firstOrFail();
    }

    public function test_actual_hand_in_and_zero_grade_feedback_with_replay_protection(): void
    {
        $school=$this->school('A');$teacher=$this->actor($school,'teacher');$user=$this->actor($school,'student');
        $student=$this->student($user);$course=$this->course($teacher);$this->enroll($student,$course);
        $this->actingAs($teacher)->get('/teacher/online-assignments')->assertOk();
        $assignment=$this->publish($course);
        $this->switch($user);
        $this->get('/student/assignments')->assertOk()->assertSee('QA Text Prompt');
        $this->post('/student/assignments/'.$assignment->id,['answer'=>'My <b>plain</b> answer','school_id'=>999,'student_id'=>999])->assertRedirect();
        $submission=AssessmentTextSubmission::firstOrFail();
        $this->assertSame($student->id,$submission->student_id);
        $this->assertSame($school->id,$submission->school_id);
        $this->assertDatabaseCount('student_marks',0);
        $this->get('/student/assignments')->assertOk()->assertSee('My &lt;b&gt;plain&lt;/b&gt; answer',false)->assertSee('Awaiting teacher review');
        $this->post('/student/assignments/'.$assignment->id,['answer'=>$submission->answer])->assertRedirect();
        $this->postJson('/student/assignments/'.$assignment->id,['answer'=>'Changed answer'])->assertUnprocessable();
        $this->assertDatabaseCount('assessment_text_submissions',1);
        $this->switch($teacher);
        $this->get('/teacher/online-assignments/'.$assignment->id)->assertOk()->assertSee('My &lt;b&gt;plain&lt;/b&gt; answer',false);
        $this->postJson('/teacher/assignment-submit',['assignment_id'=>$assignment->id,'student_id'=>$student->id,'score'=>10])->assertUnprocessable();
        $route='/teacher/online-assignments/'.$assignment->id.'/submissions/'.$submission->id.'/release';
        $this->postJson($route,['score'=>21,'feedback'=>'Too high'])->assertUnprocessable();
        $this->post($route,['score'=>0,'feedback'=>'Review the method'])->assertRedirect();
        $this->post($route,['score'=>0,'feedback'=>'Review the method'])->assertRedirect();
        $this->postJson($route,['score'=>15,'feedback'=>'Altered'])->assertUnprocessable();
        $this->assertDatabaseCount('student_marks',1);
        $this->assertSame('0.00',StudentMark::firstOrFail()->marks_obtained);
        $this->assertSame(1,ActivityLog::where('action','assignment.grade_released')->count());
        $this->switch($user);
        $this->get('/student/assignments')->assertOk()->assertSee('0.00 / 20.00')->assertSee('Review the method');
        $this->get('/student')->assertOk()->assertSee('0%');
    }

    public function test_enrollment_ownership_cross_school_and_late_submission_guards(): void
    {
        $a=$this->school('A');$b=$this->school('B');$teacher=$this->actor($a,'teacher');$other=$this->actor($a,'teacher','other');
        $same=$this->actor($a,'student');$student=$this->student($same);$foreign=$this->actor($b,'student');$this->student($foreign);
        $course=$this->course($teacher);
        $this->actingAs($teacher);$assignment=$this->publish($course);
        $this->switch($other);
        $this->get('/teacher/online-assignments/'.$assignment->id)->assertNotFound();
        $this->switch($same);
        $this->get('/student/assignments')->assertOk()->assertDontSee('QA Text Prompt');
        $this->postJson('/student/assignments/'.$assignment->id,['answer'=>'Unenrolled'])->assertForbidden();
        $this->enroll($student,$course);
        $assignment->update(['due_date'=>today()->subDay()]);
        $this->postJson('/student/assignments/'.$assignment->id,['answer'=>'Late'])->assertUnprocessable();
        $assignment->update(['due_date'=>today()]);
        $this->postJson('/student/assignments/'.$assignment->id,['answer'=>'Valid','submission_file'=>'anything'])->assertUnprocessable();
        $this->switch($foreign);
        $this->get('/student/assignments')->assertOk()->assertDontSee('QA Text Prompt');
        $this->postJson('/student/assignments/'.$assignment->id,['answer'=>'Foreign'])->assertNotFound();
        $this->assertDatabaseCount('assessment_text_submissions',0);
    }

    public function test_offline_grading_is_preserved_and_other_teacher_cannot_release(): void
    {
        $school=$this->school('A');$teacher=$this->actor($school,'teacher');$other=$this->actor($school,'teacher','other');
        $user=$this->actor($school,'student');$student=$this->student($user);$course=$this->course($teacher);$this->enroll($student,$course);
        $this->actingAs($teacher)->post('/teacher/assignment-create',['course_id'=>$course->id,'title'=>'Offline QA','due_date'=>today()->toDateString(),'max_score'=>20])->assertRedirect();
        $offline=Assessment::where('title','Offline QA')->firstOrFail();
        $this->post('/teacher/assignment-submit',['assignment_id'=>$offline->id,'student_id'=>$student->id,'score'=>5])->assertRedirect();
        $online=$this->publish($course);
        $this->switch($user);
        $this->post('/student/assignments/'.$online->id,['answer'=>'QA answer'])->assertRedirect();
        $submission=AssessmentTextSubmission::firstOrFail();
        $this->switch($other);
        $this->postJson('/teacher/online-assignments/'.$online->id.'/submissions/'.$submission->id.'/release',['score'=>0])->assertNotFound();
        $this->assertDatabaseCount('student_marks',1);
        $this->assertNull($submission->fresh()->released_at);
    }
}
