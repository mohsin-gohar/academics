<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Payroll School',
            'school_code' => 'PAY-1',
            'school_email' => 'payroll@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'full_name' => ucfirst($role) . ' User',
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);
    }

    private function structurePayload(int $userId): array
    {
        return [
            'user_id' => $userId,
            'basic_salary' => 100000,
            'housing_allowance' => 20000,
            'transport_allowance' => 10000,
            'other_allowance' => 0,
            'tax_rate' => 5,
        ];
    }

    /** @test */
    public function hr_can_save_a_salary_structure_for_a_staff_member(): void
    {
        $hr = $this->makeUser('hr_manager');
        $teacher = $this->makeUser('teacher');

        $this->actingAs($hr)
            ->post(route('hr.payroll.structure'), $this->structurePayload($teacher->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $structure = SalaryStructure::first();
        $this->assertSame($teacher->id, $structure->user_id);
        $this->assertSame('100000.00', (string) $structure->basic_salary);
        $this->assertTrue((bool) $structure->is_active);
    }

    /** @test */
    public function salary_structure_cannot_target_a_student(): void
    {
        $hr = $this->makeUser('hr_manager');
        $student = $this->makeUser('student');

        $this->actingAs($hr)
            ->post(route('hr.payroll.structure'), $this->structurePayload($student->id))
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, SalaryStructure::count());
    }

    /** @test */
    public function generating_a_period_computes_items_server_side(): void
    {
        $hr = $this->makeUser('hr_manager');
        $teacher = $this->makeUser('teacher');
        $this->makeUser('accountant'); // no salary structure -> skipped

        $this->actingAs($hr)
            ->post(route('hr.payroll.structure'), $this->structurePayload($teacher->id))
            ->assertRedirect();

        $this->actingAs($hr)
            ->post(route('hr.payroll.generate'), [
                'period_label' => 'January 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-01-31',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, PayrollPeriod::count());
        $this->assertSame(1, PayrollItem::count());

        // gross = 100000 + 20000 + 10000 + 0 = 130000; tax = 5% = 6500; net = 123500
        $item = PayrollItem::first();
        $this->assertSame('130000.00', (string) $item->gross_salary);
        $this->assertSame('6500.00', (string) $item->tax_amount);
        $this->assertSame('123500.00', (string) $item->net_salary);
        $this->assertSame('draft', $item->status);
    }

    /** @test */
    public function duplicate_periods_are_rejected(): void
    {
        $hr = $this->makeUser('hr_manager');
        $payload = [
            'period_label' => 'January 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ];

        $this->actingAs($hr)->post(route('hr.payroll.generate'), $payload)->assertRedirect();
        $this->actingAs($hr)->post(route('hr.payroll.generate'), $payload)->assertSessionHasErrors('start_date');

        $this->assertSame(1, PayrollPeriod::count());
    }

    /** @test */
    public function marking_a_period_paid_settles_all_items(): void
    {
        $hr = $this->makeUser('hr_manager');
        $teacher = $this->makeUser('teacher');
        $this->actingAs($hr)->post(route('hr.payroll.structure'), $this->structurePayload($teacher->id))->assertRedirect();
        $this->actingAs($hr)->post(route('hr.payroll.generate'), [
            'period_label' => 'January 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ])->assertRedirect();

        $period = PayrollPeriod::first();

        $this->actingAs($hr)
            ->post(route('hr.payroll.pay', $period->id), ['payment_reference' => 'BNK-8811'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $item = PayrollItem::first();
        $this->assertSame('paid', $item->status);
        $this->assertNotNull($item->paid_at);
        $this->assertSame('BNK-8811', $item->payment_reference);
        $this->assertSame('paid', $period->fresh()->status);
    }

    /** @test */
    public function an_already_paid_period_cannot_be_paid_again(): void
    {
        $hr = $this->makeUser('hr_manager');
        $teacher = $this->makeUser('teacher');
        $this->actingAs($hr)->post(route('hr.payroll.structure'), $this->structurePayload($teacher->id))->assertRedirect();
        $this->actingAs($hr)->post(route('hr.payroll.generate'), [
            'period_label' => 'January 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
        ])->assertRedirect();

        $period = PayrollPeriod::first();
        $this->actingAs($hr)->post(route('hr.payroll.pay', $period->id))->assertRedirect();
        $this->actingAs($hr)->post(route('hr.payroll.pay', $period->id))->assertSessionHasErrors('period');

        $this->assertSame(1, PayrollItem::where('paid_at', '!=', null)->count());
    }

    /** @test */
    public function principal_can_view_but_not_run_payroll(): void
    {
        $principal = $this->makeUser('principal');
        $teacher = $this->makeUser('teacher');

        $this->actingAs($principal)->get(route('hr.payroll'))->assertOk();

        $this->actingAs($principal)
            ->post(route('hr.payroll.structure'), $this->structurePayload($teacher->id))
            ->assertForbidden();
        $this->actingAs($principal)
            ->post(route('hr.payroll.generate'), [
                'period_label' => 'X',
                'start_date' => '2026-02-01',
                'end_date' => '2026-02-28',
            ])
            ->assertForbidden();

        $this->assertSame(0, SalaryStructure::count());
        $this->assertSame(0, PayrollPeriod::count());
    }

    /** @test */
    public function teachers_and_students_cannot_access_payroll(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');

        $this->actingAs($teacher)->get(route('hr.payroll'))->assertForbidden();
        $this->actingAs($student)->get(route('hr.payroll'))->assertForbidden();
    }

    /** @test */
    public function payroll_is_scoped_to_the_same_school(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other Payroll School',
            'school_code' => 'PAY-2',
            'school_email' => 'payroll2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $hr = $this->makeUser('hr_manager');
        $foreignTeacher = User::create([
            'full_name' => 'Foreign Teacher',
            'email' => 'foreign-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $otherSchool->id,
            'is_active' => 1,
        ]);

        $this->actingAs($hr)
            ->post(route('hr.payroll.structure'), $this->structurePayload($foreignTeacher->id))
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, SalaryStructure::count());
    }
}
