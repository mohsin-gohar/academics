<?php

namespace Tests\Feature;

use App\Models\ParentStudent;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ParentChildPageTest extends TestCase
{
    private function makeSchool(string $code = 'SCH-P1'): School
    {
        return School::create([
            'school_name' => 'Parent School',
            'school_code' => $code,
            'school_email' => strtolower($code) . '@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    private function makeUser(School $school, string $role, string $email): User
    {
        return User::create([
            'full_name' => $role . ' user',
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    private function makeStudent(School $school, User $user, string $email): Student
    {
        return Student::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'student_number' => 'STU-P1-001',
            'full_name' => 'Child Student',
            'email' => $email,
            'enrollment_date' => now()->toDateString(),
            'status' => 'Active',
        ]);
    }

    #[Test]
    public function parent_can_view_a_linked_child(): void
    {
        $school = $this->makeSchool();
        $parent = $this->makeUser($school, 'parent', 'parent@example.com');
        $studentUser = $this->makeUser($school, 'student', 'child@example.com');
        $student = $this->makeStudent($school, $studentUser, 'child@example.com');

        ParentStudent::create([
            'school_id' => $school->id,
            'parent_id' => $parent->id,
            'student_id' => $student->id,
            'relationship' => 'Parent',
            'is_primary' => true,
        ]);

        $invoice = \App\Models\Invoice::create(['school_id' => $school->id, 'student_id' => $student->id,
            'invoice_number' => 'PARENT-AUDIT', 'title' => 'Tuition', 'amount' => 100, 'status' => 'unpaid', 'issued_at' => now()]);
        \App\Models\Payment::create(['school_id' => $school->id, 'invoice_id' => $invoice->id, 'amount' => 60,
            'payment_date' => now()->toDateString(), 'method' => 'cash']);
        $this->actingAs($parent)->get('/parent')->assertViewHas('totalUnpaid', fn ($amount) => (float) $amount === 40.0);
        $this->get('/parent/fees?student='.$student->id)->assertViewHas('invoiceData', fn ($data) => (float) $data['totalUnpaid'] === 40.0 && (float) $data['totalPaid'] === 60.0);
        $this->actingAs($parent)
            ->get('/parent/children/' . $student->id)
            ->assertOk()
            ->assertViewHas('invoiceData', fn ($data) => (float) $data->totalUnpaid === 40.0 && (float) $data->totalPaid === 60.0)
            ->assertSee('Child Student');
    }

    #[Test]
    public function parent_cannot_view_an_unlinked_child(): void
    {
        $school = $this->makeSchool('SCH-P2');
        $parent = $this->makeUser($school, 'parent', 'parent2@example.com');
        $studentUser = $this->makeUser($school, 'student', 'child2@example.com');
        $student = $this->makeStudent($school, $studentUser, 'child2@example.com');

        $this->actingAs($parent)
            ->get('/parent/children/' . $student->id)
            ->assertNotFound();
    }
}
