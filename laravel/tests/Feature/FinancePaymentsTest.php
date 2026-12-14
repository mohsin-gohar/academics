<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class FinancePaymentsTest extends TestCase
{
    use RefreshDatabase;

    private array $schoolIds = [];

    private function makeSchool(string $code): School
    {
        $school = School::create([
            'school_name' => 'School ' . $code,
            'school_code' => $code,
            'school_email' => $code . '@example.com',
            'owner_name' => 'Owner ' . $code,
            'status' => 'active',
            'is_active' => 1,
        ]);
        $this->schoolIds[] = $school->id;

        return $school;
    }

    private function makeAccountant(School $school): User
    {
        return User::create([
            'full_name' => 'Accountant ' . $school->school_code,
            'email' => 'accountant-' . strtolower($school->school_code) . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'accountant',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    private function makeInvoice(School $school, float $amount, string $status = 'unpaid'): Invoice
    {
        $student = Student::create([
            'school_id' => $school->id,
            'student_number' => 'STU-' . uniqid(),
            'full_name' => 'Student of ' . $school->school_code,
            'email' => 'student-' . strtolower($school->school_code) . '-' . uniqid() . '@example.com',
            'status' => 'Active',
        ]);

        return Invoice::create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-' . uniqid(),
            'title' => 'Tuition',
            'amount' => $amount,
            'status' => $status,
            'issued_at' => now(),
        ]);
    }

    private function postPayment(User $accountant, Invoice $invoice, float $amount): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($accountant)->post(route('accountant.payment.store'), [
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'payment_date' => now()->toDateString(),
            'method' => 'cash',
        ]);
    }

    #[Test]
    public function overpayment_is_rejected_with_validation_error_and_no_row(): void
    {
        $school = $this->makeSchool('SCH-P1');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100.00);

        $response = $this->postPayment($accountant, $invoice, 150.00);

        $response->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::where('invoice_id', $invoice->id)->count());
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    #[Test]
    public function partial_then_exceeding_payment_is_rejected(): void
    {
        $school = $this->makeSchool('SCH-P2');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100.00);

        $this->postPayment($accountant, $invoice, 60.00)->assertSessionHasNoErrors();
        $this->assertSame(60.0, (float) Payment::where('invoice_id', $invoice->id)->sum('amount'));

        $response = $this->postPayment($accountant, $invoice, 60.00);

        $response->assertSessionHasErrors('amount');
        $this->assertSame(60.0, (float) Payment::where('invoice_id', $invoice->id)->sum('amount'));
        $this->assertNotSame('paid', $invoice->fresh()->status);
    }

    #[Test]
    public function payment_settles_invoice_when_fully_paid(): void
    {
        $school = $this->makeSchool('SCH-P3');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100.00);

        $this->postPayment($accountant, $invoice, 100.00)->assertSessionHas('success');

        $fresh = $invoice->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertNotNull($fresh->paid_at);
        $this->assertSame(100.0, (float) Payment::where('invoice_id', $invoice->id)->sum('amount'));
    }

    #[Test]
    public function settled_invoice_cannot_receive_more_payments(): void
    {
        $school = $this->makeSchool('SCH-P4');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100.00);
        $invoice->update(['status' => 'paid']);

        $response = $this->postPayment($accountant, $invoice, 10.00);

        $response->assertSessionHasErrors('invoice_id');
        $this->assertSame(0, Payment::where('invoice_id', $invoice->id)->count());
    }

    #[Test]
    public function cross_school_invoice_is_invisible_to_accountant(): void
    {
        $schoolA = $this->makeSchool('SCH-P5');
        $schoolB = $this->makeSchool('SCH-P6');
        $accountantA = $this->makeAccountant($schoolA);
        $invoiceB = $this->makeInvoice($schoolB, 100.00);

        $response = $this->postPayment($accountantA, $invoiceB, 50.00);

        $response->assertSessionHasErrors('invoice_id');
        $this->assertSame(0, Payment::where('invoice_id', $invoiceB->id)->count());
        $this->assertSame('unpaid', $invoiceB->fresh()->status);
    }
}
