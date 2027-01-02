<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\ParentStudent;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ParentController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Get linked children via parent_student relationship
        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->with(['user' => fn ($q) => $q->where('school_id', $schoolId), 'attendances' => fn ($q) => $q->where('school_id', $schoolId)])
            ->orderBy('full_name')
            ->get();

        // Get active announcements for the parent's school
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('target_roles', ['all', 'parent'])
            ->where('start_date', '<=', now())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()))
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Get unread message count for the parent
        $unreadMessageCount = \App\Models\Message::where('school_id', $schoolId)
            ->where('receiver_id', $user->id)
            ->where('read_status', false)
            ->count();

        // Get total unpaid fees for linked children
        $linkedStudentIds = $linkedStudents->pluck('id');
        $totalUnpaid = 0;
        if ($linkedStudentIds->isNotEmpty()) {
            $totalUnpaid = \App\Models\Invoice::where('school_id', $schoolId)
                ->whereIn('student_id', $linkedStudentIds->toArray())
                ->whereIn('status', ['unpaid', 'overdue'])->with(['payments' => fn ($q) => $q->where('school_id', $schoolId)])->get()->sum('balance');
        }

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('parent.dashboard', compact(
            'user',
            'linkedStudents',
            'announcements',
            'unreadMessageCount',
            'totalUnpaid', 'insights'
        ));
    }

    public function index(): View
    {
        return $this->__invoke();
    }

    public function child(string $studentId): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $student = Student::where('school_id', $schoolId)
            ->where('id', $studentId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->firstOrFail();

        // Get linked parent relationship
        $parentStudent = ParentStudent::where('student_id', $student->id)
            ->where('school_id', $schoolId)->where('parent_id', $user->id)->first();
        $membership = \App\Models\ClassMembership::where('school_id', $schoolId)->where('student_id', $student->id)
            ->current()
            ->whereHas('classModel', fn ($q) => $q->where('school_id', $schoolId))
            ->whereHas('section', fn ($q) => $q->where('school_id', $schoolId)->whereColumn('sections.class_id', 'class_memberships.class_id'))
            ->with(['classModel' => fn ($q) => $q->where('school_id', $schoolId), 'section' => fn ($q) => $q->where('school_id', $schoolId)])
            ->first();

        // Get announcements
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('target_roles', ['all', 'parent'])
            ->where('start_date', '<=', now())
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()))
            ->orderBy('created_at', 'desc')
            ->get();

        // Get attendance
        $attendance = $student->attendances()->where('school_id', $schoolId)->orderByDesc('attendance_date')->get();
        $attendanceData = $this->summarizeAttendance($attendance);

        // Get grades
        $record = \App\Services\StudentAcademicRecord::forStudent($student);

        // Get invoices
        $invoices = $student->invoices()->where('school_id', $schoolId)->whereIn('status', ['unpaid', 'overdue', 'paid'])->with(['payments' => fn ($q) => $q->where('school_id', $schoolId)])->get();
        $invoiceData = $this->summarizeInvoices($invoices);
        $leaveRequests = $student->user_id ? $student->leaveRequests()->where('school_id', $schoolId)->latest()->get() : collect();

        return view('parent.child-dashboard', compact('user', 'student', 'parentStudent', 'membership', 'attendance', 'attendanceData', 'record', 'announcements', 'invoices', 'invoiceData', 'leaveRequests'));
    }

    public function attendance(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->get();

        $studentId = $request->student ?? $linkedStudents->first()?->id;
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->where('id', $studentId)
            ->first();

        $attendanceData = [];
        if ($student) {
            $attendance = $student->attendances()->where('school_id', $schoolId)->orderByDesc('attendance_date')->get();
            $attendanceData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
            ] + $this->summarizeAttendance($attendance);
        }

        return view('parent.attendance', compact('user', 'linkedStudents', 'attendanceData', 'studentId'));
    }

    public function grades(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->get();

        $studentId = $request->student ?? $linkedStudents->first()?->id;
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->where('id', $studentId)
            ->first();

        $gradesData = [];
        if ($student) {
            $gradesData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'record' => \App\Services\StudentAcademicRecord::forStudent($student),
            ];
        }

        return view('parent.grades', compact('user', 'linkedStudents', 'gradesData', 'studentId'));
    }

    public function fees(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->get();

        $studentId = $request->student ?? $linkedStudents->first()?->id;
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id)->where('school_id', $user->school_id);
            })
            ->where('id', $studentId)
            ->first();

        $invoices = [];
        $invoiceData = [];

        if ($student) {
            $invoices = $student->invoices()
                ->where('school_id', $schoolId)
                ->whereIn('status', ['unpaid', 'overdue', 'paid'])
                ->orderBy('due_date', 'asc')->with(['payments' => fn ($q) => $q->where('school_id', $schoolId)])
                ->get();

            $invoiceData = $this->summarizeInvoices($invoices);
            $invoiceData['studentId'] = $student->id;
            $invoiceData['studentName'] = $student->full_name;
        }

        return view('parent.fees', compact('user', 'linkedStudents', 'invoiceData', 'studentId'));
    }

    private function summarizeAttendance($attendance): array
    {
        return [
            'present' => $attendance->where('status', 'present')->count(),
            'late' => $attendance->where('status', 'late')->count(),
            'absent' => $attendance->where('status', 'absent')->count(),
            'excused' => $attendance->where('status', 'excused')->count(),
            'total' => $attendance->count(),
            'attendances' => $attendance,
        ];
    }

    private function summarizeInvoices($invoices): array
    {
        return [
            'invoices' => $invoices,
            'totalUnpaid' => $invoices->whereIn('status', ['unpaid', 'overdue'])->sum('balance'),
            'totalPaid' => $invoices->sum(fn ($invoice) => $invoice->payments->sum('amount')),
        ];
    }

    public function leaveRequests(Request $request): View
    {
        $user = $request->user();
        $linkedStudents = Student::where('school_id', $user->school_id)
            ->whereHas('parentStudent', fn ($q) => $q->where('parent_id', $user->id)->where('school_id', $user->school_id))
            ->orderBy('full_name')->get();
        $studentId = $request->filled('student') ? $request->integer('student') : $linkedStudents->first()?->id;
        $student = $studentId === null ? null : $linkedStudents->firstWhere('id', $studentId);
        abort_if($studentId !== null && ! $student, 404);
        $leaveRequests = $student?->user_id ? $student->leaveRequests()->where('school_id', $user->school_id)
            ->latest('id')->get() : collect();
        $canSubmit = $student && $student->status === 'Active' && $student->user()
            ->where('school_id', $user->school_id)->where('role', 'student')->where('is_active', true)->exists();

        return view('parent.leave', compact('user', 'linkedStudents', 'leaveRequests', 'studentId', 'canSubmit'));
    }

    public function messages(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $messageType = $request->input('type', 'all');
        abort_unless(in_array($messageType, ['all', 'sent', 'received'], true), 422);

        $messages = Message::where('school_id', $schoolId)
            ->where(function ($query) use ($user, $messageType) {
                if ($messageType === 'all') {
                    $query->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
                } elseif ($messageType === 'sent') {
                    $query->where('sender_id', $user->id);
                } else {
                    $query->where('receiver_id', $user->id);
                }
            })
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        $recipients = \App\Models\User::where('school_id', $schoolId)->where('is_active', true)
            ->whereIn('role', ['teacher', 'school_admin', 'admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager'])
            ->orderBy('full_name')->get(['id', 'full_name', 'role']);

        return view('parent.messages', compact('user', 'messageType', 'messages', 'recipients'));
    }

    public function sendMessage(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'receiver_type' => ['required', 'in:student,parent,teacher,staff,school_contact'],
            'receiver_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('users', 'id')->where('school_id', $schoolId)->where('is_active', true)],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        // Tenant isolation: the receiver must belong to the same school.
        $receiver = \App\Models\User::where('id', $request->receiver_id)
            ->where('school_id', $schoolId)
            ->where('is_active', 1)
            ->first();

        if (! $receiver) {
            return back()->withErrors(['receiver_id' => 'Receiver not found in your school or is inactive.']);
        }
        if ($receiver->id === $user->id) {
            return back()->withErrors(['receiver_id' => 'You cannot send a message to yourself.']);
        }

        // Verify the receiver's role matches the declared receiver_type.
        $roleMap = [
            'student' => 'student',
            'parent' => 'parent',
            'teacher' => 'teacher',
            'staff' => ['school_admin', 'admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager'],
            'school_contact' => ['teacher', 'school_admin', 'admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager'],
        ];
        $allowedRoles = $roleMap[$request->receiver_type] ?? [];
        if (is_array($allowedRoles)) {
            if (! in_array($receiver->role, $allowedRoles, true)) {
                return back()->withErrors(['receiver_id' => 'Receiver does not match the selected type.']);
            }
        } elseif ($receiver->role !== $allowedRoles) {
            return back()->withErrors(['receiver_id' => 'Receiver does not match the selected type.']);
        }

        if ($receiver->role === 'student' && ! Student::where('school_id', $schoolId)
            ->where('user_id', $receiver->id)
            ->whereHas('parentStudent', fn ($q) => $q->where('school_id', $schoolId)->where('parent_id', $user->id))->exists()) {
            return back()->withErrors(['receiver_id' => 'The student is not linked to your account.']);
        }
        if ($receiver->role === 'parent' && $receiver->id !== $user->id) {
            return back()->withErrors(['receiver_id' => 'Contact school staff instead.']);
        }

        // Create message
        Message::create([
            'school_id' => $schoolId,
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'content' => $request->message,
            'subject' => $request->subject,
            'type' => 'Parent',
            'read_status' => false,
        ]);

        return back()->with('success', 'Message sent successfully.');
    }

    public function markRead(int $id): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $message = Message::where('school_id', $user->school_id)
            ->where('receiver_id', $user->id)
            ->findOrFail($id);
        $message->update(['read_status' => true]);

        return back()->with('success', 'Message marked as read.');
    }
}
