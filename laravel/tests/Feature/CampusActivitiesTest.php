<?php
namespace Tests\Feature;
use App\Models\{CampusActivityBooking,CampusActivitySession,School,Student,User};
use Tests\TestCase;

final class CampusActivitiesTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{
        $u=User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);
        if($role==='student')Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$name,'full_name'=>$name,'email'=>$u->email,'status'=>'Active']);return $u;
    }
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_capacity_idempotency_campus_resource_and_learner_overlap_and_cancellation():void
    {
        $a=$this->school('ACT-A');$b=$this->school('ACT-B');
        $admin=$this->user($a,'school_admin','activity-admin');$foreignAdmin=$this->user($b,'school_admin','foreign-admin');
        $one=$this->user($a,'student','learner-one');$two=$this->user($a,'student','learner-two');$foreign=$this->user($b,'student','foreign-learner');
        $start=now()->addDays(2);$payload=['title'=>'QA Lab Session','category'=>'lab','resource_label'=>'Lab A','capacity'=>1,'timezone'=>'UTC','starts_at'=>$start->format('Y-m-d\TH:i'),'ends_at'=>$start->copy()->addHour()->format('Y-m-d\TH:i')];
        $this->asUser($admin)->post('/campus-activities',$payload)->assertSessionHas('success');
        $session=CampusActivitySession::firstOrFail();
        $this->post('/campus-activities',array_replace($payload,['title'=>'Clash','resource_label'=>' lab  a ']))->assertSessionHasErrors('resource_label');
        $this->post('/campus-activities',array_replace($payload,['title'=>'Other workshop','resource_label'=>'Lab B']))->assertSessionHas('success');
        $other=CampusActivitySession::where('title','Other workshop')->firstOrFail();
        $this->asUser($foreign)->get('/campus-activities')->assertOk()->assertDontSee('QA Lab Session');
        $this->post("/campus-activities/$session->id/reserve")->assertNotFound();
        $this->asUser($one)->get('/campus-activities')->assertOk()->assertSee('QA Lab Session');
        $this->post("/campus-activities/$session->id/reserve")->assertSessionHas('success');
        $this->post("/campus-activities/$session->id/reserve")->assertSessionHas('success');
        $this->assertDatabaseCount('campus_activity_bookings',1);
        $this->post("/campus-activities/$other->id/reserve")->assertSessionHasErrors('session');
        $this->get("/campus-activities/$session->id/roster")->assertForbidden();
        $this->asUser($two)->post("/campus-activities/$session->id/reserve")->assertSessionHasErrors('capacity');
        $this->asUser($one)->post("/campus-activities/$session->id/release")->assertSessionHas('success');
        $this->asUser($two)->post("/campus-activities/$session->id/reserve")->assertSessionHas('success');
        $this->asUser($foreignAdmin)->get("/campus-activities/$session->id/roster")->assertNotFound();
        $this->asUser($admin)->get("/campus-activities/$session->id/roster")->assertOk()->assertSee('learner-two')->assertDontSee('foreign-learner');
        $this->post("/campus-activities/$session->id/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled',$session->fresh()->status);
        $this->assertSame(0,CampusActivityBooking::where('session_id',$session->id)->where('status','reserved')->count());
        $this->asUser($two)->post("/campus-activities/$session->id/reserve")->assertStatus(422);
    }
}
