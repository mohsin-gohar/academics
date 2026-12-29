<?php
namespace Tests\Feature;
use App\Models\{CareerApplication,CareerOpportunity,School,Student,User};
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class CareerPortalTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name,?int $age=null):User{
        $u=User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);
        if($role==='student')Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$name,'full_name'=>$name,'email'=>$u->email,'status'=>'Active','date_of_birth'=>$age?today()->subYears($age):null]);return $u;
    }
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_optional_adult_career_portal_keeps_cv_private_and_application_internal_and_scoped():void
    {
        Notification::fake();
        $a=$this->school('CAREER-A');$b=$this->school('CAREER-B');$admin=$this->user($a,'school_admin','career-admin');$foreignAdmin=$this->user($b,'school_admin','foreign-admin');
        $adult=$this->user($a,'student','adult-learner',20);$minor=$this->user($a,'student','minor-learner',16);$other=$this->user($a,'student','other-adult',21);
        $profile=['headline'=>'Private synthetic headline','skills'=>'SQL','education'=>'QA course','projects'=>'Synthetic project'];
        $this->asUser($adult)->get('/career')->assertOk()->assertSee('not enabled');
        $this->post('/career/profile',$profile)->assertForbidden();
        $this->asUser($admin)->post('/career/settings',['enabled'=>1])->assertSessionHas('success');
        $this->post('/career/opportunities',['title'=>'QA internship','organization'=>'QA company','description'=>'Internal fixture available','deadline'=>today()->addDays(5)->toDateString()])->assertSessionHas('success');
        $job=CareerOpportunity::firstOrFail();
        $this->asUser($minor)->get('/career')->assertOk()->assertSee('eligible adult learner profile')->assertDontSee('QA internship');
        $this->post('/career/profile',$profile)->assertForbidden();$this->post("/career/opportunities/$job->id/apply",['share_internal'=>1])->assertForbidden();
        $this->asUser($adult)->post('/career/profile',$profile)->assertSessionHas('success');
        $this->get('/career/cv')->assertOk()->assertSee('Private synthetic headline');
        $this->asUser($admin)->get('/career')->assertOk()->assertDontSee('Private synthetic headline');
        $this->asUser($adult)->post("/career/opportunities/$job->id/apply",[])->assertSessionHasErrors('share_internal');
        $this->post("/career/opportunities/$job->id/apply",['share_internal'=>1])->assertSessionHas('success');
        $this->post("/career/opportunities/$job->id/apply",['share_internal'=>1])->assertSessionHas('success');
        $this->assertDatabaseCount('career_applications',1);$app=CareerApplication::firstOrFail();
        $this->asUser($other)->get('/career')->assertOk()->assertDontSee('Private synthetic headline');
        $this->post("/career/applications/$app->id/withdraw")->assertNotFound();
        $this->asUser($foreignAdmin)->post('/career/settings',['enabled'=>1])->assertSessionHas('success');
        $this->post("/career/applications/$app->id/decide",['status'=>'review'])->assertNotFound();
        $this->asUser($admin)->get('/career')->assertOk()->assertSee('Private synthetic headline');
        $this->post("/career/applications/$app->id/decide",['status'=>'placed'])->assertSessionHasErrors('status');
        $this->post("/career/applications/$app->id/decide",['status'=>'review'])->assertSessionHas('success');
        $this->asUser($adult)->post("/career/applications/$app->id/withdraw")->assertSessionHas('success');
        $this->asUser($admin)->get('/career')->assertOk()->assertDontSee('Private synthetic headline')->assertSee('Withdrawn');
        Notification::assertNothingSent();
    }
}
