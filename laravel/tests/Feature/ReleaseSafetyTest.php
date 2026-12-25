<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ReleaseSafetyTest extends TestCase
{
    private function user(string $role = 'teacher'): User
    {
        $school = School::create([
            'school_name' => 'Release Test School',
            'school_code' => 'RELEASE',
            'school_email' => 'school@example.test',
            'owner_name' => 'Test Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        return User::create([
            'school_id' => $school->id,
            'full_name' => 'Release Test Account',
            'email' => 'person@example.test',
            'role' => $role,
            'is_active' => 1,
            'password' => Hash::make('old-password-123'),
            'session_version' => 'old-version',
        ]);
    }

    public function test_password_reset_rejects_invalid_token_and_accepts_valid_token_only_once(): void
    {
        $user = $this->user();
        $this->get('/reset-password/invalidtoken?email=person%40example.test')
            ->assertRedirect(route('password.request'));

        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertViewIs('auth.reset-password');

        $data = ['token' => $token, 'email' => $user->email, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->post(route('password.update'), $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertNotSame('old-version', $user->fresh()->session_version);
        $this->assertFalse(Password::broker()->tokenExists($user->fresh(), $token));
    }

    public function test_forgot_password_does_not_disclose_account_existence(): void
    {
        $user = $this->user();
        Notification::fake();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $known->assertRedirect('/forgot-password');
        $known->assertSessionHas('success', 'If an active account exists, a password reset link has been sent.');
        Notification::assertSentTo($user, ResetPassword::class);

        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.test']);
        $unknown->assertSessionHas('success', 'If an active account exists, a password reset link has been sent.');
    }

    public function test_student_cannot_access_sensitive_department_routes(): void
    {
        $user = $this->user('student');
        $this->actingAs($user);
        foreach (['/student/students', '/accountant/finance-desk', '/principal/workspace', '/hr/payroll', '/library/issues', '/transport/allocations', '/school-admin/announcements', '/parent/children'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/school-admin/announcements', [])->assertForbidden();
    }

    public function test_teacher_cannot_access_sensitive_finance_hr_or_student_management(): void
    {
        $this->actingAs($this->user('teacher'));
        foreach (['/student/students', '/accountant/finance-desk', '/hr/employees', '/school-admin/announcements'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_expired_reset_and_stale_session_are_rejected(): void
    {
        $user = $this->user();
        $token = Password::broker()->createToken($user);
        $this->travel(61)->minutes();
        $this->get(route('password.reset', ['token'=>$token,'email'=>$user->email]))
            ->assertRedirect(route('password.request'));
        $this->actingAs($user)->withSession(['auth_version'=>'expired'])->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_only_recipient_can_change_notification(): void
    {
        $admin = $this->user('school_admin');
        $teacher = User::create(['school_id'=>$admin->school_id,'role'=>'teacher','full_name'=>'Teacher',
            'email'=>'recipient@example.test','password'=>Hash::make('test-password'),'is_active'=>true]);
        $this->actingAs($admin)->post('/school-admin/announcements', [
            'title'=>'Test','content'=>'School message','target_roles'=>'teacher','priority'=>'Normal',
        ])->assertSessionHas('success');
        $notice = \App\Models\Notification::sole();
        $this->assertEquals($teacher->id, $notice->user_id);
        $this->post('/notifications/mark-read/'.$notice->id)->assertNotFound();
        $this->assertFalse($notice->fresh()->is_read);
    }

    public function test_partial_payment_replay_and_overpayment_are_rejected(): void
    {
        $user = $this->user('accountant');
        $student = \App\Models\Student::create(['school_id'=>$user->school_id,'student_number'=>'ABC',
            'full_name'=>'Student','email'=>'student@example.test','status'=>'Active']);
        $this->actingAs($user)->post('/accountant/fees', ['student_id'=>$student->id,'title'=>'Fee',
            'amount'=>'10.00','due_date'=>today()->toDateString()])->assertSessionHas('success');
        $invoice = \App\Models\Invoice::sole();
        $data = ['invoice_id'=>$invoice->id,'request_id'=>(string) \Illuminate\Support\Str::uuid(),
            'amount'=>'3.33','method'=>'cash','payment_date'=>today()->toDateString()];
        $this->post('/accountant/payment',$data)->assertSessionHas('success');
        $this->get('/accountant/finance-desk')->assertOk()->assertSee('PKR 6.67');
        $parent = $user->replicate();
        $parent->email = 'parent@example.test';
        $parent->role = 'parent';
        $parent->save();
        \App\Models\ParentStudent::create([
            'school_id' => $user->school_id, 'parent_id' => $parent->id,
            'student_id' => $student->id, 'relationship' => 'Parent',
        ]);
        $this->flushSession();
        $this->actingAs($parent)->get('/parent/fees')->assertOk()->assertSee('PKR 6.67')->assertSee('PKR 3.33');
        $this->get('/parent/children/'.$student->id)->assertOk()->assertSee('PKR 6.67');
        $this->get('/parent/fees?student=999999')->assertNotFound();
        $this->flushSession();
        $this->actingAs($user);
        $this->post('/accountant/payment',$data)->assertSessionHasErrors('invoice_id');
        $data['request_id'] = (string) \Illuminate\Support\Str::uuid();
        $data['amount'] = '6.68';
        $this->post('/accountant/payment',$data)->assertSessionHasErrors('amount');
        $data['amount'] = '6.67';
        $this->post('/accountant/payment',$data)->assertSessionHas('success');
        $this->assertDatabaseCount('payments',2);
        $this->assertSame('paid',$invoice->fresh()->status);
    }

    public function test_course_crud_rejects_foreign_instructors_and_duplicate_codes(): void
    {
        $user = $this->user();
        $other = School::findOrFail($user->school_id)->replicate();
        $other->school_code = 'OTHER';
        $other->school_email = 'other@example.test';
        $other->save();
        $foreign = $user->replicate();
        $foreign->email = 'foreign@example.test';
        $foreign->school_id = $other->id;
        $foreign->save();

        $data = [
            'course_code' => 'CS1', 'course_name' => 'Computing', 'credits' => 3,
            'start_date' => '2026-01-01', 'end_date' => '2026-05-01',
            'capacity' => 20, 'status' => 'Active',
        ];
        $url = route('teacher.courses.store');
        $this->actingAs($user)->post($url, $data + ['instructor_id' => $foreign->id])
            ->assertSessionHasErrors('instructor_id');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $course = \App\Models\Course::where('school_id', $user->school_id)->firstOrFail();
        $this->post($url, $data)->assertSessionHasErrors('course_code');
        $this->put($url.'/'.$course->id, $data)->assertSessionHasNoErrors();
        $this->actingAs($foreign)->delete($url.'/'.$course->id)->assertNotFound();
        $this->actingAs($user)->delete($url.'/'.$course->id)->assertRedirect();
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_library_issue_reserves_one_copy_until_return(): void
    {
        $user = $this->user('librarian');
        $member = $user->replicate();
        $member->role = 'student';
        $member->email = 'reader@example.test';
        $member->save();
        $book = \App\Models\LibraryBook::create(['school_id' => $user->school_id, 'title' => 'Sample Book']);
        $copy = \App\Models\LibraryCopy::create([
            'school_id' => $user->school_id, 'book_id' => $book->id, 'copy_code' => 'QA123', 'status' => 'available',
        ]);
        $url = '/library/issues';
        $this->actingAs($user)->get($url.'/create')->assertOk()->assertSee('QA123');
        $data = ['copy_id' => $copy->id, 'member_user_id' => $member->id,
            'issued_by' => $member->id, 'due_date' => today()->addWeek()->toDateString()];
        $this->post($url, $data)->assertSessionHas('success');
        $issue = \App\Models\LibraryIssue::sole();
        $this->assertEquals($user->id, $issue->issued_by);
        $this->assertSame('issued', $copy->fresh()->status);
        $this->get($url)->assertOk()->assertSee('Sample Book');
        $this->get($url.'/'.$issue->id.'/edit')->assertOk()->assertSee('QA123');
        $this->post($url, $data)->assertSessionHasErrors('copy_id');
        $this->post($url.'/'.$issue->id.'/return')->assertSessionHas('success');
        $this->assertSame('available', $copy->fresh()->status);
    }

    public function test_existing_schema_can_be_adopted_without_replacing_account_flags(): void
    {
        $user = $this->user();
        $user->forceFill(['must_change_password' => true])->save();
        foreach ([
            '2026_12_20_000001_create_password_reset_tokens_table',
            '2026_12_25_000001_add_message_subject',
            '2026_12_25_000002_add_payment_request_id',
            '2026_12_25_000003_preserve_password_change_flag',
        ] as $name) {
            (require database_path("migrations/$name.php"))->up();
        }
        $this->assertTrue((bool) $user->fresh()->must_change_password);
        $this->actingAs($user)->get('/teacher')->assertRedirect(route('profile.edit'));
        $this->getJson('/teacher')->assertForbidden();
        $fields = ['email' => $user->email, 'full_name' => $user->full_name];
        $this->put('/profile', $fields)->assertSessionHasErrors(['current_password', 'password']);
        $fields += ['password' => 'new-password-12345', 'password_confirmation' => 'new-password-12345'];
        $this->put('/profile', $fields + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/profile', $fields + ['current_password' => 'old-password-123'])->assertSessionHas('success');
        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->assertNotSame('old-version', $user->fresh()->session_version);
        $this->get('/teacher')->assertOk();
    }

    public function test_student_portal_separates_personal_records_and_school_events(): void
    {
        $user = $this->user('student');
        $other = $user->school->replicate();
        $other->school_code = 'HIDDEN';
        $other->school_email = 'hidden@example.test';
        $other->save();
        foreach ([$user->school, $other] as $school) {
            \App\Models\SchoolEvent::create([
                'school_id' => $school->id, 'created_by' => $user->id,
                'title' => $school->school_code.' event', 'status' => 'Upcoming',
                'event_type' => 'Exam', 'event_date' => today()->addDay(),
            ]);
        }
        foreach ([1, 2] as $i) {
            $student = \App\Models\Student::create([
                'school_id' => $user->school_id, 'user_id' => $i === 1 ? $user->id : null,
                'student_number' => "ID$i", 'full_name' => "Test $i", 'email' => "test$i@example.test",
                'status' => 'Active',
            ]);
            \App\Models\Invoice::create([
                'school_id' => $user->school_id, 'student_id' => $student->id,
                'invoice_number' => "PRIVATE-$i", 'created_by' => $user->id,
                'title' => 'Tuition', 'amount' => 100, 'status' => 'unpaid',
                'issued_at' => now(), 'due_date' => today()->addWeek(),
            ]);
        }
        $this->actingAs($user)->get('/student')->assertOk()
            ->assertSee('RELEASE event')->assertDontSee('HIDDEN event')
            ->assertSee('PRIVATE-1')->assertDontSee('PRIVATE-2')->assertSee('PKR 100.00');
    }
}
