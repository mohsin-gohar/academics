<?php
namespace Tests\Feature;
use App\Models\{Assessment,AssessmentTextSubmission,Course,CourseLearningResource,Enrollment,School,Student,StudentMark,User};
use Tests\TestCase;
final class ProjectAndPrepWorkflowTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    private function student(School $s,User $u,string $code):Student{return Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$code,'full_name'=>$u->full_name,'email'=>$u->email,'status'=>'Active']);}
    public function test_project_and_prep_are_course_scoped_and_use_existing_grade_release_workflow():void
    {
        $a=$this->school('PRJ-A');$b=$this->school('PRJ-B');
        $teacher=$this->user($a,'teacher','project-teacher');$foreignTeacher=$this->user($b,'teacher','foreign-teacher');
        $studentUser=$this->user($a,'student','project-student');$student=$this->student($a,$studentUser,'A1');
        $unlinkedUser=$this->user($a,'student','unlinked-student');$this->student($a,$unlinkedUser,'A2');
        $course=Course::create(['school_id'=>$a->id,'course_code'=>'PROJECT','course_name'=>'Project course','instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'status'=>'Active','capacity'=>20,'credits'=>1,'start_date'=>today()->subDay(),'end_date'=>today()->addMonth()]);
        Enrollment::create(['school_id'=>$a->id,'course_id'=>$course->id,'student_id'=>$student->id,'enrollment_date'=>today(),'status'=>'Enrolled']);
        $this->asUser($teacher)->post("/curriculum/$course->id/resources",['title'=>'QA exam prep','kind'=>'exam_prep','content'=>'Synthetic course notes.'])->assertSessionHas('success');
        $this->post('/teacher/online-assignments',['course_id'=>$course->id,'title'=>'QA project','description'=>'Build a synthetic project and document the result.','due_date'=>today()->addDays(3)->toDateString(),'max_marks'=>100,'assessment_type'=>'project'])->assertSessionHas('success');
        $resource=CourseLearningResource::firstOrFail();$project=Assessment::where('assessment_type','project')->firstOrFail();
        $this->asUser($studentUser)->get('/curriculum?course='.$course->id)->assertOk()->assertSee('QA exam prep');
        $this->get('/student/assignments')->assertOk()->assertSee('QA project')->assertSee('Submit project');
        $this->post("/student/assignments/$project->id",['answer'=>'Synthetic project write-up'])->assertSessionHas('success');
        $submission=AssessmentTextSubmission::firstOrFail();
        $this->asUser($unlinkedUser)->get('/student/assignments')->assertOk()->assertDontSee('QA project');$this->get('/curriculum?course='.$course->id)->assertNotFound();
        $this->asUser($foreignTeacher)->post("/teacher/online-assignments/$project->id/submissions/$submission->id/release",['score'=>90])->assertNotFound();
        $this->asUser($teacher)->post("/teacher/online-assignments/$project->id/submissions/$submission->id/release",['score'=>92,'feedback'=>'QA review'])->assertSessionHas('success');
        $this->assertDatabaseHas('student_marks',['assessment_id'=>$project->id,'student_id'=>$student->id,'marks_obtained'=>92]);
        $this->post("/curriculum/$course->id/resources/$resource->id/archive")->assertSessionHas('success');
        $this->asUser($studentUser)->get('/student/assignments')->assertOk()->assertSee('Released grade')->assertSee('QA review');
        $this->get('/curriculum?course='.$course->id)->assertOk()->assertDontSee('QA exam prep');
    }
}
