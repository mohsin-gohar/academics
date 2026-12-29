<?php

namespace Tests\Feature;

use App\Models\{Attendance, Course, Enrollment, Expense, Invoice, LeaveRequest, ParentStudent, Payment, School, Student, Task, User};
use App\Services\DashboardInsights;
use Tests\TestCase;

final class DashboardInsightsTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>"QA $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'Owner','status'=>'active','is_active'=>true]);
    }

    private function user(?School $school, string $role, string $name): User
    {
        return User::create(['school_id'=>$school?->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
    }

    private function child(School $school, User $user, string $code): Student
    {
        return Student::create(['school_id'=>$school->id,'user_id'=>$user->id,'full_name'=>$user->full_name,'email'=>$user->email,'student_number'=>$code,'status'=>'Active']);
    }

    private function metric(array $panel, string $label): string|float|int
    {
        return collect($panel['metrics'])->firstWhere('label',$label)['value'];
    }

    public function test_every_role_renders_its_own_command_center_with_safe_empty_states(): void
    {
        $school=$this->school('ROLES');
        $roles=[
            'super_admin'=>['/super-admin','Platform command center'],
            'school_admin'=>['/school-admin','Campus command center'],
            'admin'=>['/school-admin','Campus command center'],
            'principal'=>['/principal','Academic command center'],
            'accountant'=>['/accountant','Finance command center'],
            'hr_manager'=>['/hr','People operations center'],
            'librarian'=>['/library','Circulation center'],
            'transport_manager'=>['/transport','Fleet operations center'],
            'teacher'=>['/teacher','Teaching command center'],
            'student'=>['/student','My learning center'],
            'parent'=>['/parent','Family overview'],
        ];
        foreach($roles as $role=>[$path,$title]){
            $user=$this->user($role==='super_admin'?null:$school,$role,"qa-$role");
            $this->flushSession();
            $this->actingAs($user)->get($path)->assertOk()->assertSee($title)->assertSee('data-dashboard-insights',false)->assertSee('Quick actions');
        }
    }

    public function test_partial_fee_balances_and_parent_child_scope_are_correct(): void
    {
        $a=$this->school('FEES-A');$b=$this->school('FEES-B');
        $parent=$this->user($a,'parent','parent-a');
        $own=$this->child($a,$this->user($a,'student','own-child'),'A1');
        $other=$this->child($a,$this->user($a,'student','other-child'),'A2');
        $foreign=$this->child($b,$this->user($b,'student','foreign-child'),'B1');
        ParentStudent::create(['school_id'=>$a->id,'parent_id'=>$parent->id,'student_id'=>$own->id,'relationship'=>'guardian']);
        foreach([[$a,$own,100.50,35.25],[$a,$other,200,50],[$b,$foreign,9999,777]] as [$school,$student,$amount,$paid]){
            $invoice=Invoice::create(['school_id'=>$school->id,'student_id'=>$student->id,'invoice_number'=>'QA-'.$student->id,'title'=>'Test fees','status'=>'unpaid','amount'=>$amount,'issued_at'=>now(),'due_date'=>today()->subDay()]);
            Payment::create(['school_id'=>$school->id,'invoice_id'=>$invoice->id,'amount'=>$paid,'payment_date'=>today(),'method'=>'cash']);
        }
        $svc=app(DashboardInsights::class);
        $this->assertSame(215.25,$svc->outstanding($a->id));
        $accountant=$this->user($a,'accountant','accountant-a');
        $this->actingAs($accountant)->get('/accountant')->assertOk()
            ->assertSee('PKR 215.25')->assertSee('PKR 65.25')->assertDontSee('foreign-child');
        $this->flushSession();
        $this->actingAs($parent)->get('/parent')->assertOk()->assertSee('PKR 65.25')
            ->assertDontSee('other-child')->assertDontSee('foreign-child')->assertDontSee('PKR 215.25');
        $this->flushSession();
        $this->actingAs($own->user)->get('/student')->assertOk()->assertSee('My outstanding fees')->assertSee('PKR 65.25')->assertDontSee('PKR 215.25');
    }

    public function test_principal_dashboard_lists_real_scoped_pending_approvals_and_can_decide(): void
    {
        $a=$this->school('PR-A');$b=$this->school('PR-B');
        $principal=$this->user($a,'principal','principal-a');
        $teacher=$this->user($a,'teacher','local-teacher');
        $foreign=$this->user($b,'teacher','foreign-teacher');
        $create=function (School $school,User $user,string $title) {
            $leave=LeaveRequest::create(['school_id'=>$school->id,'user_id'=>$user->id,'submitted_by'=>$user->id,'leave_type'=>'Personal','start_date'=>today(),'end_date'=>today(),'reason'=>'fixture','status'=>'Pending']);
            Expense::create(['school_id'=>$school->id,'created_by'=>$user->id,'title'=>$title,'amount'=>100,'expense_date'=>today(),'status'=>'pending']);
            return $leave;
        };
        $local=$create($a,$teacher,'Local expense');
        $create($b,$foreign,'Foreign expense');
        $this->actingAs($principal)->get('/principal')->assertOk()->assertSee('local-teacher')->assertSee('Local expense')->assertDontSee('foreign-teacher')->assertDontSee('Foreign expense');
        $this->post('/principal/workspace/decide',['action'=>'leave_decide','id'=>$local->id,'decision'=>'approve'])->assertSessionHas('success');
        $this->assertSame('Approved',$local->fresh()->status);
    }

    public function test_teacher_and_student_insights_use_only_assigned_learners_and_recorded_attendance(): void
    {
        $a=$this->school('AT-A');$b=$this->school('AT-B');
        $teacher=$this->user($a,'teacher','teacher-a');$otherTeacher=$this->user($a,'teacher','teacher-b');
        $child=$this->child($a,$this->user($a,'student','student-a'),'AA');
        $unassigned=$this->child($a,$this->user($a,'student','student-b'),'AB');
        $foreign=$this->child($b,$this->user($b,'student','student-c'),'BA');
        $course=Course::create(['school_id'=>$a->id,'course_name'=>'Algebra','course_code'=>'ALG','instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'status'=>'Active','capacity'=>30,'credits'=>1,'start_date'=>today()->subMonth(),'end_date'=>today()->addMonth()]);
        Enrollment::create(['school_id'=>$a->id,'student_id'=>$child->id,'course_id'=>$course->id,'status'=>'Enrolled','enrollment_date'=>today()]);
        foreach([[$a,$child,'present'],[$a,$unassigned,'absent'],[$b,$foreign,'absent']] as [$school,$student,$status]){
            Attendance::create(['school_id'=>$school->id,'student_id'=>$student->id,'attendance_date'=>today(),'status'=>$status]);
        }
        Attendance::create(['school_id'=>$a->id,'student_id'=>$child->id,'attendance_date'=>today()->subDay(),'status'=>'late']);
        Task::create(['school_id'=>$a->id,'student_id'=>$child->id,'user_id'=>$child->user_id,'course_id'=>$course->id,'title'=>'Own overdue task','status'=>'Pending','priority'=>'Medium','due_date'=>today()->subDay()]);
        $svc=app(DashboardInsights::class);
        $panel=$svc->forUser($teacher);
        $this->assertSame(1,$this->metric($panel,'Active learners'));
        $this->assertSame(1,$this->metric($panel,'Overdue tasks'));
        $this->assertEquals(100,$panel['series'][6]['value']);
        $this->assertNull($panel['series'][0]['value']);
        $this->assertSame(0,$this->metric($svc->forUser($otherTeacher),'Active learners'));
        $student=$svc->forUser($child->user);
        $this->assertSame(2,$this->metric($student,'Attendance streak'));
        $this->assertEquals(100,$student['series'][6]['value']);
    }
}
