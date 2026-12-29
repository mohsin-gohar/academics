<?php

namespace Tests\Feature;

use App\Models\EmployeeProfile;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\School;
use App\Models\User;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'Synthetic '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'role' => $role, 'email' => $name.'@example.test', 'full_name' => $name, 'password' => bcrypt('synthetic-password'), 'is_active' => true]);
    }

    private function employee(School $school, string $name): EmployeeProfile
    {
        $staff = $this->actor($school, 'teacher', $name);
        return EmployeeProfile::create(['school_id' => $school->id, 'user_id' => $staff->id, 'employee_number' => 'EMP-'.$name, 'status' => 'active']);
    }

    private function salary(EmployeeProfile $employee, array $override = []): array
    {
        return array_merge(['employee_id' => $employee->id, 'basic_salary' => 10000.25, 'housing_allowance' => 1000.50, 'transport_allowance' => 99.25, 'other_allowance' => 0, 'tax_rate' => 2.50], $override);
    }

    public function test_configure_generate_approve_record_and_preserve_snapshot(): void
    {
        $school = $this->school('A');
        $hr = $this->actor($school, 'hr_manager', 'hr');
        $admin = $this->actor($school, 'school_admin', 'admin');
        $employee = $this->employee($school, 'staff');
        $this->actingAs($hr)->get(route('hr.payroll'))->assertOk()->assertSee('Not configured');
        $this->post(route('hr.payroll.period'), ['month' => now()->format('Y-m')])->assertSessionHas('success');
        $period = PayrollPeriod::firstOrFail();
        $this->post(route('hr.payroll.period'), ['month' => now()->format('Y-m')])->assertSessionHasErrors('month');
        $this->post(route('hr.payroll.generate', $period->id))->assertSessionHasErrors('period');
        $this->post(route('hr.payroll.salary'), $this->salary($employee))->assertSessionHas('success');
        $this->post(route('hr.payroll.generate', $period->id))->assertSessionHas('success');
        $item = PayrollItem::firstOrFail();
        $this->assertSame('11100.00', $item->gross_salary);
        $this->assertSame('277.50', $item->tax_amount);
        $this->assertSame('10822.50', $item->net_salary);
        $this->post(route('hr.payroll.salary'), $this->salary($employee, ['basic_salary' => 20000]))->assertSessionHas('success');
        $this->post(route('hr.payroll.generate', $period->id))->assertSessionHasErrors('period');
        $this->assertSame('10822.50', $item->fresh()->net_salary);
        $this->post(route('hr.payroll.approve', $period->id))->assertForbidden();
        $this->post(route('hr.payroll.record-paid', $item->id), ['payment_reference' => 'offline-001'])->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->post(route('hr.payroll.record-paid', $item->id), ['payment_reference' => 'offline-001'])->assertStatus(409);
        $this->post(route('hr.payroll.approve', $period->id))->assertSessionHas('success');
        $this->assertSame('approved', $item->fresh()->status);
        $this->post(route('hr.payroll.record-paid', $item->id), ['payment_reference' => 'offline-001'])->assertSessionHas('success');
        $this->post(route('hr.payroll.record-paid', $item->id), ['payment_reference' => 'offline-001'])->assertSessionHas('success');
        $this->post(route('hr.payroll.record-paid', $item->id), ['payment_reference' => 'changed'])->assertStatus(409);
        $this->assertSame('paid', $period->fresh()->status);
        $this->assertSame('offline-001', $item->fresh()->payment_reference);
        $this->assertDatabaseCount('payroll_items', 1);
        $this->get(route('hr.payroll'))->assertOk()->assertSee('10,822.50');
    }

    public function test_cross_school_salary_and_period_access_and_partial_month_are_rejected(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $hr = $this->actor($a, 'hr_manager', 'hr-a');
        $foreign = $this->employee($b, 'staff-b');
        $local = $this->employee($a, 'staff-a');
        $local->update(['date_joined' => now()->startOfMonth()->addDay()]);
        $foreignPeriod = PayrollPeriod::create(['school_id' => $b->id, 'period_label' => now()->format('F Y'), 'start_date' => now()->startOfMonth(), 'end_date' => now()->endOfMonth(), 'status' => 'open']);
        $this->actingAs($hr)->post(route('hr.payroll.salary'), $this->salary($foreign))->assertNotFound();
        $this->post(route('hr.payroll.generate', $foreignPeriod->id))->assertNotFound();
        $this->post(route('hr.payroll.salary'), $this->salary($local, ['tax_rate' => 101]))->assertSessionHasErrors('tax_rate');
        $this->post(route('hr.payroll.salary'), $this->salary($local))->assertSessionHas('success');
        $this->post(route('hr.payroll.period'), ['month' => now()->format('Y-m')])->assertSessionHas('success');
        $period = PayrollPeriod::where('school_id', $a->id)->firstOrFail();
        $this->post(route('hr.payroll.generate', $period->id))->assertSessionHasErrors('period');
        $this->assertDatabaseCount('payroll_items', 0);
    }
}
