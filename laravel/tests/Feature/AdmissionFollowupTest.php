<?php

namespace Tests\Feature;

use App\Models\{AdmissionApplication, AdmissionFollowup, AdmissionFollowupNote, School, Student, User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AdmissionFollowupTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>"QA $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);
    }
    private function user(?School $school,string $role,string $name): User
    {
        return User::create(['school_id'=>$school?->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
    }
    private function contact(?School $school,string $subject): int
    {
        return DB::table('contact_messages')->insertGetId(['school_id'=>$school?->id,'name'=>'QA Guardian','email'=>'guardian@example.test','subject'=>$subject,'message'=>'Synthetic test inquiry only.','status'=>'new','created_at'=>now(),'updated_at'=>now()]);
    }
    private function acting(User $user): self { $this->flushSession();return $this->actingAs($user); }

    public function test_only_explicit_same_campus_inquiry_becomes_followup_and_owner_due_scope_is_preserved(): void
    {
        $a=$this->school('LEAD-A');$b=$this->school('LEAD-B');
        $admin=$this->user($a,'school_admin','admin-a');$principal=$this->user($a,'principal','principal-a');$foreign=$this->user($b,'school_admin','admin-b');
        $platform=$this->user(null,'super_admin','platform');
        $id=$this->contact($a,'Admissions enquiry');$generic=$this->contact($a,'General question');$bid=$this->contact($b,'Foreign request');$pid=$this->contact(null,'Platform demo enquiry');
        $this->acting($admin)->get('/contact-inbox')->assertOk()->assertSee('Admissions enquiry')->assertSee('Start admissions follow-up')->assertDontSee('Platform demo enquiry');
        $this->post("/admission-followups/contact/$bid")->assertNotFound();$this->post("/admission-followups/contact/$pid")->assertNotFound();
        $this->post("/admission-followups/contact/$id")->assertRedirect('/admission-followups');
        $this->post("/admission-followups/contact/$id")->assertRedirect('/admission-followups');
        $this->assertDatabaseCount('admission_followups',1);$l=AdmissionFollowup::firstOrFail();
        $this->assertDatabaseHas('contact_messages',['id'=>$generic,'status'=>'new']);
        $this->patch("/admission-followups/$l->id",['status'=>'waiting','owner_id'=>$foreign->id,'next_followup_on'=>today()->toDateString()])->assertSessionHasErrors('owner_id');
        $this->patch("/admission-followups/$l->id",['status'=>'waiting','owner_id'=>$principal->id,'next_followup_on'=>today()->toDateString(),'note'=>'Synthetic counselling'])->assertSessionHas('success');
        $this->get('/admission-followups?filter=due')->assertOk()->assertSee('Admissions enquiry')->assertSee('principal-a')->assertDontSee('Foreign request');
        $this->assertDatabaseHas('admission_followup_notes',['followup_id'=>$l->id,'school_id'=>$a->id,'note'=>'Synthetic counselling']);
        $this->acting($foreign)->get('/admission-followups')->assertOk()->assertDontSee('Admissions enquiry');
        $this->patch("/admission-followups/$l->id",['status'=>'closed'])->assertNotFound();
        $this->acting($platform)->get('/contact-inbox')->assertOk()->assertSee('Platform demo enquiry')->assertDontSee('Start admissions follow-up');
        $this->get('/admission-followups')->assertForbidden();
        $this->assertDatabaseCount('admission_applications',0);$this->assertDatabaseCount('students',0);
    }

    public function test_conversion_is_explicit_idempotent_and_preserves_existing_application_lifecycle(): void
    {
        $a=$this->school('CONV-A');$b=$this->school('CONV-B');$admin=$this->user($a,'school_admin','admin-c');$other=$this->user($b,'school_admin','admin-d');
        $this->acting($admin)->post('/admission-followups',['contact_name'=>'Guardian','contact_phone'=>'03000000000','interest'=>'Grade 6'])->assertSessionHas('success');
        $lead=AdmissionFollowup::firstOrFail();
        $foreign=AdmissionApplication::create(['school_id'=>$b->id,'created_by'=>$other->id,'applicant_name'=>'Foreign learner','applicant_email'=>'foreign@example.test']);
        $this->post("/admission-followups/$lead->id/application",['existing_application_id'=>$foreign->id])->assertNotFound();
        $payload=['applicant_name'=>'QA learner','applicant_email'=>'LEARNER@example.test','guardian_name'=>'Guardian'];
        $this->post("/admission-followups/$lead->id/application",$payload)->assertSessionHas('success');
        $this->post("/admission-followups/$lead->id/application",$payload)->assertSessionHas('success');
        $this->assertDatabaseCount('admission_applications',2);
        $this->assertDatabaseHas('admission_applications',['school_id'=>$a->id,'applicant_email'=>'learner@example.test','status'=>'submitted','student_id'=>null]);
        $this->assertSame('converted',$lead->fresh()->status);$this->assertDatabaseCount('students',0);$this->assertDatabaseCount('users',2);
        $this->patch("/admission-followups/$lead->id",['status'=>'open'])->assertSessionHasErrors('status');
        $this->get('/admissions')->assertOk()->assertSee('QA learner');
    }
}
