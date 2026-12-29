<?php
namespace Tests\Feature;
use App\Models\{RecognitionAward,RecognitionBadge,School,Student,User};
use Tests\TestCase;

final class CampusRecognitionTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function child(School $s,User $u,string $code):Student{return Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$code,'full_name'=>$u->full_name,'email'=>$u->email,'status'=>'Active']);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    public function test_staff_verified_awards_dedupe_monthly_winner_and_private_rank_never_leak_other_learners():void
    {
        $a=$this->school('REC-A');$b=$this->school('REC-B');$admin=$this->user($a,'school_admin','awards-admin');$foreignAdmin=$this->user($b,'school_admin','foreign-admin');
        $oneUser=$this->user($a,'student','own-learner');$one=$this->child($a,$oneUser,'A1');$two=$this->child($a,$this->user($a,'student','other-learner'),'A2');$foreign=$this->child($b,$this->user($b,'student','foreign-learner'),'B1');
        $this->asUser($oneUser)->get('/recognition')->assertOk()->assertSee('Optional recognition is disabled');
        $this->asUser($admin)->post('/recognition/settings',['enabled'=>1,'private_league_enabled'=>0])->assertSessionHas('success');
        $this->asUser($admin)->post('/recognition/badges',['name'=>'Project Star','kind'=>'badge','criteria'=>'Staff verified','points'=>50])->assertSessionHas('success');
        $this->post('/recognition/badges',['name'=>'Student of Month','kind'=>'monthly_award','criteria'=>'Staff approved monthly award','points'=>100])->assertSessionHas('success');
        $badge=RecognitionBadge::where('name','Project Star')->firstOrFail();$star=RecognitionBadge::where('name','Student of Month')->firstOrFail();
        $payload=['student_id'=>$one->id,'badge_id'=>$badge->id];
        $this->post('/recognition/awards',$payload)->assertSessionHas('success');$this->post('/recognition/awards',$payload)->assertSessionHas('success');
        $this->assertDatabaseCount('recognition_awards',1);
        $this->post('/recognition/awards',['student_id'=>$foreign->id,'badge_id'=>$badge->id])->assertNotFound();
        $this->post('/recognition/awards',['student_id'=>$two->id,'badge_id'=>$star->id])->assertSessionHas('success');
        $this->post('/recognition/awards',['student_id'=>$one->id,'badge_id'=>$star->id])->assertSessionHasErrors('badge_id');
        $this->asUser($oneUser)->get('/recognition')->assertOk()->assertSee('My verified points this month')->assertSee('Rank is unavailable')->assertDontSee('other-learner')->assertDontSee('foreign-learner');
        $this->post('/recognition/awards',$payload)->assertForbidden();
        $this->asUser($admin)->post('/recognition/settings',['enabled'=>1,'private_league_enabled'=>1])->assertSessionHas('success');
        $this->asUser($oneUser)->get('/recognition')->assertOk()->assertSee('My private monthly rank: 2')->assertDontSee('other-learner');
        $award=RecognitionAward::where('student_id',$one->id)->firstOrFail();
        $this->asUser($foreignAdmin)->post("/recognition/awards/$award->id/revoke")->assertForbidden();
        $this->post('/recognition/settings',['enabled'=>1,'private_league_enabled'=>0])->assertSessionHas('success');
        $this->post("/recognition/awards/$award->id/revoke")->assertNotFound();
        $this->asUser($admin)->post("/recognition/awards/$award->id/revoke")->assertSessionHas('success');
        $this->post('/recognition/awards',$payload)->assertSessionHasErrors('badge_id');
        $this->asUser($oneUser)->get('/recognition')->assertOk()->assertSee('Rank is unavailable');
    }
}
