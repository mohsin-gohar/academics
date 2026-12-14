<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffMessagingTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Msg School',
            'school_code' => 'MSG-1',
            'school_email' => 'msg@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    private function makeUser(string $role, ?School $school = null): User
    {
        return User::create([
            'full_name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => 1,
        ]);
    }

    /** @test */
    public function staff_can_view_their_inbox(): void
    {
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('school_admin');

        Message::create([
            'school_id' => $this->school->id,
            'sender_id' => $admin->id,
            'receiver_id' => $teacher->id,
            'receiver_type' => 'teacher',
            'content' => 'Staff meeting on Friday.',
            'subject' => 'Meeting',
            'type' => 'General',
            'read_status' => 0,
        ]);

        $this->actingAs($teacher)
            ->get(route('messaging.index'))
            ->assertOk()
            ->assertSee('Staff meeting on Friday.');
    }

    /** @test */
    public function staff_can_send_a_message_to_a_colleague(): void
    {
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('school_admin');

        $this->actingAs($teacher)
            ->post(route('messaging.send'), [
                'receiver_id' => $admin->id,
                'subject' => 'Supply request',
                'message' => 'We need more chalk.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('messages', [
            'school_id' => $this->school->id,
            'sender_id' => $teacher->id,
            'receiver_id' => $admin->id,
            'subject' => 'Supply request',
        ]);
    }

    /** @test */
    public function staff_cannot_message_users_of_another_school(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other Msg School',
            'school_code' => 'MSG-2',
            'school_email' => 'msg2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $teacher = $this->makeUser('teacher');
        $outsider = $this->makeUser('teacher', $otherSchool);

        $this->actingAs($teacher)
            ->post(route('messaging.send'), [
                'receiver_id' => $outsider->id,
                'subject' => 'Cross-school',
                'message' => 'Should not be delivered.',
            ])
            ->assertSessionHasErrors('receiver_id');

        $this->assertSame(0, Message::count());
    }

    /** @test */
    public function staff_cannot_message_inactive_users(): void
    {
        $teacher = $this->makeUser('teacher');
        $inactive = $this->makeUser('school_admin');
        $inactive->update(['is_active' => 0]);

        $this->actingAs($teacher)
            ->post(route('messaging.send'), [
                'receiver_id' => $inactive->id,
                'subject' => 'Hello',
                'message' => 'Should not be delivered.',
            ])
            ->assertSessionHasErrors('receiver_id');

        $this->assertSame(0, Message::count());
    }

    /** @test */
    public function staff_cannot_message_themselves(): void
    {
        $teacher = $this->makeUser('teacher');

        $this->actingAs($teacher)
            ->post(route('messaging.send'), [
                'receiver_id' => $teacher->id,
                'subject' => 'Note to self',
                'message' => 'Self message.',
            ])
            ->assertSessionHasErrors('receiver_id');

        $this->assertSame(0, Message::count());
    }

    /** @test */
    public function only_the_receiver_can_mark_a_message_read(): void
    {
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('school_admin');
        $other = $this->makeUser('principal');

        $message = Message::create([
            'school_id' => $this->school->id,
            'sender_id' => $teacher->id,
            'receiver_id' => $admin->id,
            'receiver_type' => 'school_admin',
            'content' => 'Private.',
            'subject' => 'Private',
            'type' => 'General',
            'read_status' => 0,
        ]);

        $this->actingAs($other)
            ->post(route('messaging.mark-read', $message->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('messaging.mark-read', $message->id))
            ->assertRedirect();

        $this->assertSame(1, (int) $message->fresh()->read_status);
    }

    /** @test */
    public function inbox_is_scoped_to_the_same_school(): void
    {
        $teacher = $this->makeUser('teacher');
        $otherSchool = School::create([
            'school_name' => 'Other Msg School 3',
            'school_code' => 'MSG-3',
            'school_email' => 'msg3@example.com',
            'owner_name' => 'Owner 3',
            'status' => 'active',
            'is_active' => 1,
        ]);

        Message::create([
            'school_id' => $otherSchool->id,
            'sender_id' => $teacher->id,
            'receiver_id' => $teacher->id,
            'receiver_type' => 'teacher',
            'content' => 'Foreign school message.',
            'subject' => 'Foreign',
            'type' => 'General',
            'read_status' => 0,
        ]);

        // Even a crafted cross-school row must not leak into this school's inbox.
        $this->actingAs($teacher)
            ->get(route('messaging.index', ['type' => 'received']))
            ->assertOk()
            ->assertDontSee('Foreign school message.');
    }

    /** @test */
    public function students_cannot_access_staff_messaging(): void
    {
        $studentUser = $this->makeUser('student');
        $teacher = $this->makeUser('teacher');

        $this->actingAs($studentUser)->get(route('messaging.index'))->assertForbidden();
        $this->actingAs($studentUser)->post(route('messaging.send'), [
            'receiver_id' => $teacher->id,
            'subject' => 'Hi',
            'message' => 'Should not work.',
        ])->assertForbidden();

        $this->assertSame(0, Message::count());
    }
}
