<?php

namespace Tests\Feature;

use App\Models\{EmergencyAlert, Notification, School, User};
use Tests\TestCase;

class CampusCommunicationTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(?School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school?->id, 'full_name' => $name, 'email' => $name.'@example.test', 'role' => $role, 'password' => bcrypt('SyntheticPassword'), 'is_active' => true]);
    }

    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public function test_school_notice_dates_audience_revocation_audit_and_legacy_isolation(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-03 10:00:00'));
        $a = $this->school('A');
        $b = $this->school('B');
        $admin = $this->actor($a, 'school_admin', 'Admin');
        $principal = $this->actor($a, 'principal', 'Principal');
        $parent = $this->actor($a, 'parent', 'Parent');
        $student = $this->actor($a, 'student', 'Student');
        $otherParent = $this->actor($b, 'parent', 'ForeignParent');
        $otherAdmin = $this->actor($b, 'school_admin', 'ForeignAdmin');
        $platform = $this->actor(null, 'super_admin', 'Platform');
        // Legacy global rows must never become a default school broadcast.
        EmergencyAlert::create(['title' => 'Unassigned legacy notice', 'message' => 'Not mapped', 'alert_type' => 'General Alert',
            'effective_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_active' => true]);
        $data = ['title' => 'Synthetic parent notice', 'message' => 'Synthetic closure rehearsal', 'alert_type' => 'Emergency Closure',
            'audience' => 'parent', 'effective_date' => '2027-01-03', 'end_date' => '2027-01-04', 'confirm_publish' => '1'];
        $this->asActor($admin)->get('/campus-alerts')->assertOk()->assertSee('Publish a campus notice')->assertDontSee('Unassigned legacy notice');
        $this->post('/campus-alerts', array_replace($data, ['confirm_publish' => '0']))->assertSessionHasErrors('confirm_publish');
        $this->post('/campus-alerts', array_replace($data, ['end_date' => '2027-01-02']))->assertSessionHasErrors('end_date');
        $this->post('/campus-alerts', $data)->assertSessionHas('success');
        $this->post('/campus-alerts', $data)->assertSessionHas('success');
        $notice = EmergencyAlert::where('school_id', $a->id)->firstOrFail();
        $this->assertDatabaseCount('emergency_alerts', 2);
        $this->post('/campus-alerts', array_replace($data, ['title' => 'Future staff notice', 'audience' => 'staff', 'effective_date' => '2027-01-05', 'end_date' => '2027-01-06']))->assertSessionHas('success');
        $this->asActor($parent)->get('/parent')->assertOk()->assertSee('Synthetic parent notice')->assertDontSee('Future staff notice')->assertDontSee('Unassigned legacy notice');
        $this->get('/campus-alerts')->assertOk()->assertSee('Synthetic parent notice')->assertDontSee('Publish a campus notice');
        $this->post('/campus-alerts', $data)->assertForbidden();
        $this->asActor($student)->get('/campus-alerts')->assertOk()->assertDontSee('Synthetic parent notice');
        $this->asActor($otherParent)->get('/parent')->assertOk()->assertDontSee('Synthetic parent notice');
        $this->asActor($otherAdmin)->post('/campus-alerts/'.$notice->id.'/revoke')->assertNotFound();
        $this->asActor($platform)->get('/campus-alerts')->assertForbidden();
        $this->asActor($principal)->get('/principal')->assertOk()->assertDontSee('Future staff notice');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-05 10:00:00'));
        $this->get('/principal')->assertOk()->assertSee('Future staff notice')->assertDontSee('Synthetic parent notice');
        $this->asActor($parent)->get('/parent')->assertOk()->assertDontSee('Synthetic parent notice')->assertDontSee('Future staff notice');
        $future = EmergencyAlert::where('title', 'Future staff notice')->firstOrFail();
        $this->asActor($principal)->post('/campus-alerts/'.$future->id.'/revoke')->assertSessionHas('success');
        $this->post('/campus-alerts/'.$future->id.'/revoke')->assertSessionHas('success');
        $this->get('/principal')->assertOk()->assertDontSee('Future staff notice');
        $this->assertNotNull($future->fresh()->revoked_at);
        $this->assertDatabaseCount('activity_logs', 3);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function makeNotice(?School $school, User $user, string $title): Notification
    {
        return Notification::create(['school_id' => $school?->id, 'user_id' => $user->id, 'title' => $title, 'message' => 'Synthetic inbox message', 'is_read' => false]);
    }

    public function test_personal_notification_mutations_require_recipient_and_current_school_and_use_post(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $recipient = $this->actor($a, 'student', 'Recipient');
        $other = $this->actor($a, 'student', 'OtherRecipient');
        $platform = $this->actor(null, 'super_admin', 'Platform');
        $own = $this->makeNotice($a, $recipient, 'Own notice');
        $second = $this->makeNotice($a, $recipient, 'Own second notice');
        $sameSchool = $this->makeNotice($a, $other, 'Other private notice');
        $foreign = $this->makeNotice($b, $recipient, 'Wrong-school notice');
        $unmapped = $this->makeNotice(null, $recipient, 'Unmapped notice');
        $platformNotice = $this->makeNotice(null, $platform, 'Platform notice');

        $this->asActor($recipient)->get('/notifications')->assertOk()->assertSee('Own notice')
            ->assertDontSee('Other private notice')->assertDontSee('Wrong-school notice')->assertDontSee('Unmapped notice')
            ->assertSee('method="POST"', false)->assertSee('Mark All as Read');
        $this->get('/notifications/mark-read/'.$own->id)->assertStatus(405);
        $this->post('/notifications/mark-read/'.$sameSchool->id)->assertNotFound();
        $this->post('/notifications/mark-unread/'.$sameSchool->id)->assertNotFound();
        $this->post('/notifications/mark-read/'.$foreign->id)->assertNotFound();
        $this->post('/notifications/mark-read/'.$unmapped->id)->assertNotFound();
        $this->post('/notifications/mark-read/'.$own->id)->assertSessionHas('success');
        $this->assertTrue($own->fresh()->is_read);
        $this->assertNotNull($own->fresh()->read_at);
        $this->post('/notifications/mark-unread/'.$own->id)->assertSessionHas('success');
        $this->assertFalse($own->fresh()->is_read);
        $this->assertNull($own->fresh()->read_at);
        $this->post('/notifications/mark-all-read')->assertSessionHas('success');
        foreach ([$own, $second] as $notification) {
            $this->assertTrue($notification->fresh()->is_read);
            $this->assertNotNull($notification->fresh()->read_at);
        }
        foreach ([$sameSchool, $foreign, $unmapped, $platformNotice] as $notification) {
            $this->assertFalse($notification->fresh()->is_read);
        }
        $this->asActor($platform)->get('/notifications')->assertOk()->assertSee('Platform notice')->assertDontSee('Unmapped notice');
        $this->post('/notifications/mark-read/'.$platformNotice->id)->assertSessionHas('success');
    }
}
