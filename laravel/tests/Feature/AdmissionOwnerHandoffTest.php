<?php

namespace Tests\Feature;

use App\Models\{AdmissionFollowup, School, User};
use Tests\TestCase;

final class AdmissionOwnerHandoffTest extends TestCase
{
    public function test_disabled_owner_is_visible_for_handoff_without_erasing_history(): void
    {
        $makeSchool=fn($code)=>School::create(['school_name'=>'QA '.$code,'school_code'=>$code,'school_email'=>$code.'@example.test','owner_name'=>'Owner','status'=>'active','is_active'=>true]);
        $a=$makeSchool('HAND-A');$b=$makeSchool('HAND-B');
        $makeUser=fn($school,$role,$name)=>User::create(['school_id'=>$school->id,'role'=>$role,'full_name'=>$name,'email'=>$name.'@example.test','password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
        $admin=$makeUser($a,'school_admin','QA-admin');
        $principal=$makeUser($a,'principal','QA-principal');
        $foreign=$makeUser($b,'school_admin','QA-foreign');
        $this->actingAs($admin);
        $create=function($name,$owner,$date,$status='open'){
            $this->post('/admission-followups',['contact_name'=>$name,'contact_email'=>'contact@example.test'])->assertSessionHas('success');
            $lead=AdmissionFollowup::where('contact_name',$name)->firstOrFail();
            $this->patch('/admission-followups/'.$lead->id,['owner_id'=>$owner,'next_followup_on'=>$date,'status'=>$status,'note'=>'QA history'])->assertSessionHas('success');
            return $lead->fresh();
        };
        $tomorrow=today()->addDay()->toDateString();
        $due=$create('QA scheduled enquiry',$principal->id,$tomorrow,'waiting');
        $none=$create('QA unscheduled enquiry',$principal->id,null);
        $closed=$create('QA closed enquiry',$principal->id,null,'closed');
        $active=$create('QA still owned',$admin->id,$tomorrow);
        $this->flushSession();$this->actingAs($foreign);
        $this->post('/admission-followups',['contact_name'=>'Foreign unassigned enquiry','contact_email'=>'contact@example.test'])->assertSessionHas('success');
        $this->flushSession();$this->actingAs($admin);

        $this->get('/admission-followups?filter=unassigned')->assertOk()->assertViewHas('counts',fn($counts)=>$counts['unassigned']===0);
        $this->post(route('school-admin.accounts.access',$principal->id),['is_active'=>false])->assertSessionHas('success');
        $this->assertFalse($principal->fresh()->is_active);
        $dashboard=$this->get('/school-admin')->assertOk()->viewData('insights');
        $this->assertSame(2,collect($dashboard['metrics'])->firstWhere('label','Unassigned enquiries')['value']);
        $this->assertSame(0,collect($dashboard['metrics'])->firstWhere('label','Follow-ups due')['value']);
        $list=$this->get('/admission-followups?filter=unassigned')->assertOk()
            ->assertSee('QA scheduled enquiry')->assertSee('QA unscheduled enquiry')->assertSee('QA-principal')->assertSee('Unavailable')
            ->assertDontSee('QA closed enquiry')->assertDontSee('QA still owned')->assertDontSee('Foreign unassigned enquiry');
        $this->assertSame(2,$list->viewData('counts')['unassigned']);
        $this->assertSame(0,$list->viewData('counts')['due']);
        $this->assertSame($principal->id,$due->fresh()->owner_id);

        // Submit the default selected owner value from the rendered edit form, with a date change only.
        $dom=new \DOMDocument();$prev=libxml_use_internal_errors(true);$dom->loadHTML($list->getContent());libxml_clear_errors();libxml_use_internal_errors($prev);
        $xp=new \DOMXPath($dom);$action=route('admission-followups.update',$due->id);
        $select=$xp->query('//form[@action="'.$action.'"]//select[@name="owner_id"]')->item(0);
        $this->assertNotNull($select);
        $option=$xp->query('./option[@selected]',$select)->item(0)??$xp->query('./option',$select)->item(0);
        $newDate=today()->addDays(2)->toDateString();
        $this->patch($action,['owner_id'=>$option->getAttribute('value'),'status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHas('success');
        $this->assertSame($principal->id,$due->fresh()->owner_id);
        $this->assertSame($newDate,$due->fresh()->next_followup_on->toDateString());
        $this->patch($action,['owner_id'=>$foreign->id,'status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHasErrors('owner_id');
        $this->patch($action,['owner_id'=>$principal->id,'status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHasErrors('owner_id');
        $this->patch($action,['owner_id'=>$admin->id,'status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHas('success');
        $this->patch('/admission-followups/'.$none->id,['owner_id'=>$admin->id,'status'=>'open'])->assertSessionHas('success');
        $this->get('/admission-followups?filter=unassigned')->assertOk()->assertViewHas('counts',fn($counts)=>$counts['unassigned']===0)->assertDontSee('QA scheduled enquiry');
        $this->assertSame($admin->id,$due->fresh()->owner_id);
        $this->assertDatabaseHas('admission_followup_notes',['followup_id'=>$due->id,'note'=>'QA history']);
        $this->assertDatabaseHas('admission_followup_notes',['followup_id'=>$due->id,'event'=>'owner_changed','note'=>'Owner changed from #'.$principal->id.' to #'.$admin->id.'.']);
        $this->assertSame($principal->id,$closed->fresh()->owner_id);
        // Explicit clearing is still available, and an omitted owner field preserves its value.
        $this->patch($action,['owner_id'=>'','status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHas('success');
        $this->assertNull($due->fresh()->owner_id);
        $this->get('/admission-followups?filter=unassigned')->assertOk()->assertViewHas('counts',fn($counts)=>$counts['unassigned']===1)->assertSee('QA scheduled enquiry');
        $this->patch($action,['owner_id'=>$admin->id,'status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHas('success');
        $this->patch($action,['status'=>'waiting','next_followup_on'=>$newDate])->assertSessionHas('success');
        $this->assertSame($admin->id,$due->fresh()->owner_id);
        // Re-enabled former principal restores eligibility only for still-assigned records, without transfers.
        $this->post(route('school-admin.accounts.access',$principal->id),['is_active'=>true])->assertSessionHas('success');
        $this->assertSame($principal->id,$closed->fresh()->owner_id);
        $this->assertSame($admin->id,$due->fresh()->owner_id);
    }
}
