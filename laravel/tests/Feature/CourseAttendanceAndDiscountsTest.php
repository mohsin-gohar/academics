<?php

namespace Tests\Feature;

use App\Models\{Course, CourseAttendance, Enrollment, Invoice, InvoiceInstallment, School, Student, User};
use App\Services\DashboardInsights;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CourseAttendanceAndDiscountsTest extends TestCase
{
    public function test_teacher_marks_course_attendance_and_cannot_mark_unenrolled_or_other_course(): void
    {
        $school = School::create([
            'school_name' => 'Tech Center',
            'school_code' => 'TC',
            'institution_type' => 'center',
            'attendance_mode' => 'course',
            'school_email' => 'tc@example.test',
            'owner_name' => 'Head',
            'status' => 'active',
            'is_active' => true,
        ]);
        $teacher = User::create(['school_id' => $school->id, 'full_name' => 'Trainer A', 'email' => 'ta@tc.test', 'role' => 'teacher', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $otherTeacher = User::create(['school_id' => $school->id, 'full_name' => 'Trainer B', 'email' => 'tb@tc.test', 'role' => 'teacher', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $studentUser = User::create(['school_id' => $school->id, 'full_name' => 'Trainee 1', 'email' => 'st1@tc.test', 'role' => 'student', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);

        $st1 = Student::create(['school_id' => $school->id, 'user_id' => $studentUser->id, 'student_number' => 'TC-1', 'full_name' => 'Trainee 1', 'email' => 'st1@tc.test', 'status' => 'Active']);
        $st2 = Student::create(['school_id' => $school->id, 'student_number' => 'TC-2', 'full_name' => 'Trainee 2', 'email' => 'st2@tc.test', 'status' => 'Active']);

        $c1 = Course::create(['school_id' => $school->id, 'course_code' => 'WEB-1', 'course_name' => 'Web Dev', 'credits' => 3, 'instructor_id' => $teacher->id, 'status' => 'Active', 'created_by' => $teacher->id]);
        $c2 = Course::create(['school_id' => $school->id, 'course_code' => 'AI-1', 'course_name' => 'AI Track', 'credits' => 3, 'instructor_id' => $otherTeacher->id, 'status' => 'Active', 'created_by' => $otherTeacher->id]);

        Enrollment::create(['school_id' => $school->id, 'student_id' => $st1->id, 'course_id' => $c1->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);

        $this->actingAs($teacher)->get(route('course-attendance.index', ['course_id' => $c1->id]))->assertOk()->assertSee('Trainee 1');
        $this->get(route('course-attendance.index', ['course_id' => $c2->id]))->assertForbidden();

        // Can mark enrolled student
        $this->post(route('course-attendance.store'), [
            'course_id' => $c1->id,
            'session_date' => today()->toDateString(),
            'session_label' => 'Lecture 1',
            'entries' => [
                $st1->id => ['status' => 'present', 'remarks' => 'On time'],
            ],
        ])->assertSessionHas('success');

        $this->assertSame(1, CourseAttendance::where('course_id', $c1->id)->where('student_id', $st1->id)->count());

        // Cannot mark unenrolled student
        $this->post(route('course-attendance.store'), [
            'course_id' => $c1->id,
            'session_date' => today()->toDateString(),
            'session_label' => 'Lecture 2',
            'entries' => [
                $st2->id => ['status' => 'absent'],
            ],
        ])->assertForbidden();

        // Student sees own lecture attendance rate
        $this->flushSession();
        $this->actingAs($studentUser)->get(route('course-attendance.index'))
            ->assertOk()
            ->assertSee('Web Dev')
            ->assertSee('100%');
    }

    public function test_invoice_discounts_scholarships_and_installments_reconcile_accurately(): void
    {
        $school = School::create([
            'school_name' => 'Apex College',
            'school_code' => 'AC',
            'currency_code' => 'PKR',
            'school_email' => 'ac@example.test',
            'owner_name' => 'Principal',
            'status' => 'active',
            'is_active' => true,
        ]);
        $accountant = User::create(['school_id' => $school->id, 'full_name' => 'Acc', 'email' => 'acc@ac.test', 'role' => 'accountant', 'password' => bcrypt('Pass123456!'), 'is_active' => true]);
        $student = Student::create(['school_id' => $school->id, 'student_number' => 'AC-1', 'full_name' => 'Bilal Ahmed', 'email' => 'bilal@ac.test', 'status' => 'Active']);

        // Gross 1000.00 - Scholarship 100.00 = Net 900.00 split into 3 installments of 300.00
        $this->actingAs($accountant)->post(route('accountant.fees.store'), [
            'student_id' => $student->id,
            'title' => 'Semester Fee',
            'amount' => '1000.00',
            'discount_amount' => '100.00',
            'discount_reason' => 'Merit Scholarship',
            'installments_count' => 3,
            'due_date' => today()->toDateString(),
        ])->assertSessionHas('success');

        $invoice = Invoice::where('school_id', $school->id)->firstOrFail();
        $this->assertSame(900.0, $invoice->net_amount);
        $this->assertSame(3, InvoiceInstallment::where('invoice_id', $invoice->id)->count());
        $this->assertSame(900.0, app(DashboardInsights::class)->outstanding($school->id));

        // Reject discount >= amount
        $this->post(route('accountant.fees.store'), [
            'student_id' => $student->id,
            'title' => 'Invalid Fee',
            'amount' => '500.00',
            'discount_amount' => '500.00',
            'due_date' => today()->toDateString(),
        ])->assertSessionHasErrors('discount_amount');

        // Pay first installment (300.00)
        $this->post(route('accountant.payment.store'), [
            'invoice_id' => $invoice->id,
            'amount' => '300.00',
            'payment_date' => today()->toDateString(),
            'method' => 'cash',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');

        $this->assertSame(600.0, app(DashboardInsights::class)->outstanding($school->id));
        $this->assertSame(1, InvoiceInstallment::where('invoice_id', $invoice->id)->where('status', 'paid')->count());

        // Overpaying net balance is rejected
        $this->post(route('accountant.payment.store'), [
            'invoice_id' => $invoice->id,
            'amount' => '700.00',
            'payment_date' => today()->toDateString(),
            'method' => 'bank',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');

        // Pay remaining 600.00 -> marks invoice paid and all 3 installments paid
        $this->post(route('accountant.payment.store'), [
            'invoice_id' => $invoice->id,
            'amount' => '600.00',
            'payment_date' => today()->toDateString(),
            'method' => 'bank',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0.0, app(DashboardInsights::class)->outstanding($school->id));
        $this->assertSame(3, InvoiceInstallment::where('invoice_id', $invoice->id)->where('status', 'paid')->count());
    }
}
