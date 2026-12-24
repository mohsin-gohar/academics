<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LibraryBook;
use App\Models\LibraryCopy;
use App\Models\LibraryIssue;
use App\Models\School;
use App\Models\Student;
use App\Models\TransportAllocation;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use App\Models\TransportVehicle;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalIntegrityTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'Synthetic '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'role' => $role, 'email' => $name.'@example.test', 'full_name' => $name, 'password' => bcrypt('synthetic-password'), 'is_active' => true]);
    }

    private function student(School $school, string $name): Student
    {
        $actor = $this->actor($school, 'student', $name);
        return Student::create(['school_id' => $school->id, 'user_id' => $actor->id, 'student_number' => 'STU-'.$name, 'full_name' => $name, 'email' => $actor->email, 'status' => 'Active']);
    }

    private function invoice(School $school, Student $student, string $number): Invoice
    {
        return Invoice::create(['school_id' => $school->id, 'student_id' => $student->id, 'invoice_number' => $number, 'title' => 'Synthetic invoice', 'amount' => 1000.25, 'issued_at' => now(), 'due_date' => today()->addDays(3), 'status' => 'unpaid']);
    }

    public function test_partial_payment_replay_does_not_double_charge_and_balance_is_exact(): void
    {
        $school = $this->school('A');
        $actor = $this->actor($school, 'accountant', 'accountant');
        $invoice = $this->invoice($school, $this->student($school, 'child'), 'INV-A');
        $this->actingAs($actor)->get(route('accountant.finance-desk'))->assertOk()
            ->assertSee('name="payment_date"', false)->assertSee('name="idempotency_key"', false);
        $data = ['invoice_id' => $invoice->id, 'amount' => 200.10, 'payment_date' => today()->toDateString(), 'method' => 'cash', 'idempotency_key' => (string) Str::uuid()];
        $this->post(route('accountant.payment.store'), $data)->assertSessionHas('success');
        $this->post(route('accountant.payment.store'), $data)->assertSessionHas('success');
        $this->assertDatabaseCount('payments', 1);
        $this->assertEqualsWithDelta(800.15, $invoice->fresh()->balance, 0.001);
        $this->get(route('accountant.finance-desk'))->assertSee('800.15');
        $this->post(route('accountant.payment.store'), array_merge($data, ['amount' => 300]))->assertSessionHasErrors('idempotency_key');
        $this->post(route('accountant.payment.store'), array_merge($data, ['amount' => 800.16, 'idempotency_key' => (string) Str::uuid()]))->assertSessionHasErrors('amount');
        $final = array_merge($data, ['amount' => 800.15, 'idempotency_key' => (string) Str::uuid()]);
        $this->post(route('accountant.payment.store'), $final)->assertSessionHas('success');
        $this->post(route('accountant.payment.store'), $final)->assertSessionHas('success');
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertEquals(0, $invoice->fresh()->balance);
    }

    public function test_foreign_invoice_and_online_gateway_rejected(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $accountant = $this->actor($a, 'accountant', 'accountant');
        $invoice = $this->invoice($b, $this->student($b, 'foreign-child'), 'INV-B');
        $data = ['invoice_id' => $invoice->id, 'amount' => 10, 'payment_date' => today()->toDateString(), 'method' => 'cash', 'idempotency_key' => (string) Str::uuid()];
        $this->actingAs($accountant)->post(route('accountant.payment.store'), $data)->assertSessionHasErrors('invoice_id');
        $this->post(route('accountant.payment.store'), array_merge($data, ['method' => 'stripe']))->assertSessionHasErrors('method');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_approved_expense_cannot_be_rewritten_or_deleted(): void
    {
        $school = $this->school('A');
        $principal = $this->actor($school, 'principal', 'principal');
        $expense = Expense::create(['school_id' => $school->id, 'created_by' => $principal->id, 'title' => 'Test expense', 'amount' => 100, 'expense_date' => today(), 'payment_method' => 'cash', 'status' => 'pending']);
        $this->actingAs($principal)->post(route('principal.expenses.approve', $expense->id))->assertSessionHas('success');
        $this->put(route('principal.expenses.update', $expense->id), ['title' => 'Edited', 'amount' => 500, 'expense_date' => today()->toDateString(), 'payment_method' => 'cash'])->assertStatus(409);
        $this->delete(route('principal.expenses.destroy', $expense->id))->assertStatus(409);
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'amount' => 100, 'status' => 'approved']);
    }

    private function copy(School $school, string $code): LibraryCopy
    {
        $book = LibraryBook::create(['school_id' => $school->id, 'title' => 'Synthetic '.$code]);
        return LibraryCopy::create(['school_id' => $school->id, 'book_id' => $book->id, 'copy_code' => $code, 'status' => 'available']);
    }

    public function test_library_issuance_is_scoped_and_copy_status_returns_atomically(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $librarian = $this->actor($a, 'librarian', 'librarian');
        $local = $this->actor($a, 'student', 'local');
        $foreign = $this->actor($b, 'student', 'foreign');
        $copy = $this->copy($a, 'A1');
        $otherCopy = $this->copy($b, 'B1');
        $data = ['copy_id' => $copy->id, 'member_user_id' => $local->id, 'issued_by' => $foreign->id, 'due_date' => today()->addWeek()->toDateString()];
        $this->actingAs($librarian)->post(route('library.issues.store'), array_merge($data, ['copy_id' => $otherCopy->id]))->assertSessionHasErrors('copy_id');
        $this->post(route('library.issues.store'), array_merge($data, ['member_user_id' => $foreign->id]))->assertSessionHasErrors('member_user_id');
        $this->post(route('library.issues.store'), $data)->assertSessionHas('success');
        $issue = LibraryIssue::firstOrFail();
        $this->assertSame($librarian->id, $issue->issued_by);
        $this->assertSame('issued', $copy->fresh()->status);
        $this->post(route('library.issues.store'), $data)->assertSessionHasErrors('copy_id');
        $this->post(route('library.issues.return', $issue->id))->assertSessionHas('success');
        $this->assertSame('available', $copy->fresh()->status);
        $this->assertSame('returned', $issue->fresh()->status);
        $this->post(route('library.issues.return', $issue->id))->assertStatus(409);
    }

    private function route(School $school, string $name, int $capacity): array
    {
        $vehicle = TransportVehicle::create(['school_id' => $school->id, 'registration_no' => 'TEST-'.$name, 'capacity' => $capacity, 'status' => 'active']);
        $route = TransportRoute::create(['school_id' => $school->id, 'route_name' => $name, 'vehicle_id' => $vehicle->id]);
        $stop = TransportStop::create(['school_id' => $school->id, 'route_id' => $route->id, 'stop_name' => 'Stop-'.$name]);
        return [$route, $stop];
    }

    public function test_transport_rejects_foreign_and_wrong_route_stops_duplicate_and_overcapacity(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $manager = $this->actor($a, 'transport_manager', 'transport');
        $student = $this->student($a, 'local');
        $second = $this->student($a, 'second');
        $foreign = $this->student($b, 'foreign');
        [$route, $stop] = $this->route($a, 'A1', 1);
        [$otherRoute, $otherStop] = $this->route($a, 'A2', 2);
        [$foreignRoute, $foreignStop] = $this->route($b, 'B1', 2);
        $data = ['student_id' => $student->id, 'route_id' => $route->id, 'stop_id' => $stop->id, 'academic_session' => '2026-27', 'status' => 'active'];
        $this->actingAs($manager)->post(route('transport.allocations.store'), array_merge($data, ['route_id' => $foreignRoute->id, 'stop_id' => $foreignStop->id]))->assertSessionHasErrors('stop_id');
        $this->post(route('transport.allocations.store'), array_merge($data, ['stop_id' => $otherStop->id]))->assertSessionHasErrors('stop_id');
        $this->post(route('transport.allocations.store'), array_merge($data, ['student_id' => $foreign->id]))->assertNotFound();
        $this->post(route('transport.allocations.store'), $data)->assertSessionHas('success');
        $this->post(route('transport.allocations.store'), $data)->assertSessionHasErrors('student_id');
        $this->post(route('transport.allocations.store'), array_merge($data, ['student_id' => $second->id]))->assertSessionHasErrors('route_id');
        $this->assertDatabaseCount('transport_allocations', 1);
        $allocation = TransportAllocation::firstOrFail();
        $this->delete(route('transport.allocations.destroy', $allocation->id))->assertSessionHas('success');
        $this->assertDatabaseHas('transport_allocations', ['id' => $allocation->id, 'status' => 'inactive']);
        $this->post(route('transport.allocations.store'), array_merge($data, ['student_id' => $second->id]))->assertSessionHas('success');
    }

    public function test_parent_child_fee_and_attendance_views_show_actual_partial_balance_and_only_linked_child(): void
    {
        $school = $this->school('A');
        $accountant = $this->actor($school, 'accountant', 'accountant');
        $parent = $this->actor($school, 'parent', 'parent');
        $child = $this->student($school, 'linked');
        $other = $this->student($school, 'unlinked');
        \App\Models\ParentStudent::create(['school_id' => $school->id, 'parent_id' => $parent->id, 'student_id' => $child->id, 'relationship' => 'Parent']);
        $invoice = $this->invoice($school, $child, 'INV-LINKED');
        $this->invoice($school, $other, 'INV-PRIVATE');
        \App\Models\Payment::create(['school_id' => $school->id, 'invoice_id' => $invoice->id, 'amount' => 250.25, 'payment_date' => today(), 'method' => 'cash', 'received_by' => $accountant->id]);
        \App\Models\Attendance::create(['school_id' => $school->id, 'student_id' => $child->id, 'attendance_date' => today(), 'status' => 'present']);
        $this->actingAs($parent)->get(route('parent.fees'))->assertOk()->assertSee('750.00')->assertSee('250.25')->assertSee('INV-LINKED')->assertDontSee('INV-PRIVATE');
        $this->get(route('parent.child', $child->id))->assertOk()->assertSee('750.00')->assertSee('Present: 1');
        $this->get(route('parent.child', $other->id))->assertNotFound();
        $this->get(route('parent.attendance'))->assertOk()->assertSee('Present: 1');
    }

    public function test_hr_rejects_foreign_department_and_student_profiles(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $hr = $this->actor($a, 'hr_manager', 'hr');
        $teacher = $this->actor($a, 'teacher', 'teacher');
        $student = $this->actor($a, 'student', 'student');
        $department = \App\Models\Department::create(['school_id' => $a->id, 'name' => 'Local Department']);
        $foreign = \App\Models\Department::create(['school_id' => $b->id, 'name' => 'Foreign Department']);
        $this->actingAs($hr)->post(route('hr.employees.store'), ['user_id' => $teacher->id, 'department_id' => $foreign->id])->assertSessionHasErrors('department_id');
        $this->post(route('hr.employees.store'), ['user_id' => $student->id, 'department_id' => $department->id])->assertNotFound();
        $this->post(route('hr.employees.store'), ['user_id' => $teacher->id, 'department_id' => $department->id])->assertSessionHas('success');
        $profile = \App\Models\EmployeeProfile::firstOrFail();
        $this->assertSame($teacher->id, $profile->user_id);
        $this->delete(route('hr.employees.destroy', $profile->id))->assertSessionHas('success');
        $this->assertDatabaseHas('employee_profiles', ['id' => $profile->id, 'status' => 'terminated']);
    }

    public function test_announcement_delivers_only_active_target_school_notifications_and_archives(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $admin = $this->actor($a, 'school_admin', 'admin');
        $parent = $this->actor($a, 'parent', 'parent');
        $teacher = $this->actor($a, 'teacher', 'teacher');
        $otherParent = $this->actor($b, 'parent', 'other');
        $inactive = $this->actor($a, 'parent', 'inactive');
        $inactive->update(['is_active' => false]);
        $this->actingAs($admin)->post(route('school-admin.announcements.store'), ['title' => 'Test notice', 'content' => 'Synthetic content', 'target_roles' => 'parent', 'priority' => 'Normal'])->assertSessionHas('success');
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['user_id' => $parent->id, 'school_id' => $a->id, 'title' => 'Test notice']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $teacher->id, 'title' => 'Test notice']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $otherParent->id, 'title' => 'Test notice']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $inactive->id, 'title' => 'Test notice']);
        $notice = \App\Models\Announcement::firstOrFail();
        $this->post(route('school-admin.announcements.archive', $notice->id))->assertSessionHas('success');
        $this->assertDatabaseHas('announcements', ['id' => $notice->id, 'is_active' => false]);
    }
}
