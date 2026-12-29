<?php
namespace Tests\Feature;
use App\Models\{Attendance,ParentStudent,School,Student,StudentSupportRequest,User};
use Tests\TestCase;
final class StudentSupportAndAttendanceTest extends TestCase{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function child(School $s,User $u,string $code):Student{return Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$code,'full_name'=>$u->full_name,'email'=>$u->email,'status'=>'Active']);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_requester_privacy_foreign_campus_scope_and_staff_decision_preserves_roster():void{
        $a=$this->school('SUP-A');$b=$this->school('SUP-B');$admin=$this->user($a,'school_admin','support-admin');$foreignAdmin=$this->user($b,'school_admin','foreign-admin');
        $student=$this->user($a,'student','support-student');$child=$this->child($a,$student,'A1');$other=$this->child($a,$this->user($a,'student','other-student'),'A2');
        $parent=$this->user($a,'parent','support-parent');ParentStudent::create(['school_id'=>$a->id,'parent_id'=>$parent->id,'student_id'=>$child->id,'relationship'=>'guardian']);
        $payload=['student_id'=>$child->id,'category'=>'concern','subject'=>'Confidential pupil concern','description'=>'Synthetic private student concern only.'];
        $this->asUser($student)->post('/student-support',$payload)->assertSessionHas('success');
        $ticket=StudentSupportRequest::firstOrFail();
        $this->asUser($parent)->get('/student-support')->assertOk()->assertDontSee('Confidential pupil concern');
        $this->post('/student-support',array_replace($payload,['student_id'=>$other->id]))->assertNotFound();
        $this->post('/student-support',array_replace($payload,['category'=>'class_transfer','subject'=>'Parent transfer request']))->assertSessionHas('success');
        $parentTicket=StudentSupportRequest::where('submitted_by',$parent->id)->firstOrFail();
        $this->asUser($student)->get('/student-support')->assertOk()->assertDontSee('Parent transfer request');
        $this->asUser($foreignAdmin)->get('/student-support')->assertOk()->assertDontSee('Confidential pupil concern');
        $this->patch("/student-support/$ticket->id",['status'=>'resolved','staff_response'=>'QA foreign decision'])->assertNotFound();
        $this->asUser($admin)->get('/student-support')->assertOk()->assertSee('Confidential pupil concern')->assertSee('Parent transfer request');
        $this->patch("/student-support/$parentTicket->id",['status'=>'resolved','staff_response'=>'Review class transfer separately','assigned_to'=>$admin->id])->assertSessionHas('success');
        $this->assertDatabaseCount('students',2);$this->assertDatabaseCount('class_memberships',0);
        $this->asUser($parent)->get('/student-support')->assertOk()->assertSee('Review class transfer separately')->assertDontSee('Confidential pupil concern');
        $this->asUser($student)->post("/student-support/$ticket->id/cancel")->assertSessionHas('success');
    }
    public function test_monthly_attendance_history_does_not_expose_other_students_or_invent_absence():void{
        $a=$this->school('CAL');$student=$this->user($a,'student','calendar-student');$child=$this->child($a,$student,'A1');
        $other=$this->child($a,$this->user($a,'student','other-calendar'),'A2');
        Attendance::create(['school_id'=>$a->id,'student_id'=>$child->id,'attendance_date'=>today(),'status'=>'present']);
        Attendance::create(['school_id'=>$a->id,'student_id'=>$other->id,'attendance_date'=>today(),'status'=>'absent']);
        $this->asUser($student)->get('/student/attendance-history')->assertOk()->assertSee('Recorded attendance rate: 100%')->assertSee('1 recorded days')->assertSee('Not recorded');
        $this->get('/student/attendance-history?month='.today()->subMonth()->format('Y-m'))->assertOk()->assertSee('Recorded attendance rate: Not recorded');
    }
}
