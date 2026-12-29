<?php
namespace Tests\Feature;
use App\Models\{Course,CourseTopic,CourseTopicDelivery,Enrollment,ParentStudent,School,Student,User};
use Tests\TestCase;

final class CurriculumProgressTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function course(School $s,User $teacher,string $code):Course{return Course::create(['school_id'=>$s->id,'course_code'=>$code,'course_name'=>$code,'instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'status'=>'Active','capacity'=>20,'credits'=>1,'start_date'=>today()->subMonth(),'end_date'=>today()->addMonth()]);}
    private function child(School $s,User $u,string $code):Student{return Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$code,'full_name'=>$u->full_name,'email'=>$u->email,'status'=>'Active']);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_actual_delivery_is_recorded_once_and_visible_to_enrolled_learner_and_linked_guardian_only():void
    {
        $a=$this->school('CUR-A');$b=$this->school('CUR-B');$teacher=$this->user($a,'teacher','teacher-a');$otherTeacher=$this->user($a,'teacher','teacher-other');$foreign=$this->user($b,'teacher','teacher-b');$parent=$this->user($a,'parent','parent');
        $course=$this->course($a,$teacher,'Algebra');$unowned=$this->course($a,$otherTeacher,'Other course');$foreignCourse=$this->course($b,$foreign,'Foreign course');
        $learner=$this->user($a,'student','learner');$child=$this->child($a,$learner,'A1');
        $otherLearner=$this->user($a,'student','other-learner');$otherChild=$this->child($a,$otherLearner,'A2');
        Enrollment::create(['school_id'=>$a->id,'course_id'=>$course->id,'student_id'=>$child->id,'status'=>'Enrolled','enrollment_date'=>today()]);
        ParentStudent::create(['school_id'=>$a->id,'parent_id'=>$parent->id,'student_id'=>$child->id,'relationship'=>'guardian']);
        $this->asUser($teacher)->post("/curriculum/$unowned->id/topics",['title'=>'Not mine'])->assertNotFound();
        $this->post("/curriculum/$foreignCourse->id/topics",['title'=>'Foreign'])->assertNotFound();
        $this->post("/curriculum/$course->id/topics",['title'=>'Topic one','objectives'=>'Learn equations'])->assertSessionHas('success');
        $this->post("/curriculum/$course->id/topics",['title'=>'Topic two'])->assertSessionHas('success');
        $topic=CourseTopic::where('title','Topic one')->firstOrFail();
        $payload=['delivered_on'=>today()->toDateString(),'staff_summary'=>'Internal synthetic note'];
        $this->post("/curriculum/$course->id/topics/$topic->id/deliver",$payload)->assertSessionHas('success');
        $this->post("/curriculum/$course->id/topics/$topic->id/deliver",$payload)->assertSessionHas('success');
        $this->assertDatabaseCount('course_topic_deliveries',1);
        $this->post("/curriculum/$course->id/topics/$topic->id/deliver",array_replace($payload,['staff_summary'=>'changed']))->assertSessionHasErrors('topic');
        $this->post("/curriculum/$course->id/topics/$topic->id/archive")->assertSessionHasErrors('topic');
        $this->get("/curriculum?course=$course->id")->assertOk()->assertSee('1 of 2 planned topics delivered')->assertSee('50%')->assertSee('Internal synthetic note');
        $this->asUser($learner)->get("/curriculum?course=$course->id")->assertOk()->assertSee('Topic one')->assertSee('50%')->assertDontSee('Internal synthetic note');
        $this->post("/curriculum/$course->id/topics",['title'=>'Unauthorized'])->assertForbidden();
        $this->asUser($otherLearner)->get("/curriculum?course=$course->id")->assertNotFound();
        $this->asUser($parent)->get("/curriculum?student=$child->id&course=$course->id")->assertOk()->assertSee('50%');
        $this->get("/curriculum?student=$otherChild->id")->assertNotFound();
        $this->asUser($foreign)->post("/curriculum/$course->id/topics/$topic->id/deliver",$payload)->assertNotFound();
    }
}
