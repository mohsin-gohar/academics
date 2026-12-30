<?php

namespace Tests\Feature;

use App\Models\{Announcement, ClerkIdentityLink, Expense, Invoice, SchoolEvent, SchoolClass, Subject, CampusActivityBooking, CampusActivitySession, CareerApplication, CareerOpportunity, CareerProfile, Course, CourseLearningResource, CourseTopic, Enrollment, LibraryBook, LibraryCopy, LibraryIssue, Message, ParentStudent, RecognitionAward, RecognitionBadge, School, Student, StudentSupportRequest, Task, TransportAllocation, TransportRoute, TransportStop, TransportVehicle, User};
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CrudLifecycleAuditTest extends TestCase
{
    private function campus(string $code): School
    {
        return School::create(['school_name'=>$code,'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Synthetic Owner','status'=>'active','is_active'=>true]);
    }

    private function actor(School $school, string $role): User
    {
        return User::create(['school_id'=>$school->id,'role'=>$role,'full_name'=>"$role fixture",'email'=>Str::uuid().'@example.test','password'=>bcrypt(Str::random(32)),'is_active'=>true]);
    }

    private function student(School $school, string $name='Synthetic Student', string $status='Active'): Student
    {
        $account=$this->actor($school,'student');
        return Student::create(['school_id'=>$school->id,'user_id'=>$account->id,'student_number'=>'QA-'.Str::random(10),'full_name'=>$name,'email'=>$account->email,'status'=>$status]);
    }

    private function coursePayload(string $code): array
    {
        return ['course_code'=>$code,'course_name'=>'Synthetic Algebra','credits'=>1,'capacity'=>20,'start_date'=>today()->subWeek()->toDateString(),'end_date'=>today()->addMonth()->toDateString(),'status'=>'Active'];
    }

    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public static function studentHistory(): array
    {
        return array_map(fn ($type)=>[$type], ['library','message','guardian','task','booking','recognition','career-profile','career-application','support']);
    }

    #[DataProvider('studentHistory')]
    public function test_student_with_history_cannot_be_deleted(string $type): void
    {
        $school=$this->campus('A'); $admin=$this->actor($school,'school_admin'); $learner=$this->student($school);
        $common=['school_id'=>$school->id,'student_id'=>$learner->id];
        switch ($type) {
            case 'library':
                $book=LibraryBook::create(['school_id'=>$school->id,'title'=>'History']);
                $copy=LibraryCopy::create(['school_id'=>$school->id,'book_id'=>$book->id,'copy_code'=>'QA-1','status'=>'issued']);
                $record=LibraryIssue::create(['school_id'=>$school->id,'copy_id'=>$copy->id,'member_user_id'=>$learner->user_id,'issued_by'=>$admin->id,'due_date'=>today()->addWeek(),'status'=>'active']);
                break;
            case 'message':
                $record=Message::create(['school_id'=>$school->id,'sender_id'=>$admin->id,'receiver_id'=>$learner->user_id,'content'=>'Synthetic message','type'=>'General']);
                break;
            case 'guardian':
                $record=ParentStudent::create($common+['parent_id'=>$this->actor($school,'parent')->id,'relationship'=>'guardian']);
                break;
            case 'task':
                $record=Task::create($common+['title'=>'Synthetic task','description'=>'Practice','status'=>'Pending','user_id'=>$learner->user_id,'due_date'=>today()->addWeek()]);
                break;
            case 'booking':
                $session=CampusActivitySession::create(['school_id'=>$school->id,'title'=>'Synthetic Lab','category'=>'workshop','resource_label'=>'Lab','resource_key'=>'lab','starts_at'=>now()->addDay(),'ends_at'=>now()->addDay()->addHour(),'timezone'=>'UTC','capacity'=>5,'status'=>'scheduled']);
                $record=CampusActivityBooking::create($common+['session_id'=>$session->id,'status'=>'reserved']);
                break;
            case 'recognition':
                $badge=RecognitionBadge::create(['school_id'=>$school->id,'name'=>'Synthetic badge','kind'=>'badge','criteria'=>'Synthetic','points'=>1,'is_active'=>true]);
                $record=RecognitionAward::create($common+['badge_id'=>$badge->id,'period_start'=>today()->startOfMonth(),'points'=>1,'badge_name'=>'Synthetic badge','kind'=>'badge']);
                break;
            case 'career-profile':
                $record=CareerProfile::create($common+['headline'=>'Synthetic','skills'=>'QA','education'=>'QA']);
                break;
            case 'career-application':
                $opportunity=CareerOpportunity::create(['school_id'=>$school->id,'title'=>'Synthetic','organization'=>'QA','description'=>'QA','deadline'=>today()->addWeek(),'status'=>'open']);
                $record=CareerApplication::create($common+['opportunity_id'=>$opportunity->id,'profile_snapshot'=>['headline'=>'QA'],'status'=>'submitted']);
                break;
            case 'support':
                $record=StudentSupportRequest::create($common+['submitted_by'=>$learner->user_id,'category'=>'general','subject'=>'Synthetic support','description'=>'QA','status'=>'open']);
                break;
        }
        $this->asActor($admin)->delete(route('student.students.destroy',$learner->id))->assertSessionHasErrors('student');
        $this->assertDatabaseHas('students',['id'=>$learner->id]);
        $this->assertDatabaseHas('users',['id'=>$learner->user_id]);
        $this->assertDatabaseHas($record->getTable(),['id'=>$record->id]);
    }

    public function test_course_add_edit_delete_and_cross_school_ownership(): void
    {
        $a=$this->campus('A'); $b=$this->campus('B'); $teacher=$this->actor($a,'teacher'); $foreign=$this->actor($b,'teacher');
        $payload=$this->coursePayload('QA-ALG');
        $this->asActor($teacher)->get(route('teacher.courses.create'))->assertOk();
        $this->post(route('teacher.courses.store'),$payload)->assertSessionHas('success');
        $course=Course::where('course_code','QA-ALG')->firstOrFail();
        $this->assertSame($teacher->id,$course->instructor_id);
        $this->get(route('teacher.courses.edit',$course->id))->assertOk();
        $this->get(route('teacher.courses.show',$course->id))->assertOk();
        $this->put(route('teacher.courses.update',$course->id),array_replace($payload,['course_name'=>'Updated Algebra']))->assertSessionHas('success');
        $this->assertSame('Updated Algebra',$course->fresh()->course_name);
        $this->asActor($foreign)->get(route('teacher.courses.edit',$course->id))->assertNotFound();
        $this->put(route('teacher.courses.update',$course->id),$payload)->assertNotFound();
        $this->delete(route('teacher.courses.destroy',$course->id))->assertNotFound();
        $this->asActor($teacher)->delete(route('teacher.courses.destroy',$course->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('courses',['id'=>$course->id]);
    }

    public function test_course_curriculum_and_resource_history_is_retained(): void
    {
        $school=$this->campus('A'); $teacher=$this->actor($school,'teacher');
        $this->asActor($teacher)->post(route('teacher.courses.store'),$this->coursePayload('QA-CUR'))->assertSessionHas('success');
        $course=Course::firstOrFail();
        $this->post(route('curriculum.add',$course->id),['title'=>'Topic one'])->assertSessionHas('success');
        $topic=CourseTopic::firstOrFail();
        $this->post(route('curriculum.deliver',[$course->id,$topic->id]),['delivered_on'=>today()->toDateString()])->assertSessionHas('success');
        $this->post(route('curriculum.resource',$course->id),['title'=>'Revision','kind'=>'exam_prep','content'=>'Synthetic exercise'])->assertSessionHas('success');
        $resource=CourseLearningResource::firstOrFail();
        $this->delete(route('teacher.courses.destroy',$course->id))->assertSessionHasErrors('course');
        $this->assertDatabaseHas('courses',['id'=>$course->id]);
        $this->assertDatabaseHas('course_topics',['id'=>$topic->id]);
        $this->assertDatabaseHas('course_learning_resources',['id'=>$resource->id]);
        $this->assertDatabaseCount('course_topic_deliveries',1);
    }

    public function test_course_attendance_history_guards_both_course_and_student(): void
    {
        $school = $this->campus('A');
        $teacher = $this->actor($school, 'teacher');
        $admin = $this->actor($school, 'school_admin');
        $student = $this->student($school);
        $this->asActor($teacher)->post(route('teacher.courses.store'), $this->coursePayload('QA-ATT'))->assertSessionHas('success');
        $course = Course::firstOrFail();
        $attendance = \App\Models\CourseAttendance::create([
            'school_id' => $school->id, 'course_id' => $course->id, 'student_id' => $student->id,
            'session_date' => today(), 'session_label' => 'Historic session', 'status' => 'present', 'marked_by' => $teacher->id,
        ]);
        $this->delete(route('teacher.courses.destroy', $course->id))->assertSessionHasErrors('course');
        $this->asActor($admin)->delete(route('student.students.destroy', $student->id))->assertSessionHasErrors('student');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertDatabaseHas('course_attendance', ['id' => $attendance->id]);
    }

    public function test_course_capacity_cannot_fall_below_active_enrollments(): void
    {
        $school=$this->campus('A'); $teacher=$this->actor($school,'teacher');
        $payload=$this->coursePayload('QA-CAP');
        $this->asActor($teacher)->post(route('teacher.courses.store'),$payload)->assertSessionHas('success');
        $course=Course::firstOrFail();
        foreach(range(1,2) as $i){
            $learner=$this->student($school);
            Enrollment::create(['school_id'=>$school->id,'course_id'=>$course->id,'student_id'=>$learner->id,'enrollment_date'=>today(),'status'=>'Enrolled']);
        }
        $this->put(route('teacher.courses.update',$course->id),array_replace($payload,['capacity'=>1]))->assertSessionHasErrors('capacity');
        $this->assertSame(20,(int)$course->fresh()->capacity);
        $this->put(route('teacher.courses.update',$course->id),array_replace($payload,['capacity'=>2]))->assertSessionHas('success');
        $this->assertSame(2,(int)$course->fresh()->capacity);
        $otherTeacher=$this->actor($school,'teacher');
        $this->asActor($otherTeacher)->post(route('teacher.courses.store'),$this->coursePayload('QA-OTHER'))->assertSessionHas('success');
        $this->asActor($teacher)->get(route('teacher.courses.index',['q'=>'QA','status'=>'Active']))->assertOk()
            ->assertSee('QA-CAP')->assertSee('2 / 2')->assertSee('0 seats available')->assertDontSee('QA-OTHER');
        $this->get(route('teacher.courses.index',['status'=>'Archived']))->assertOk()->assertSee('No courses match these filters.');
    }

    public function test_transport_allocation_update_and_deactivate_preserve_history(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$manager=$this->actor($a,'transport_manager');
        $learner=$this->student($a);$foreign=$this->student($b);
        $vehicle=TransportVehicle::create(['school_id'=>$a->id,'registration_no'=>'QA-BUS','capacity'=>2,'status'=>'active']);
        $route=TransportRoute::create(['school_id'=>$a->id,'route_name'=>'QA Route','vehicle_id'=>$vehicle->id]);
        $stop=TransportStop::create(['school_id'=>$a->id,'route_id'=>$route->id,'stop_name'=>'QA Stop']);
        $data=['student_id'=>$learner->id,'route_id'=>$route->id,'stop_id'=>$stop->id,'academic_session'=>'2026-QA','status'=>'active'];
        $this->asActor($manager)->get(route('transport.allocations.index'))->assertOk()->assertSee('Add Allocation');
        $this->post(route('transport.allocations.store'),$data)->assertSessionHas('success');
        $allocation=TransportAllocation::firstOrFail();
        $this->get(route('transport.allocations.edit',$allocation->id))->assertOk();
        $this->get(route('transport.allocations.show',$allocation->id))->assertOk();
        $this->get(route('transport.allocations.create'))->assertOk();
        $this->put(route('transport.allocations.update',$allocation->id),array_replace($data,['student_id'=>$foreign->id]))->assertNotFound();
        $this->put(route('transport.allocations.update',$allocation->id),array_replace($data,['academic_session'=>'2027-QA']))->assertSessionHas('success');
        $this->delete(route('transport.allocations.destroy',$allocation->id))->assertSessionHas('success');
        $this->assertDatabaseHas('transport_allocations',['id'=>$allocation->id,'student_id'=>$learner->id,'academic_session'=>'2027-QA','status'=>'inactive']);
        $this->asActor($this->actor($b,'transport_manager'))->delete(route('transport.allocations.destroy',$allocation->id))->assertNotFound();
    }

    public function test_library_renew_and_return_preserve_history_and_prevent_deletion(): void
    {
        $a=$this->campus('A');$librarian=$this->actor($a,'librarian');$learner=$this->student($a);
        $book=LibraryBook::create(['school_id'=>$a->id,'title'=>'Synthetic Loan']);
        $copy=LibraryCopy::create(['school_id'=>$a->id,'book_id'=>$book->id,'copy_code'=>'LOAN-A','status'=>'available']);
        $this->asActor($librarian)->post(route('library.issues.store'),['copy_id'=>$copy->id,'member_user_id'=>$learner->user_id,'due_date'=>today()->addWeek()->toDateString()])->assertSessionHas('success');
        $issue=LibraryIssue::firstOrFail();
        $this->get(route('library.issues.edit',$issue->id))->assertOk();
        $this->get(route('library.issues.show',$issue->id))->assertOk();
        $due=today()->addWeeks(2)->toDateString();
        $this->put(route('library.issues.update',$issue->id),['due_date'=>$due])->assertSessionHas('success');
        $this->assertSame($due,$issue->fresh()->due_date->toDateString());
        $this->delete(route('library.issues.destroy',$issue->id))->assertSessionHasErrors('issue');
        $this->post(route('library.issues.return',$issue->id))->assertSessionHas('success');
        $this->put(route('library.issues.update',$issue->id),['due_date'=>$due])->assertStatus(409);
        $this->delete(route('library.issues.destroy',$issue->id))->assertSessionHasErrors('issue');
        $this->assertDatabaseHas('library_issues',['id'=>$issue->id,'status'=>'returned']);
        $this->assertDatabaseHas('library_copies',['id'=>$copy->id,'status'=>'available']);
        $this->asActor($this->actor($a,'school_admin'))->delete(route('student.students.destroy',$learner->id))->assertSessionHasErrors('student');
    }

    public function test_subject_status_change_and_tenant_guard(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$admin=$this->actor($a,'school_admin');
        $local=Subject::create(['school_id'=>$a->id,'subject_code'=>'QA','subject_name'=>'Synthetic subject','status'=>'Active']);
        $foreign=Subject::create(['school_id'=>$b->id,'subject_code'=>'QA','subject_name'=>'Foreign subject','status'=>'Active']);
        $this->asActor($admin)->post(route('academic.exam-desk.subject-status',$local->id),['status'=>'Inactive'])->assertSessionHas('success');
        $this->post(route('academic.exam-desk.subject-status',$foreign->id),['status'=>'Inactive'])->assertNotFound();
        $this->assertSame('Inactive',$local->fresh()->status);
        $this->assertSame('Active',$foreign->fresh()->status);
        $this->post(route('academic.exam-desk.subject-status',$local->id),['status'=>'Active'])->assertSessionHas('success');
    }

    public function test_invoice_creation_and_foreign_student_guard(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$accountant=$this->actor($a,'accountant');
        $learner=$this->student($a);$foreign=$this->student($b);
        $data=['student_id'=>$learner->id,'title'=>'Synthetic tuition','amount'=>'1250.25','due_date'=>today()->addWeek()->toDateString()];
        $this->asActor($accountant)->get(route('accountant.fees.create'))->assertOk();
        $this->post(route('accountant.fees.store'),array_replace($data,['student_id'=>$foreign->id]))->assertNotFound();
        $this->post(route('accountant.fees.store'),array_replace($data,['amount'=>'0']))->assertSessionHasErrors('amount');
        $this->post(route('accountant.fees.store'),$data)->assertSessionHas('success');
        $invoice=Invoice::firstOrFail();
        $this->assertDatabaseHas('invoices',['id'=>$invoice->id,'school_id'=>$a->id,'student_id'=>$learner->id,'amount'=>1250.25,'status'=>'unpaid']);
        $this->assertDatabaseCount('invoices',1);
        $this->asActor($learner->user)->post(route('accountant.fees.store'),$data)->assertForbidden();
    }

    public function test_expense_create_update_reject_and_pending_delete(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$principal=$this->actor($a,'principal');$foreign=$this->actor($b,'principal');
        $data=['title'=>'Synthetic supplies','amount'=>'100.00','expense_date'=>today()->toDateString(),'payment_method'=>'cash'];
        $this->asActor($principal)->get(route('principal.expenses'))->assertOk();
        $this->get(route('principal.expenses.create'))->assertOk();
        $this->post(route('principal.expenses.store'),$data)->assertSessionHas('success');
        $expense=Expense::firstOrFail();
        $this->get(route('principal.expenses.edit',$expense->id))->assertOk();
        $this->put(route('principal.expenses.update',$expense->id),array_replace($data,['amount'=>'150.00']))->assertSessionHas('success');
        $this->asActor($foreign)->post(route('principal.expenses.reject',$expense->id))->assertNotFound();
        $this->asActor($principal)->post(route('principal.expenses.reject',$expense->id))->assertSessionHas('success');
        $this->assertDatabaseHas('expenses',['id'=>$expense->id,'amount'=>150,'status'=>'rejected']);
        $this->put(route('principal.expenses.update',$expense->id),$data)->assertStatus(409);
        $this->delete(route('principal.expenses.destroy',$expense->id))->assertStatus(409);
        $this->post(route('principal.expenses.store'),array_replace($data,['title'=>'Unused draft']))->assertSessionHas('success');
        $draft=Expense::where('title','Unused draft')->firstOrFail();
        $this->delete(route('principal.expenses.destroy',$draft->id))->assertSessionHas('success');
        $this->assertDatabaseMissing('expenses',['id'=>$draft->id]);
    }

    public function test_career_close_keeps_existing_application_and_rejects_foreign_staff(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$admin=$this->actor($a,'school_admin');$foreign=$this->actor($b,'school_admin');$learner=$this->student($a);
        $learner->update(['date_of_birth'=>today()->subYears(20)]);
        $this->asActor($admin)->post(route('career.settings'),['enabled'=>1])->assertSessionHas('success');
        $this->post(route('career.create'),['title'=>'Synthetic QA internship','organization'=>'QA','description'=>'Synthetic','deadline'=>today()->addWeek()->toDateString()])->assertSessionHas('success');
        $job=CareerOpportunity::firstOrFail();
        $this->asActor($learner->user)->post(route('career.profile'),['headline'=>'QA','skills'=>'QA','education'=>'QA'])->assertSessionHas('success');
        $this->post(route('career.apply',$job->id),['share_internal'=>1])->assertSessionHas('success');
        $application=CareerApplication::firstOrFail();
        $this->asActor($foreign)->post(route('career.settings'),['enabled'=>1])->assertSessionHas('success');
        $this->post(route('career.close',$job->id))->assertNotFound();
        $this->asActor($admin)->post(route('career.close',$job->id))->assertSessionHas('success');
        $this->assertSame('closed',$job->fresh()->status);
        $this->assertDatabaseHas('career_applications',['id'=>$application->id,'status'=>'submitted']);
        $this->asActor($learner->user)->post(route('career.apply',$job->id),['share_internal'=>1])->assertStatus(422);
    }

    public function test_public_visibility_toggles_are_scoped_and_private_notice_stays_private(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$admin=$this->actor($a,'school_admin');$foreign=$this->actor($b,'school_admin');
        $notice=Announcement::create(['school_id'=>$a->id,'title'=>'QA public toggle','content'=>'Synthetic public','target_roles'=>'all','priority'=>'Normal','is_active'=>true,'is_public'=>false]);
        $private=Announcement::create(['school_id'=>$a->id,'title'=>'QA private audience','content'=>'Synthetic private','target_roles'=>'parent','priority'=>'Normal','is_active'=>true,'is_public'=>false]);
        $event=SchoolEvent::create(['school_id'=>$a->id,'title'=>'QA event toggle','event_type'=>'Function','event_date'=>today()->addDay(),'status'=>'Upcoming','is_public'=>false]);
        $this->asActor($foreign)->post(route('school-admin.announcements.visibility',$notice->id),['is_public'=>1])->assertNotFound();
        $this->post(route('school-admin.settings.event-visibility',$event->id),['is_public'=>1])->assertNotFound();
        $this->asActor($admin)->post(route('school-admin.announcements.visibility',$private->id),['is_public'=>1])->assertSessionHasErrors('is_public');
        $this->post(route('school-admin.announcements.visibility',$notice->id),['is_public'=>1])->assertSessionHas('success');
        $this->post(route('school-admin.settings.event-visibility',$event->id),['is_public'=>1])->assertSessionHas('success');
        $this->get(route('school.portal','A'))->assertOk()->assertSee('QA public toggle')->assertSee('QA event toggle')->assertDontSee('QA private audience');
        $this->post(route('school-admin.announcements.visibility',$notice->id),['is_public'=>0])->assertSessionHas('success');
        $this->post(route('school-admin.settings.event-visibility',$event->id),['is_public'=>0])->assertSessionHas('success');
        $this->get(route('school.portal','A'))->assertOk()->assertDontSee('QA public toggle')->assertDontSee('QA event toggle');
    }

    public function test_profile_credential_change_requires_current_password_and_revokes_old_access(): void
    {
        $school=$this->campus('A');$learner=$this->student($school);$user=$learner->user;
        $oldPassword=Str::random(32);$newPassword=Str::random(32);
        $user->forceFill(['password'=>bcrypt($oldPassword),'session_version'=>'before','remember_token'=>Str::random(60),'email_verified_at'=>now()])->save();
        $oldEmail=$user->email;$oldRemember=$user->remember_token;
        $broker=\Illuminate\Support\Facades\Password::broker();$token=$broker->createToken($user);
        $data=['full_name'=>'Synthetic Changed','email'=>'changed@example.test','password'=>$newPassword,'password_confirmation'=>$newPassword];
        $this->asActor($user)->put(route('profile.update'),$data)->assertSessionHasErrors('current_password');
        $this->assertSame($oldEmail,$user->fresh()->email);
        $this->put(route('profile.update'),$data+['current_password'=>'wrong'])->assertSessionHasErrors('current_password');
        $this->get(route('profile.edit'))->assertOk()->assertSee('Current Password');
        $this->put(route('profile.update'),$data+['current_password'=>$oldPassword])->assertRedirect('/login');
        $this->assertGuest();
        $fresh=$user->fresh();
        $this->assertSame('changed@example.test',$fresh->email);
        $this->assertSame('changed@example.test',$learner->fresh()->email);
        $this->assertNull($fresh->email_verified_at);
        $this->assertNotSame('before',$fresh->session_version);
        $this->assertNotSame($oldRemember,$fresh->remember_token);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($newPassword,$fresh->password));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $fresh->id, 'action' => 'profile_password_updated', 'entity_id' => $fresh->id]);
        $this->assertFalse($broker->tokenExists($user,$token));
        $this->withSession(['auth_version'=>'before'])->actingAs($fresh)->get('/student')->assertRedirect('/login');
        $this->assertGuest();
        $this->post(route('login.store'),['email'=>$fresh->email,'password'=>$oldPassword])->assertSessionHasErrors('email');
        $this->post(route('login.store'),['email'=>$fresh->email,'password'=>$newPassword])->assertRedirect('/dashboard');
    }

    public function test_profile_name_only_and_clerk_linked_email_guard(): void
    {
        $school=$this->campus('A');$user=$this->actor($school,'teacher');
        $pass=Str::random(32);$user->forceFill(['password'=>bcrypt($pass),'session_version'=>'original'])->save();
        $this->asActor($user)->put(route('profile.update'),['full_name'=>'Changed display','email'=>$user->email])->assertSessionHas('success');
        $this->assertSame('original',$user->fresh()->session_version);
        ClerkIdentityLink::create(['user_id'=>$user->id,'issuer'=>'https://synthetic.example.test','subject'=>'qa-user','identity_key'=>ClerkIdentityLink::keyFor('https://synthetic.example.test','qa-user')]);
        $this->put(route('profile.update'),['full_name'=>'Changed display','email'=>'different@example.test','current_password'=>$pass])->assertSessionHasErrors('email');
        $this->assertSame($user->email,$user->fresh()->email);
    }

    public function test_remaining_read_forms_public_aliases_and_health(): void
    {
        $school=$this->campus('A');$admin=$this->actor($school,'school_admin');
        $class=SchoolClass::create(['school_id'=>$school->id,'class_code'=>'QA','class_name'=>'Synthetic Class','capacity'=>20,'status'=>'Active']);
        $this->asActor($admin)->get(route('academic.classes.create'))->assertOk();
        $this->get(route('academic.classes.edit',$class->id))->assertOk();
        $this->get(route('student.students.create'))->assertOk();
        $this->get(route('school-admin.announcements.create'))->assertOk();
        $this->post(route('logout'))->assertRedirect('/login');
        foreach(['/index.php'=>'/','/register.php'=>'/register','/auth/login.php'=>'/login','/login.php'=>'/login','/dashboard.php'=>'/dashboard','/reset-password'=>'/forgot-password'] as $from=>$to){
            $this->get($from)->assertRedirect($to);
        }
        foreach(['/schools','/public/index.php','/public/school.php?code=A','/public/school_events.php','/public_events.php','/contact.php','/up'] as $path){
            $this->get($path)->assertOk();
        }
    }

    public function test_framework_private_storage_requires_signature_and_round_trips_synthetic_content(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $file='qa-crud/'.Str::uuid().'.txt';
        $path='/storage/'.$file;
        $this->get($path)->assertForbidden();
        $this->put($path,['data'=>'synthetic'])->assertForbidden();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($file);
        $upload=\Illuminate\Support\Facades\URL::temporarySignedRoute('storage.local.upload',now()->addMinute(),['path'=>$file,'upload'=>true],false);
        $this->call('PUT',$upload,[],[],[],['CONTENT_TYPE'=>'text/plain'],'Synthetic QA content')->assertNoContent();
        $this->assertSame('Synthetic QA content',\Illuminate\Support\Facades\Storage::disk('local')->get($file));
        $download=\Illuminate\Support\Facades\URL::temporarySignedRoute('storage.local',now()->addMinute(),['path'=>$file],false);
        $response=$this->get($download)->assertOk();
        $this->assertSame('Synthetic QA content',$response->streamedContent());
        $this->get($upload)->assertForbidden();
        \Illuminate\Support\Facades\Storage::disk('local')->delete($file);
    }

    public function test_student_directory_search_filters_and_pagination_are_tenant_scoped(): void
    {
        $a=$this->campus('A');$b=$this->campus('B');$admin=$this->actor($a,'school_admin');
        $this->student($a,'Findme Active');
        $this->student($a,'Findme Inactive','Inactive');
        $this->student($b,'Findme Foreign');
        $this->student($a,'Not Matching');
        for($i=0;$i<26;$i++)$this->student($a,sprintf('Paged %02d',$i));
        $this->asActor($admin)->get(route('student.students.index',['q'=>'Findme','status'=>'Active']))->assertOk()
            ->assertSee('Findme Active')->assertDontSee('Findme Inactive')->assertDontSee('Findme Foreign')->assertDontSee('Not Matching');
        $this->get(route('student.students.index',['q'=>'Paged']))->assertOk()->assertSee('Paged 00')->assertDontSee('Paged 25');
        $this->get(route('student.students.index',['q'=>'Paged','page'=>2]))->assertOk()->assertSee('Paged 25')->assertDontSee('Paged 00');
        $this->get(route('student.students.index',['q'=>'%']))->assertOk()->assertDontSee('Findme Active');
        $this->asActor($this->actor($a,'student'))->get(route('student.students.index',['q'=>'Findme']))->assertForbidden();
    }
}
