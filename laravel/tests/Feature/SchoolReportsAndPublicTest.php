<?php

namespace Tests\Feature;

use App\Models\{Announcement,Attendance,Invoice,Payment,School,SchoolEvent,Student,User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolReportsAndPublicTest extends TestCase
{
    private function school(string $code, array $extra=[]): School
    {
        return School::create($extra+['school_name'=>"School $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);
    }
    private function user(?School $school,string $name,string $role): User
    {
        return User::create(['school_id'=>$school?->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('password123'),'is_active'=>true]);
    }
    private function student(School $school,string $name): Student
    {
        return Student::create(['school_id'=>$school->id,'student_number'=>'ST1','full_name'=>$name,'email'=>"$name@example.test",'status'=>'Active']);
    }

    public function test_school_branding_public_visibility_and_unavailable_school_filter(): void
    {
        $school=$this->school('A'); $other=$this->school('B',['status'=>'suspended']); $admin=$this->user($school,'admin','school_admin');
        $this->actingAs($admin)->get(route('school-admin.settings.index'))->assertOk();
        $this->put(route('school-admin.settings.update'),['school_name'=>'Branded School','school_phone'=>'01234567890','primary_color'=>'#123456','secondary_color'=>'#345678','public_page_title'=>'Campus welcome','public_page_description'=>'Approved public description','website'=>'https://example.test','school_id'=>$other->id])->assertSessionHas('success');
        $this->assertDatabaseHas('schools',['id'=>$school->id,'school_name'=>'Branded School']);
        $this->assertDatabaseHas('schools',['id'=>$other->id,'school_name'=>'School B']);
        $this->put(route('school-admin.settings.update'),['school_name'=>'Bad','primary_color'=>'#123456','secondary_color'=>'#345678','website'=>'javascript:alert(1)'])->assertSessionHasErrors('website');
        $this->post(route('school-admin.settings.event'),['title'=>'Private calendar','event_type'=>'Meeting','event_date'=>today()->addDay()->toDateString()])->assertSessionHas('success');
        $this->post(route('school-admin.settings.event'),['title'=>'Public calendar','event_type'=>'Function','event_date'=>today()->addDay()->toDateString(),'is_public'=>1])->assertSessionHas('success');
        SchoolEvent::create(['school_id'=>$other->id,'title'=>'Suspended event','event_type'=>'Function','event_date'=>today()->addDay(),'status'=>'Upcoming','is_public'=>true]);
        $this->post(route('school-admin.announcements.store'),['title'=>'Internal All Notice','content'=>'Internal body','target_roles'=>'all','priority'=>'Normal'])->assertSessionHas('success');
        $this->post(route('school-admin.announcements.store'),['title'=>'Public All Notice','content'=>'Public body','target_roles'=>'all','priority'=>'Normal','is_public'=>1])->assertSessionHas('success');
        $this->post(route('school-admin.announcements.store'),['title'=>'Private audience','content'=>'Private body','target_roles'=>'parent','priority'=>'Normal','is_public'=>1])->assertSessionHasErrors('is_public');
        Announcement::create(['school_id'=>$school->id,'title'=>'Future public notice','content'=>'Future body','target_roles'=>'all','priority'=>'Normal','is_active'=>true,'is_public'=>true,'start_date'=>now()->addDay()]);
        Announcement::create(['school_id'=>$school->id,'title'=>'Expired public notice','content'=>'Expired body','target_roles'=>'all','priority'=>'Normal','is_active'=>true,'is_public'=>true,'start_date'=>now()->subDays(2),'end_date'=>now()->subDay()]);
        $this->get(route('school.portal','A'))->assertOk()->assertSee('Campus welcome')->assertSee('Approved public description')->assertSee('Public calendar')->assertSee('Public All Notice')->assertDontSee('Private calendar')->assertDontSee('Internal All Notice')->assertDontSee('Future public notice')->assertDontSee('Expired public notice');
        $this->get(route('public.events',['code'=>'B']))->assertNotFound();
        $this->get(route('public.events'))->assertOk()->assertSee('Public calendar')->assertDontSee('Suspended event')->assertDontSee('Private calendar');
        $event=SchoolEvent::where('title','Public calendar')->firstOrFail();
        $this->post(route('school-admin.settings.event-cancel',$event->id))->assertSessionHas('success');
        $this->get(route('public.events'))->assertOk()->assertDontSee('Public calendar');
    }

    public function test_reports_scope_partial_balances_date_range_and_contact_inbox(): void
    {
        $school=$this->school('A'); $other=$this->school('B'); $admin=$this->user($school,'admin','school_admin');
        $principal=$this->user($school,'principal','principal'); $accountant=$this->user($school,'accountant','accountant');
        $student=$this->student($school,'Secret student');$foreign=$this->student($other,'Foreign student');
        foreach([[$school,$student,100,35],[$other,$foreign,9999,7777]] as [$s,$st,$amount,$paid]){
            $invoice=Invoice::create(['school_id'=>$s->id,'student_id'=>$st->id,'invoice_number'=>"INV-$s->id",'title'=>'Fees','amount'=>$amount,'status'=>'unpaid','issued_at'=>now()]);
            Payment::create(['school_id'=>$s->id,'invoice_id'=>$invoice->id,'amount'=>$paid,'payment_date'=>today(),'method'=>'cash']);
            Attendance::create(['school_id'=>$s->id,'student_id'=>$st->id,'attendance_date'=>today(),'status'=>'present']);
        }
        $this->actingAs($admin)->get(route('school-admin.reports.index'))->assertOk()->assertSee('35.00')->assertSee('65.00')->assertDontSee('7777.00')->assertDontSee('Secret student');
        $response=$this->get(route('school-admin.reports.export'))->assertOk()->assertDownload('school-report.csv');
        $csv=$response->streamedContent();
        $this->assertStringContainsString('65.00',$csv);$this->assertStringNotContainsString('7777.00',$csv);$this->assertStringNotContainsString('Secret student',$csv);
        $this->get(route('school-admin.reports.index',['from'=>today()->subDays(2)->toDateString(),'to'=>today()->subDay()->toDateString()]))->assertOk()->assertDontSee('35.00')->assertSee('65.00');
        $this->flushSession();
        $this->actingAs($principal)->get(route('school-admin.reports.index'))->assertOk()->assertDontSee('Outstanding invoice balance');
        $this->flushSession();
        $this->actingAs($accountant)->get(route('school-admin.reports.index'))->assertOk()->assertSee('65.00')->assertDontSee('Active student records');
        $this->get(route('school-admin.settings.index'))->assertForbidden();
        $this->get(route('contact-inbox.index'))->assertForbidden();
        $this->post(route('logout'));
        $payload=['name'=>'Synthetic contact','email'=>'contact@example.test','subject'=>'School inquiry','message'=>'A synthetic message for testing only.'];
        $this->post(route('public.contact.store'),$payload+['school_id'=>$school->id])->assertSessionHas('success');
        $this->post(route('public.contact.store'),array_replace($payload,['school_id'=>$other->id,'subject'=>'Foreign inquiry']))->assertSessionHas('success');
        $this->post(route('public.contact.store'),array_replace($payload,['subject'=>'Platform inquiry']))->assertSessionHas('success');
        $this->flushSession();
        $this->actingAs($admin)->get(route('contact-inbox.index'))->assertOk()->assertSee('School inquiry')->assertDontSee('Foreign inquiry')->assertDontSee('Platform inquiry');
        $id=DB::table('contact_messages')->where('subject','School inquiry')->value('id');
        $foreignId=DB::table('contact_messages')->where('subject','Foreign inquiry')->value('id');
        $this->post(route('contact-inbox.handled',$foreignId))->assertNotFound();
        $this->post(route('contact-inbox.handled',$id))->assertSessionHas('success');
        $this->assertDatabaseHas('contact_messages',['id'=>$id,'status'=>'handled']);
        $platform=$this->user(null,'platform','super_admin');
        $this->flushSession();
        $this->actingAs($platform)->get(route('contact-inbox.index'))->assertOk()->assertSee('Platform inquiry')->assertDontSee('School inquiry');
    }
}
