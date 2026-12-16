<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Notification read-state isolation regressions.
 *
 * Read state is stored per recipient row (the schema enforces user_id NOT NULL,
 * so a shared recipient-less row cannot exist). One user's read action must
 * never modify another user's state, and no row may be claimable by a user who
 * does not own it.
 */
class NotificationIsolationTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'school_name' => 'School A', 'school_code' => 'ISO-A',
            'school_email' => 'a@example.com', 'owner_name' => 'Owner A',
            'status' => 'active', 'is_active' => 1,
        ]);
        $this->schoolB = School::create([
            'school_name' => 'School B', 'school_code' => 'ISO-B',
            'school_email' => 'b@example.com', 'owner_name' => 'Owner B',
            'status' => 'active', 'is_active' => 1,
        ]);

        $this->alice = $this->staff($this->schoolA, 'alice');
        $this->bob = $this->staff($this->schoolA, 'bob');
    }

    private function staff(School $school, string $handle): User
    {
        return User::create([
            'full_name' => ucfirst($handle) . ' Staff',
            'email' => $handle . '-' . uniqid() . '@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    private function notificationFor(User $user, array $overrides = []): Notification
    {
        return Notification::create(array_merge([
            'school_id' => $user->school_id,
            'user_id' => $user->id,
            'message' => 'Message for ' . $user->id,
        ], $overrides));
    }

    #[Test]
    public function mark_as_read_leaves_other_users_row_unread(): void
    {
        $shared = $this->notificationFor($this->alice, ['message' => 'School-wide text']);
        $bobs = $this->notificationFor($this->bob, ['message' => 'School-wide text']);

        $this->actingAs($this->alice)
            ->post(route('notifications.mark-read', $shared->id))
            ->assertRedirect();

        $this->assertTrue($shared->fresh()->is_read);
        $this->assertFalse($bobs->fresh()->is_read);
        $this->assertNull($bobs->fresh()->read_at);
    }

    #[Test]
    public function another_users_notification_cannot_be_marked_read(): void
    {
        $bobs = $this->notificationFor($this->bob);

        $this->actingAs($this->alice)
            ->post(route('notifications.mark-read', $bobs->id))
            ->assertNotFound();

        $this->assertFalse($bobs->fresh()->is_read);
    }

    #[Test]
    public function other_school_notification_cannot_be_marked_read(): void
    {
        $carol = $this->staff($this->schoolB, 'carol');
        $carolsRow = $this->notificationFor($carol);

        $this->actingAs($this->alice)
            ->post(route('notifications.mark-read', $carolsRow->id))
            ->assertNotFound();

        $this->assertFalse($carolsRow->fresh()->is_read);
    }

    #[Test]
    public function mark_all_as_read_is_scoped_to_the_actor(): void
    {
        $this->notificationFor($this->alice);
        $this->notificationFor($this->alice);
        $bobs = $this->notificationFor($this->bob);

        $this->actingAs($this->alice)->post(route('notifications.mark-all-read'))->assertRedirect();

        $this->assertSame(
            0,
            Notification::where('user_id', $this->alice->id)->where('is_read', false)->count()
        );
        $this->assertFalse($bobs->fresh()->is_read);
        $this->assertNull($bobs->fresh()->read_at);
    }

    #[Test]
    public function index_never_lists_another_users_notifications(): void
    {
        $this->notificationFor($this->alice, ['message' => 'Alice only']);
        $bobs = $this->notificationFor($this->bob, ['message' => 'Bob secret']);

        $content = $this->actingAs($this->alice)
            ->get(route('notifications.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Alice only', $content);
        $this->assertStringNotContainsString('Bob secret', $content);
        $this->assertFalse($bobs->fresh()->is_read);
    }

    #[Test]
    public function index_never_lists_other_schools_notifications(): void
    {
        $carol = $this->staff($this->schoolB, 'carol');
        $carolsRow = $this->notificationFor($carol, ['message' => 'School B secret']);

        $content = $this->actingAs($this->alice)
            ->get(route('notifications.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('School B secret', $content);
        $this->assertFalse($carolsRow->fresh()->is_read);
    }

    #[Test]
    public function repeated_mark_as_read_is_idempotent(): void
    {
        $mine = $this->notificationFor($this->alice);

        $this->actingAs($this->alice)->post(route('notifications.mark-read', $mine->id))->assertRedirect();
        $this->actingAs($this->alice)->post(route('notifications.mark-read', $mine->id))->assertRedirect();

        $fresh = $mine->fresh();
        $this->assertTrue((bool) $fresh->is_read);
        $this->assertNotNull($fresh->read_at);
    }
}
