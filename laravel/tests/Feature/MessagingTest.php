<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\School;
use App\Models\Student;
use App\Models\ParentStudent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_can_send_message_to_student_in_same_school(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $parent = User::create([
            'full_name' => 'Parent',
            'email' => 'parent@example.com',
            'password' => bcrypt('password123'),
            'role' => 'parent',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $student = User::create([
            'full_name' => 'Student',
            'email' => 'student@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $child = Student::create([
            'school_id' => $school->id, 'user_id' => $student->id,
            'student_number' => 'STU-001', 'full_name' => 'Student',
            'email' => 'student@example.com', 'enrollment_date' => today(), 'status' => 'Active',
        ]);
        ParentStudent::create(['school_id' => $school->id, 'parent_id' => $parent->id, 'student_id' => $child->id, 'relationship' => 'Parent']);

        $response = $this->actingAs($parent)->post('/parent/messages', [
            'receiver_type' => 'student',
            'receiver_id' => $student->id,
            'subject' => 'Hello',
            'message' => 'Test message',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('messages', [
            'school_id' => $school->id,
            'sender_id' => $parent->id,
            'receiver_id' => $student->id,
            'subject' => 'Hello',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_cannot_send_message_to_student_in_another_school(): void
    {
        $school1 = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $school2 = School::create([
            'school_name' => 'School Two',
            'school_code' => 'SCH002',
            'school_email' => 's2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $parent = User::create([
            'full_name' => 'Parent',
            'email' => 'parent@example.com',
            'password' => bcrypt('password123'),
            'role' => 'parent',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        $student = User::create([
            'full_name' => 'Student',
            'email' => 'student@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $school2->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($parent)->post('/parent/messages', [
            'receiver_type' => 'student',
            'receiver_id' => $student->id,
            'subject' => 'Cross-school',
            'message' => 'Test message',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('receiver_id');

        $this->assertDatabaseMissing('messages', [
            'sender_id' => $parent->id,
            'receiver_id' => $student->id,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_can_only_see_own_messages(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $parent1 = User::create([
            'full_name' => 'Parent 1',
            'email' => 'parent1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'parent',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $parent2 = User::create([
            'full_name' => 'Parent 2',
            'email' => 'parent2@example.com',
            'password' => bcrypt('password123'),
            'role' => 'parent',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        Message::create([
            'school_id' => $school->id,
            'sender_id' => $parent1->id,
            'receiver_id' => $parent1->id,
            'content' => 'Only parent 1',
            'subject' => 'Private',
            'read_status' => false,
        ]);

        Message::create([
            'school_id' => $school->id,
            'sender_id' => $parent2->id,
            'receiver_id' => $parent2->id,
            'content' => 'Only parent 2',
            'subject' => 'Other',
            'read_status' => false,
        ]);

        $response = $this->actingAs($parent1)->get('/parent/messages');

        $response->assertStatus(200);
        $response->assertSee('Private');
        $response->assertDontSee('Other');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function message_creation_requires_authentication(): void
    {
        $response = $this->post('/parent/messages', [
            'receiver_type' => 'student',
            'receiver_id' => 1,
            'subject' => 'Hello',
            'message' => 'Test',
        ]);

        $response->assertRedirect('/login');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function message_creation_validates_required_fields(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $parent = User::create([
            'full_name' => 'Parent',
            'email' => 'parent@example.com',
            'password' => bcrypt('password123'),
            'role' => 'parent',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($parent)->post('/parent/messages', []);

        $response->assertSessionHasErrors('receiver_type');
        $response->assertSessionHasErrors('receiver_id');
        $response->assertSessionHasErrors('subject');
        $response->assertSessionHasErrors('message');
    }
}
