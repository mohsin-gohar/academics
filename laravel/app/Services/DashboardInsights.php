<?php

namespace App\Services;

use App\Models\{AdmissionApplication, AssessmentTextSubmission, Attendance, Course, EmployeeProfile, Enrollment, Expense, Invoice, LeaveRequest, LibraryCopy, LibraryIssue, Payment, PayrollPeriod, School, SchoolEvent, SchoolGroup, SchoolSubscription, Student, Task, TransportAllocation, TransportRoute, TransportVehicle, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class DashboardInsights
{
    private function metric(string $label, string|int|float $value, string $detail = ''): array
    {
        return compact('label', 'value', 'detail');
    }

    private function row(string $label, ?float $value, ?string $display = null): array
    {
        return ['label' => $label, 'value' => $value, 'display' => $display ?? ($value === null ? 'No records' : number_format($value, 0))];
    }

    private function panel(string $title, string $description, array $metrics, string $seriesTitle, array $series, array $actions, string $seriesNote = ''): array
    {
        return compact('title', 'description', 'metrics', 'seriesTitle', 'series', 'actions', 'seriesNote');
    }

    private function action(string $label, string $route): array
    {
        return ['label' => $label, 'url' => route($route)];
    }

    public function forUser(User $user): array
    {
        abort_unless($user->is_active, 403);
        if ($user->role === 'super_admin') {
            return $this->platform();
        }
        abort_unless($user->school_id, 403);
        $school = (int) $user->school_id;
        return match ($user->role) {
            'school_admin', 'admin', 'principal' => $this->campus($user, $school),
            'accountant' => $this->accountant($school),
            'teacher' => $this->teacher($user, $school),
            'student' => $this->student($user, $school),
            'parent' => $this->parent($user, $school),
            'hr_manager' => $this->hr($school),
            'librarian' => $this->library($school),
            'transport_manager' => $this->transport($school),
            default => abort(403),
        };
    }

    private function platform(): array
    {
        $start = today()->startOfMonth()->subMonths(5);
        $growth = School::query()->where('created_at', '>=', $start)->where('created_at', '<=', now())
            ->selectRaw('SUBSTR(created_at, 1, 7) as month_key, COUNT(*) as total')->groupBy('month_key')->pluck('total', 'month_key');
        $series = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $series[] = $this->row($month->format('M Y'), (float) ($growth[$month->format('Y-m')] ?? 0));
        }
        $trialSoon = School::accessible()->where('status', 'trial')->whereBetween('trial_ends_at', [now(), now()->addDays(30)])->count();
        $subSoon = SchoolSubscription::currentlyActive()->where('expires_at', '<=', now()->addDays(30))->count();
        return $this->panel('Platform command center', 'Onboarding, branches and renewals across the platform.', [
            $this->metric('School groups', SchoolGroup::count(), 'Multi-campus networks'),
            $this->metric('Trials ending soon', $trialSoon, 'Within 30 days'),
            $this->metric('Subscriptions expiring', $subSoon, 'Within 30 days'),
            $this->metric('Schools not accessible', School::count() - School::accessible()->count(), 'Review account access'),
        ], 'School registrations by month', $series, [
            $this->action('Manage schools', 'super-admin.schools.index'), $this->action('School groups', 'school-groups.index'),
        ], 'New school records per calendar month, not sales or collected revenue.');
    }

    private function attendanceSeries(int $school, ?array $studentIds = null): array
    {
        $start = today()->subDays(6);
        $attendance = Attendance::where('school_id', $school)
            ->whereHas('student', fn ($q) => $q->where('school_id', $school))
            ->whereDate('attendance_date','>=',$start)->whereDate('attendance_date','<=',today());
        if ($studentIds !== null) {
            $attendance->whereIn('student_id', $studentIds);
        }
        $days = $attendance->selectRaw("DATE(attendance_date) as attendance_date, COUNT(*) as recorded, SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as attended")
            ->groupByRaw('DATE(attendance_date)')->get()->keyBy(fn ($r) => $r->attendance_date->format('Y-m-d'));
        $series = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $data = $days->get($day->toDateString());
            $pct = $data && $data->recorded ? round(100 * $data->attended / $data->recorded, 1) : null;
            $series[] = $this->row($day->format('D d'), $pct, $pct === null ? 'Not recorded' : $pct.'%');
        }
        return $series;
    }

    private function currency(int $school): string
    {
        return InstitutionProfile::currency(School::find($school));
    }

    private function campus(User $user, int $school): array
    {
        $pendingAdmissions = AdmissionApplication::where('school_id', $school)->whereIn('status', ['submitted','under_review'])->count();
        $leave = LeaveRequest::where('school_id', $school)->pending()->whereHas('user', fn ($q) => $q->where('school_id', $school))->count();
        $expenses = Expense::where('school_id', $school)->pending()->count();
        $enroll = AdmissionApplication::where('school_id', $school)->where('status', 'enrolled')->whereDate('enrolled_on', '>=', today()->startOfMonth())->count();
        $actions = [$this->action('Admissions follow-ups', 'admission-followups.index'), $this->action('Admissions desk', 'admissions.index'), $this->action('Class timetable', 'timetable.index'), $this->action('Curriculum progress','curriculum.index'),$this->action('Activities & labs','campus-activities.index'),$this->action('Campus targets','campus-targets.index'),$this->action('Student support desk','student-support.index')];
        if ($user->role === 'principal') {
            $actions[] = $this->action('Approvals workspace', 'principal.workspace');
        } else {
            $actions[] = $this->action('Fee ledger', 'accountant.finance-desk');
        }
        $followups = \App\Models\AdmissionFollowup::where('school_id',$school)->whereIn('status',\App\Models\AdmissionFollowup::OPEN_STATUSES);
        $metrics = [
            $this->metric('Follow-ups due',(clone $followups)->whereDate('next_followup_on','<=',today())->count(),'Open enquiries due now'),
            $this->metric('Unassigned enquiries',(clone $followups)->needsAssignment()->count(),'No active eligible campus owner'),
            $this->metric('Admissions to review', $pendingAdmissions, 'Submitted or under review'),
            $this->metric('Enrolled this month', $enroll, 'Through admissions desk'),
            $this->metric('Leave requests', $leave, 'Pending'),
            $this->metric('Expense approvals', $expenses, 'Pending'),
        ];
        if ($user->role === 'principal') {
            $metrics[] = $this->metric('Active students', Student::where('school_id',$school)->active()->count(),'Campus roster');
            $metrics[] = $this->metric('Active faculty', User::where('school_id',$school)->where('role','teacher')->where('is_active',true)->count(),'Campus faculty');
        } else {
            $collected = $this->paymentQuery($school)->whereDate('payment_date','>=',today()->startOfMonth())->whereDate('payment_date','<=',today())->sum('amount');
            $cur = $this->currency($school);
            $metrics[] = $this->metric('Collected this month',$cur.' '.number_format((float)$collected,2),'Recorded receipts');
            $metrics[] = $this->metric('Current outstanding',$cur.' '.number_format($this->outstanding($school),2),'After recorded payments');
        }
        return $this->panel($user->role === 'principal' ? 'Academic command center' : 'Campus command center', 'Daily operations and upcoming decisions for your campus.', $metrics,
            'Recorded attendance · last 7 days', $this->attendanceSeries($school), $actions,
            'Present and late entries divided by recorded entries. Unrecorded days are not counted as absence.');
    }

    public function invoiceQuery(int $school): Builder
    {
        return Invoice::where('school_id', $school)->whereHas('student', fn ($q) => $q->where('school_id', $school));
    }

    public function paymentQuery(int $school): Builder
    {
        return Payment::where('school_id', $school)->whereHas('invoice', fn ($q) => $q->where('school_id', $school)->whereHas('student', fn ($st) => $st->where('school_id', $school)));
    }

    public function outstanding(int $school, ?array $studentIds = null, bool $overdue = false): float
    {
        $invoices = $this->invoiceQuery($school)->whereIn('status', ['unpaid','overdue']);
        if ($studentIds !== null) {
            $invoices->whereIn('student_id', $studentIds);
        }
        if ($overdue) {
            $invoices->whereDate('due_date', '<', today());
        }
        $source = $invoices->select(['id','amount','discount_amount'])->withSum(['payments as paid_amount' => fn ($q) => $q->where('school_id', $school)], 'amount');
        $total = DB::query()->fromSub($source->toBase(), 'open_balances')
            ->selectRaw('COALESCE(SUM(CASE WHEN (amount - COALESCE(discount_amount,0)) > COALESCE(paid_amount,0) THEN (amount - COALESCE(discount_amount,0)) - COALESCE(paid_amount,0) ELSE 0 END),0) AS total')->first()->total;
        return round((float) $total, 2);
    }

    private function accountant(int $school): array
    {
        $start = today()->startOfMonth()->subMonths(5);
        $payments = $this->paymentQuery($school);
        $monthly = (clone $payments)->whereDate('payment_date','>=',$start)->whereDate('payment_date','<=',today())
            ->selectRaw('SUBSTR(payment_date, 1, 7) as month_key, SUM(amount) as total')->groupBy('month_key')->pluck('total', 'month_key');
        $cur = $this->currency($school);
        $series = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->copy()->addMonths($i);
            $amount = (float) ($monthly[$month->format('Y-m')] ?? 0);
            $series[] = $this->row($month->format('M Y'), $amount, $cur.' '.number_format($amount, 2));
        }
        $monthCollected = (clone $payments)->whereDate('payment_date','>=',today()->startOfMonth())->whereDate('payment_date','<=',today())->sum('amount');
        return $this->panel('Finance command center', 'Recorded offline collections and remaining invoice balances.', [
            $this->metric('Collected this month', $cur.' '.number_format((float) $monthCollected, 2), 'Cash, bank, cheque'),
            $this->metric('Current outstanding', $cur.' '.number_format($this->outstanding($school), 2), 'After recorded payments'),
            $this->metric('Past-due balance', $cur.' '.number_format($this->outstanding($school, null, true), 2), 'Unpaid amount past due'),
        ], 'Monthly receipts', $series, [$this->action('Record payments', 'accountant.finance-desk'), $this->action('New invoice', 'accountant.fees.create'),$this->action('Fee ledger & vouchers','accountant.ledger'),$this->action('Campus targets','campus-targets.index')],
            'Receipts grouped by payment date; not a historical closing balance.');
    }

    private function teacher(User $user, int $school): array
    {
        $courseIds = Course::where('school_id', $school)->where('instructor_id', $user->id)->where('status','Active')->pluck('id');
        $enrolled = Enrollment::where('school_id',$school)->whereIn('course_id',$courseIds)->active()->whereHas('student',fn ($q) => $q->where('school_id',$school)->active());
        $studentIds = $enrolled->distinct()->pluck('student_id')->all();
        $grading = AssessmentTextSubmission::where('school_id',$school)->whereNull('released_at')
            ->whereHas('assessment',fn ($q) => $q->where('school_id',$school)->whereIn('course_id',$courseIds))
            ->whereHas('student',fn ($q) => $q->where('school_id',$school))->count();
        $tasks = Task::where('school_id',$school)->whereIn('course_id',$courseIds)->whereIn('student_id',$studentIds)
            ->whereIn('status',['Pending','In Progress'])->whereDate('due_date','<',today())->count();
        $slots = app(TimetableConflicts::class)->current($school)->where('teacher_id',$user->id)->whereIn('course_id',$courseIds)
            ->where('day_of_week',today()->format('l'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from','<=',today()))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until','>=',today()))->count();
        return $this->panel('Teaching command center', 'Your courses, learner activity and work waiting for review.', [
            $this->metric('Classes today', $slots, 'Scheduled timetable slots'),
            $this->metric('Active learners', count($studentIds), 'Unique enrolled students'),
            $this->metric('Submissions to review', $grading, 'Text submissions not released'),
            $this->metric('Overdue tasks', $tasks, 'Open completion tasks'),
        ], 'Your learners’ attendance · last 7 days', $this->attendanceSeries($school,$studentIds),
            [$this->action('My timetable','timetable.index'),$this->action('Assignment review','teacher.online-assignments.index'),$this->action('Course progress','curriculum.index')],
            'Daily campus attendance for learners enrolled in your active courses; not per-course attendance.');
    }

    private function student(User $user, int $school): array
    {
        $linked = Student::where('school_id',$school)->where('user_id',$user->id)->limit(2)->get();
        abort_if($linked->count()>1,409,'Duplicate student linkage requires school support.');
        $student = $linked->first();
        $ids = $student ? [$student->id] : [];
        $tasks = Task::where('school_id',$school)->where(function ($q) use ($user,$student) {
            $q->where(fn ($q) => $q->whereNull('student_id')->where('user_id',$user->id));
            if ($student) $q->orWhere('student_id',$student->id);
        });
        $completed = (clone $tasks)->where('status','Completed')->count();
        $total = (clone $tasks)->count();
        $due = (clone $tasks)->whereIn('status',['Pending','In Progress'])->whereDate('due_date','>=',today())->whereDate('due_date','<=',today()->addDays(7))->count();
        $courseIds = Enrollment::where('school_id',$school)->whereIn('student_id',$ids)->active()
            ->whereHas('course',fn ($q) => $q->where('school_id',$school)->active())->pluck('course_id');
        $slots = app(TimetableConflicts::class)->current($school)->whereIn('course_id',$courseIds)
            ->where('day_of_week',today()->format('l'))
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from','<=',today()))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until','>=',today()))->count();
        $streak=0; $recorded=Attendance::where('school_id',$school)->whereIn('student_id',$ids)->orderByDesc('attendance_date')->limit(90)->pluck('status');
        foreach($recorded as $status) { if (!in_array($status,['present','late'],true)) break; $streak++; }
        return $this->panel('My learning center', 'Stay on top of your own learning and deadlines.', [
            $this->metric('Active courses', $courseIds->count(), 'Current enrollments'),
            $this->metric('Tasks completed', $completed.' / '.$total, 'Completion tasks, not grades'),
            $this->metric('Attendance streak', $recorded->isEmpty() ? '—' : ($streak===90?'90+':$streak), 'Consecutive recorded attendance entries'),
            $this->metric('Tasks due soon', $due, 'Next 7 days'),
            $this->metric('Classes today', $slots, 'Scheduled timetable slots'),
            $this->metric('My outstanding fees', $student ? $this->currency($school).' '.number_format($this->outstanding($school,$ids),2) : '—', 'Remaining balance only'),
        ], 'My attendance · last 7 days', $this->attendanceSeries($school,$ids),
            [$this->action('My assignments','student.assignments.index'),$this->action('My timetable','timetable.index'),$this->action('My course progress','curriculum.index'),$this->action('Book activities & labs','campus-activities.index'),$this->action('My fee statement','student.fees'),$this->action('Attendance history','student.attendance-history'),$this->action('Support requests','student-support.index')], 'Recorded daily attendance only; missing records are not absences.');
    }

    private function parent(User $user, int $school): array
    {
        $children = Student::where('school_id',$school)->whereHas('parentStudent',fn ($q) => $q->where('school_id',$school)->where('parent_id',$user->id))->get(['id','full_name']);
        $ids=$children->pluck('id')->all();
        $since=today()->subDays(29)->toDateString();
        $attendance=Attendance::where('school_id',$school)->whereIn('student_id',$ids)->whereDate('attendance_date','>=',$since)->whereDate('attendance_date','<=',today())
            ->selectRaw("student_id, COUNT(*) AS recorded, SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as attended")->groupBy('student_id')->get()->keyBy('student_id');
        $series=[];
        foreach($children as $child){$r=$attendance->get($child->id);$pct=$r&&$r->recorded?round(100*$r->attended/$r->recorded,1):null;$series[]=$this->row($child->full_name,$pct,$pct===null?'Not recorded':$pct.'%');}
        $recentAbsent=Attendance::where('school_id',$school)->whereIn('student_id',$ids)->where('status','absent')->whereDate('attendance_date','>=',today()->subDays(6))->whereDate('attendance_date','<=',today())->count();
        return $this->panel('Family overview', 'A private view of your linked children only.', [
            $this->metric('Linked children', $children->count(), 'Your family'),
            $this->metric('Daily absences this week', $recentAbsent, 'Last 7 calendar days'),
            $this->metric('Outstanding fees', $this->currency($school).' '.number_format($this->outstanding($school,$ids),2), 'After recorded payments'),
        ], 'Daily attendance by child · last 30 days', $series, [$this->action('Daily attendance','parent.attendance'),$this->action('Course / lecture attendance','course-attendance.index'),$this->action('Results','parent.grades'),$this->action('Fee statements','parent.fees'),$this->action('Course progress','curriculum.index'),$this->action('Support requests','student-support.index')], 'Recorded daily days only: present and late count as attended. Missing days are not absences. Course / lecture sessions are reported separately.');
    }

    private function hr(int $school): array
    {
        $periods=PayrollPeriod::where('school_id',$school)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
        $series=[]; foreach(['open','processed','paid'] as $status)$series[]=$this->row(ucfirst($status),(float)($periods[$status]??0));
        $contracts=EmployeeProfile::where('school_id',$school)->whereDate('contract_end','>=',today())->whereDate('contract_end','<=',today()->addDays(30))->count();
        return $this->panel('People operations center','Contract, leave and payroll follow-ups for your campus.',[
            $this->metric('Contracts ending soon',$contracts,'Next 30 days'),
            $this->metric('Pending leave',LeaveRequest::where('school_id',$school)->pending()->whereHas('user',fn($q)=>$q->where('school_id',$school))->count(),'Awaiting review'),
            $this->metric('Payroll periods to process',(int)($periods['open']??0),'Open periods'),
        ],'Payroll period status',$series,[$this->action('Employee directory','hr.employees'),$this->action('Review leave','hr.leave'),$this->action('Manage payroll','hr.payroll')]);
    }

    private function library(int $school): array
    {
        $copyCounts=LibraryCopy::where('school_id',$school)->whereHas('book',fn($q)=>$q->where('school_id',$school))->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
        $series=[];foreach(LibraryCopy::STATUSES as $status)$series[]=$this->row(ucfirst($status),(float)($copyCounts[$status]??0));
        $issues=LibraryIssue::where('school_id',$school)->active()->whereHas('copy',fn($q)=>$q->where('school_id',$school))->whereHas('member',fn($q)=>$q->where('school_id',$school));
        return $this->panel('Circulation center','Inventory condition and time-sensitive returns.',[
            $this->metric('Due in next 7 days',(clone $issues)->whereDate('due_date','>=',today())->whereDate('due_date','<=',today()->addDays(7))->count(),'Active loans'),
            $this->metric('Overdue loans',(clone $issues)->whereDate('due_date','<',today())->count(),'Follow-up needed'),
            $this->metric('Damaged or lost copies',(int)($copyCounts['damaged']??0)+(int)($copyCounts['lost']??0),'Inventory attention'),
        ],'Copy availability',$series,[$this->action('Book catalog','library.catalog.index'),$this->action('Circulation desk','library.issues.index')]);
    }

    private function transport(int $school): array
    {
        $routes=TransportRoute::where('school_id',$school)->withCount(['allocations as assigned_count'=>fn($q)=>$q->where('school_id',$school)->active()->whereHas('student',fn($s)=>$s->where('school_id',$school))])->orderByDesc('assigned_count')->orderBy('id')->limit(6)->get();
        $series=$routes->map(fn($r)=>$this->row($r->route_name,(float)$r->assigned_count))->all();
        $vehicle=TransportVehicle::where('school_id',$school)->active();
        return $this->panel('Fleet operations center','Vehicle coverage, insurance reminders and route allocations.',[
            $this->metric('Active vehicles',(clone $vehicle)->count(),'In service'),
            $this->metric('Insurance expiring',(clone $vehicle)->whereDate('insurance_expiry','>=',today())->whereDate('insurance_expiry','<=',today()->addDays(30))->count(),'Next 30 days'),
            $this->metric('Routes without vehicle',TransportRoute::where('school_id',$school)->where(fn($q)=>$q->whereNull('vehicle_id')->orWhereDoesntHave('vehicle',fn($v)=>$v->where('school_id',$school)->active()))->count(),'Assignment needed'),
        ],'Top routes by assigned students',$series,[$this->action('Transport setup','transport.setup.index'),$this->action('Allocate students','transport.allocations.index')],
            'Active allocations only; assignment count is not vehicle capacity.');
    }
}
