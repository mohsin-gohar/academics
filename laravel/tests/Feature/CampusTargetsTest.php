<?php
namespace Tests\Feature;
use App\Models\{Attendance,CampusTarget,Invoice,Payment,School,Student,User};
use Tests\TestCase;
final class CampusTargetsTest extends TestCase{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_targets_are_explicit_scoped_permission_checked_and_actual_receipts_and_attendance_are_real():void{
        $a=$this->school('TAR-A');$b=$this->school('TAR-B');$admin=$this->user($a,'school_admin','admin');$principal=$this->user($a,'principal','principal');$accountant=$this->user($a,'accountant','accountant');$student=$this->user($a,'student','student');
        $st=Student::create(['school_id'=>$a->id,'user_id'=>$student->id,'student_number'=>'A1','full_name'=>'QA student','email'=>$student->email,'status'=>'Active']);
        $other=Student::create(['school_id'=>$b->id,'student_number'=>'B1','full_name'=>'Foreign','email'=>'foreign@example.test','status'=>'Active']);
        $month=today()->format('Y-m');
        foreach([[$a,$st,100],[$b,$other,999]] as [$s,$child,$amount]){
            $invoice=Invoice::create(['school_id'=>$s->id,'student_id'=>$child->id,'invoice_number'=>'TAR-'.$s->id,'title'=>'Fee','amount'=>$amount,'status'=>'unpaid','issued_at'=>now()]);
            Payment::create(['school_id'=>$s->id,'invoice_id'=>$invoice->id,'amount'=>$amount,'payment_date'=>today(),'method'=>'cash']);
        }
        Attendance::create(['school_id'=>$a->id,'student_id'=>$st->id,'attendance_date'=>today(),'status'=>'present']);
        Attendance::create(['school_id'=>$b->id,'student_id'=>$other->id,'attendance_date'=>today(),'status'=>'absent']);
        $this->asUser($admin)->get('/campus-targets')->assertOk()->assertSee('Not set')->assertSee('Actual: 100.00 PKR')->assertSee('Actual: 100.00 %')->assertDontSee('999.00');
        $this->post('/campus-targets',['month'=>$month,'metric'=>'fees_collected','target'=>200])->assertSessionHas('success');
        $this->post('/campus-targets',['month'=>$month,'metric'=>'fees_collected','target'=>250])->assertSessionHas('success');
        $this->assertDatabaseCount('campus_targets',1);
        $this->get('/campus-targets')->assertOk()->assertSee('40% of target');
        $this->post('/campus-targets',['month'=>$month,'metric'=>'attendance_rate','target'=>101])->assertSessionHasErrors('target');
        $this->post('/campus-targets',['month'=>today()->subMonth()->format('Y-m'),'metric'=>'enrollments','target'=>2])->assertSessionHasErrors('month');
        $this->asUser($principal)->get('/campus-targets')->assertOk()->assertDontSee('Offline fees collected');
        $this->post('/campus-targets',['month'=>$month,'metric'=>'attendance_rate','target'=>90])->assertForbidden();
        $this->asUser($accountant)->get('/campus-targets')->assertOk()->assertSee('Offline fees collected')->assertDontSee('Admissions enrolled');
        $this->asUser($student)->get('/campus-targets')->assertForbidden();
    }
}
