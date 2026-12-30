<?php

namespace Tests\Feature;

use App\Models\{AcademicTerm, Department, EmergencyAlert, Examination, Expense, FeeStructure, Invoice, LeaveRequest, Message, PayrollItem, PayrollPeriod, Result, School, SchoolClass, Student, Subject, TransportDriver, TransportFuelRecord, TransportMaintenance, TransportVehicle, User};
use App\Services\{AcademicTranscriptService, LeaveWorkflow};
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AuditRemediationAndWorkflowsTest extends TestCase
{
    private function school(string $code, array $extra = []): School
    {
        return School::create($extra + [
            'school_name' => "Campus {$code}",
            'school_code' => $code,
            'school_email' => strtolower($code).'@example.test',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => true,
        ]);
    }

    private function user(School $school, string $role, string $prefix): User
    {
        return User::create([
            'school_id' => $school->id,
            'full_name' => ucfirst($prefix),
            'email' => strtolower($prefix).'@'.strtolower($school->school_code).'.test',
            'role' => $role,
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);
    }

    public function test_academic_structure_loads_with_active_departments_and_handles_case_duplicates(): void
    {
        $school = $this->school('STR');
        $admin = $this->user($school, 'school_admin', 'admin');
        Department::create(['school_id' => $school->id, 'name' => 'Computer Science', 'is_active' => true]);

        $this->actingAs($admin)->get(route('academic.structure.index'))
            ->assertOk()
            ->assertSee('Computer Science');

        $this->post(route('academic.structure.terms.store'), [
            'name' => 'Fall 2026', 'code' => 'FALL26', 'term_type' => 'semester',
            'start_date' => '2026-09-01', 'end_date' => '2026-12-31',
        ])->assertSessionHas('success');

        $this->post(route('academic.structure.terms.store'), [
            'name' => 'Fall Duplicate', 'code' => 'fall26', 'term_type' => 'semester',
            'start_date' => '2026-09-01', 'end_date' => '2026-12-31',
        ])->assertSessionHasErrors('code');

        // Empty nullable institution profile fields must not crash with NOT NULL violation.
        $this->put(route('school-admin.settings.update'), [
            'school_name' => 'Campus STR',
            'institution_type' => '',
            'currency_code' => '',
            'grading_mode' => '',
            'attendance_mode' => '',
            'primary_color' => '#14243B',
            'secondary_color' => '#168F8A',
        ])->assertSessionHas('success');
    }

    public function test_two_way_messaging_inbox_and_read_receipts_are_tenant_scoped(): void
    {
        $a = $this->school('MSGA');
        $b = $this->school('MSGB');
        $staffA = $this->user($a, 'teacher', 'teacherA');
        $parentA = $this->user($a, 'parent', 'parentA');
        $staffB = $this->user($b, 'teacher', 'teacherB');

        // Cannot message foreign school or self
        $this->actingAs($parentA)->post(route('messages.store'), [
            'receiver_id' => $staffB->id, 'subject' => 'Cross', 'content' => 'Blocked',
        ])->assertSessionHasErrors('receiver_id');
        $this->post(route('messages.store'), [
            'receiver_id' => $parentA->id, 'subject' => 'Self', 'content' => 'Blocked',
        ])->assertSessionHasErrors('receiver_id');

        $this->post(route('messages.store'), [
            'receiver_id' => $staffA->id, 'subject' => 'Homework check', 'content' => 'Please confirm.',
        ])->assertSessionHas('success');

        $msg = Message::where('school_id', $a->id)->firstOrFail();
        $this->flushSession();
        $this->actingAs($staffA)->get(route('messages.index', ['box' => 'unread']))
            ->assertOk()
            ->assertSee('Homework check');

        $this->post(route('messages.read', $msg->id))->assertSessionHas('success');
        $this->assertTrue((bool) $msg->fresh()->read_status);
    }

    public function test_fee_structures_bulk_invoicing_cancel_and_net_statement(): void
    {
        $school = $this->school('FEE');
        $acc = $this->user($school, 'accountant', 'acc');
        $st1 = Student::create(['school_id' => $school->id, 'student_number' => 'F-1', 'full_name' => 'Student One', 'email' => 's1@fee.test', 'status' => 'Active']);
        $st2 = Student::create(['school_id' => $school->id, 'student_number' => 'F-2', 'full_name' => 'Student Two', 'email' => 's2@fee.test', 'status' => 'Active']);

        $this->actingAs($acc)->post(route('accountant.fee-structures.store'), [
            'title' => 'Tuition Fee', 'amount' => '1000.00', 'frequency' => 'monthly',
        ])->assertSessionHas('success');

        $structure = FeeStructure::where('school_id', $school->id)->firstOrFail();
        $this->post(route('accountant.fee-structures.bulk-invoice'), [
            'fee_structure_id' => $structure->id,
            'target_type' => 'all',
            'due_date' => today()->addDays(10)->toDateString(),
            'discount_amount' => '100.00',
            'discount_reason' => 'Early bird',
            'installments_count' => 2,
        ])->assertSessionHas('success');

        $this->assertSame(2, Invoice::where('school_id', $school->id)->count());

        // Ledger should report net invoiced (2 * 900 = 1800.00), matching outstanding
        $this->get(route('accountant.ledger'))->assertOk()->assertSee('1,800.00');

        // Cancel one unpaid invoice
        $inv = Invoice::where('school_id', $school->id)->where('student_id', $st2->id)->firstOrFail();
        $this->post(route('accountant.invoices.cancel', $inv->id))->assertSessionHas('success');
        $this->assertSame('cancelled', $inv->fresh()->status);
    }

    public function test_expense_reject_records_approver_and_mark_paid_works(): void
    {
        $school = $this->school('EXP');
        $principal = $this->user($school, 'principal', 'principal');
        $e1 = Expense::create(['school_id' => $school->id, 'created_by' => $principal->id, 'title' => 'E1', 'amount' => 50, 'expense_date' => today(), 'payment_method' => 'cash', 'status' => 'pending']);
        $e2 = Expense::create(['school_id' => $school->id, 'created_by' => $principal->id, 'title' => 'E2', 'amount' => 75, 'expense_date' => today(), 'payment_method' => 'bank', 'status' => 'pending']);

        $this->actingAs($principal)->post(route('principal.expenses.reject', $e1->id))->assertSessionHas('success');
        $this->assertSame($principal->id, $e1->fresh()->approved_by);

        $this->post(route('principal.expenses.approve', $e2->id))->assertSessionHas('success');
        $this->post(route('principal.expenses.mark-paid', $e2->id))->assertSessionHas('success');
        $this->assertSame('paid', $e2->fresh()->status);
    }

    public function test_payslip_authorization_model_fixes_and_profile_password_guard(): void
    {
        $school = $this->school('MOD');
        $hr = $this->user($school, 'hr_manager', 'hr');
        $emp = $this->user($school, 'teacher', 'emp');
        $other = $this->user($school, 'teacher', 'other');

        $period = PayrollPeriod::create(['school_id' => $school->id, 'period_label' => 'Dec 2026', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'status' => 'processed']);
        $item = PayrollItem::create(['school_id' => $school->id, 'period_id' => $period->id, 'user_id' => $emp->id, 'gross_salary' => 50000, 'tax_amount' => 2500, 'net_salary' => 47500, 'status' => 'approved']);

        $this->actingAs($hr)->get(route('hr.payroll.payslip', $item->id))->assertOk()->assertSee('47,500.00');
        $this->flushSession();
        $this->actingAs($emp)->get(route('hr.payroll.payslip', $item->id))->assertOk()->assertSee('47,500.00');
        $this->flushSession();
        $this->actingAs($other)->get(route('hr.payroll.payslip', $item->id))->assertForbidden();

        // TransportVehicle relationships use vehicle_id FK cleanly
        $driver = TransportDriver::create(['school_id' => $school->id, 'full_name' => 'Driver', 'status' => 'active']);
        $vehicle = TransportVehicle::create(['school_id' => $school->id, 'registration_no' => 'ABC-123', 'capacity' => 20, 'driver_id' => $driver->id, 'status' => 'active']);
        TransportFuelRecord::create(['school_id' => $school->id, 'vehicle_id' => $vehicle->id, 'fuel_date' => today(), 'liters' => 10, 'cost' => 3000]);
        TransportMaintenance::create(['school_id' => $school->id, 'vehicle_id' => $vehicle->id, 'maintenance_date' => today(), 'description' => 'Oil change', 'cost' => 1500]);
        $this->assertSame(1, $vehicle->fuelRecords()->count());
        $this->assertSame(1, $vehicle->maintenance()->count());

        // Open-ended emergency alert (end_date = NULL) is visible
        EmergencyAlert::create(['school_id' => $school->id, 'title' => 'Open Notice', 'message' => 'Active notice', 'alert_type' => 'General Alert', 'audience' => 'all', 'effective_date' => today()->toDateString(), 'end_date' => null, 'is_active' => true, 'created_by' => $hr->id]);
        $this->assertTrue(EmergencyAlert::visibleTo($emp)->where('title', 'Open Notice')->exists());

        // LeaveWorkflow ignores spoofed status in $data
        $req = app(LeaveWorkflow::class)->submit($emp, ['leave_type' => 'Medical', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'reason' => 'Flu', 'status' => 'Approved', 'approved_by' => $hr->id, 'decided_at' => now()]);
        $this->assertSame('Pending', $req->status);
        $this->assertNull($req->approved_by);
        $this->assertNull($req->decided_at);
        try {
            app(LeaveWorkflow::class)->submit($emp, [
                'leave_type' => 'Sick', 'start_date' => today()->addDay()->toDateString(),
                'end_date' => today()->addDay()->toDateString(), 'reason' => 'Synthetic invalid type',
            ]);
            $this->fail('Invalid leave type was accepted');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('leave_type', $e->errors());
        }
        $this->assertDatabaseCount('leave_requests', 1);

        // Profile password change requires current_password
        $this->flushSession();
        $this->actingAs($emp)->put(route('profile.update'), [
            'full_name' => 'Emp Updated', 'email' => $emp->email,
            'password' => 'NewStrongPass99!', 'password_confirmation' => 'NewStrongPass99!',
        ])->assertSessionHasErrors('current_password');

        // Students CSV export requires students.manage and sanitizes formulas
        Student::create(['school_id' => $school->id, 'student_number' => 'M-1', 'full_name' => '=CMD|calc', 'email' => 'm1@mod.test', 'status' => 'Active']);
        $this->get(route('student.students.export'))->assertForbidden();
        $this->flushSession();
        $admin = $this->user($school, 'school_admin', 'adm');
        $csv = $this->actingAs($admin)->get(route('student.students.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=CMD|calc", $csv);
    }

    public function test_transcript_counts_absent_exam_in_overall_percentage_denominator(): void
    {
        $school = $this->school('GPA', ['grading_mode' => 'gpa_4']);
        $student = Student::create(['school_id' => $school->id, 'student_number' => 'G-1', 'full_name' => 'Test Scholar', 'email' => 'g1@gpa.test', 'status' => 'Active']);
        $class = SchoolClass::create(['school_id' => $school->id, 'class_code' => 'C1', 'class_name' => 'C1', 'status' => 'Active']);
        $sub1 = Subject::create(['school_id' => $school->id, 'subject_code' => 'S1', 'subject_name' => 'S1', 'credits' => 3, 'status' => 'Active']);
        $sub2 = Subject::create(['school_id' => $school->id, 'subject_code' => 'S2', 'subject_name' => 'S2', 'credits' => 3, 'status' => 'Active']);
        $e1 = Examination::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $sub1->id, 'title' => 'E1', 'exam_date' => today(), 'max_marks' => 100, 'status' => 'Completed', 'roster_frozen_at' => now()]);
        $e2 = Examination::create(['school_id' => $school->id, 'class_id' => $class->id, 'subject_id' => $sub2->id, 'title' => 'E2', 'exam_date' => today(), 'max_marks' => 100, 'status' => 'Completed', 'roster_frozen_at' => now()]);
        Result::create(['school_id' => $school->id, 'student_id' => $student->id, 'exam_id' => $e1->id, 'total_marks' => 90, 'outcome_status' => 'marked', 'published' => true]);
        Result::create(['school_id' => $school->id, 'student_id' => $student->id, 'exam_id' => $e2->id, 'total_marks' => null, 'outcome_status' => 'absent', 'published' => true]);

        $t = app(AcademicTranscriptService::class)->buildForStudent($student);
        $this->assertSame(45.0, $t['summary']['overall_percentage']);
        $this->assertSame(2.0, $t['summary']['cgpa']);
    }
}
