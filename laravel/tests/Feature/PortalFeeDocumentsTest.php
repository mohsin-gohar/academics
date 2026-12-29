<?php
namespace Tests\Feature;
use App\Models\{Invoice,ParentStudent,Payment,School,Student,User};
use Tests\TestCase;

final class PortalFeeDocumentsTest extends TestCase
{
    private function school(string $code):School{return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);}
    private function user(School $s,string $role,string $name):User{return User::create(['school_id'=>$s->id,'role'=>$role,'full_name'=>$name,'email'=>"$name@example.test",'password'=>bcrypt('Fixture1234'),'is_active'=>true]);}
    private function child(School $s,User $u,string $code):Student{return Student::create(['school_id'=>$s->id,'user_id'=>$u->id,'student_number'=>$code,'full_name'=>$u->full_name,'email'=>$u->email,'status'=>'Active']);}
    private function asUser(User $u):self{$this->flushSession();return $this->actingAs($u);}
    private function invoice(School $s,Student $st,string $number,float $amount):Invoice{return Invoice::create(['school_id'=>$s->id,'student_id'=>$st->id,'invoice_number'=>$number,'title'=>'Synthetic term fee','status'=>'unpaid','amount'=>$amount,'issued_at'=>now()->subMonthNoOverflow(),'due_date'=>today()->subDay()]);}
    public function test_own_invoice_and_receipt_documents_are_scoped_and_month_filter_does_not_redefine_current_balance():void
    {
        $a=$this->school('FEE-A');$b=$this->school('FEE-B');$learner=$this->user($a,'student','learner-own');$own=$this->child($a,$learner,'A1');
        $other=$this->child($a,$this->user($a,'student','learner-other'),'A2');$foreign=$this->child($b,$this->user($b,'student','learner-foreign'),'B1');
        $parent=$this->user($a,'parent','guardian');ParentStudent::create(['school_id'=>$a->id,'parent_id'=>$parent->id,'student_id'=>$own->id,'relationship'=>'guardian']);
        $admin=$this->user($a,'accountant','accountant');$teacher=$this->user($a,'teacher','teacher');
        $mine=$this->invoice($a,$own,'INV-OWN',100.50);$otherInvoice=$this->invoice($a,$other,'INV-OTHER',500);$foreignInvoice=$this->invoice($b,$foreign,'INV-FOREIGN',999);
        $receipt=Payment::create(['school_id'=>$a->id,'invoice_id'=>$mine->id,'amount'=>35.25,'payment_date'=>today(),'method'=>'cash']);
        $otherReceipt=Payment::create(['school_id'=>$a->id,'invoice_id'=>$otherInvoice->id,'amount'=>100,'payment_date'=>today(),'method'=>'bank']);
        $this->asUser($learner)->get('/student/fees')->assertOk()->assertSee('INV-OWN')->assertSee('PKR 65.25')->assertDontSee('INV-OTHER')->assertDontSee('INV-FOREIGN');
        $this->get('/student/fees?month='.today()->format('Y-m'))->assertOk()->assertSee('PKR 35.25')->assertSee('PKR 65.25')->assertSee('Current outstanding (all months)');
        $this->get("/fee-documents/invoices/$mine->id")->assertOk()->assertSee('Current remaining: PKR 65.25')->assertSee('Print / save as PDF')->assertHeader('Cache-Control','max-age=0, no-store, private');
        $this->get("/fee-documents/receipts/$receipt->id")->assertOk()->assertSee('Recorded payment: PKR 35.25');
        $this->get("/fee-documents/invoices/$otherInvoice->id")->assertNotFound();
        $this->get("/fee-documents/invoices/$foreignInvoice->id")->assertNotFound();
        $this->get("/fee-documents/receipts/$otherReceipt->id")->assertNotFound();
        $this->get('/accountant/ledger')->assertForbidden();
        $this->asUser($parent)->get("/fee-documents/invoices/$mine->id")->assertOk();
        $this->get("/fee-documents/invoices/$otherInvoice->id")->assertNotFound();
        $this->get("/fee-documents/receipts/$receipt->id")->assertOk();
        $this->asUser($admin)->get('/accountant/ledger')->assertOk()->assertSee('INV-OWN')->assertSee('INV-OTHER')->assertDontSee('INV-FOREIGN');
        $this->get("/fee-documents/invoices/$foreignInvoice->id")->assertNotFound();
        $this->asUser($teacher)->get("/fee-documents/invoices/$mine->id")->assertForbidden();
    }
}
