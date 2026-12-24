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
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'amount' => $amount,
            'payment_date' => now()->toDateString(),
            'method' => 'cash',
        ]);
    }

    #[Test]
    public function replayed_partial_payment_is_recorded_once_and_conflicting_replay_is_rejected(): void
    {
        $school = $this->makeSchool('REPLAY');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100);
        $data = ['invoice_id' => $invoice->id, 'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'amount' => '20.00', 'payment_date' => now()->toDateString(), 'method' => 'cash'];
        $this->actingAs($accountant)->post(route('accountant.payment.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('accountant.payment.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $data['amount'] = '21.00';
        $this->post(route('accountant.payment.store'), $data)->assertSessionHasErrors('request_id');
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function invoice_form_uses_profile_ids_and_the_store_endpoint(): void
    {
        $school = $this->makeSchool('FORM');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100);
        $response = $this->actingAs($accountant)->get(route('accountant.fees.create'));
        $response->assertOk()->assertSee('action="' . route('accountant.fees.store') . '"', false)
            ->assertSee('name="title"', false)->assertSee($invoice->student->student_number);
    }

    #[Test]
    public function invoice_creation_selects_only_the_exact_student_profile(): void
    {
        $school = $this->makeSchool('EXACT');
        $accountant = $this->makeAccountant($school);
        $other = $this->makeInvoice($school, 100)->student;
        $collisionId = max((int) User::max('id'), (int) Student::max('id')) + 10;
        // An unrelated user's ID can equal another student's profile ID.
        $linkedUser = User::factory()->create(['id' => $collisionId, 'school_id' => $school->id]);
        $selected = Student::forceCreate(['id' => $collisionId, 'school_id' => $school->id,
            'full_name' => 'Selected', 'student_number' => 'SELECTED', 'email' => 'selected@example.test', 'status' => 'Active']);
        $other->update(['user_id' => $linkedUser->id]);
        $this->actingAs($accountant)->post(route('accountant.fees.store'), [
            'student_id' => $selected->id, 'title' => 'Exact profile',
            'amount' => '10.00', 'due_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['title' => 'Exact profile', 'student_id' => $selected->id]);
    }

    #[Test]
    public function fractional_cent_payment_is_rejected(): void
    {
        $school = $this->makeSchool('CENTS');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100);
        $this->postPayment($accountant, $invoice, 0.014)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function payment_form_includes_the_required_payment_date(): void
    {
        $school = $this->makeSchool('DATE');
        $this->actingAs($this->makeAccountant($school))->get(route('accountant.finance-desk'))
            ->assertOk()->assertSee('name="payment_date"', false);
    }

    #[Test]
    public function dashboard_and_finance_desk_show_the_same_remaining_cents(): void
    {
        $school = $this->makeSchool('KPI2');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100.25);
        $this->postPayment($accountant, $invoice, 60.15)->assertSessionHasNoErrors();
        $label = config('app.fee_currency', 'PKR').' 40.10';
        foreach (['accountant.dashboard', 'accountant.finance-desk'] as $route) {
            $response = $this->actingAs($accountant)->get(route($route))->assertOk();
            $this->assertSame(2, substr_count($response->getContent(), $label), $route);
        }
    }

    #[Test]
    public function outstanding_kpi_deducts_partial_payments(): void
    {
        $school = $this->makeSchool('KPI');
        $accountant = $this->makeAccountant($school);
        $invoice = $this->makeInvoice($school, 100);
        $this->postPayment($accountant, $invoice, 60)->assertSessionHasNoErrors();
        $this->actingAs($accountant)->get(route('accountant.finance-desk'))
            ->assertViewHas('kpi', fn ($kpi) => (float) $kpi['unpaid'] === 40.0);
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
