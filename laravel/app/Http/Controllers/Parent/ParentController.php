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
                $query->where('parent_id', $user->id);
            })
            ->with('user', 'attendances')
            ->orderBy('full_name')
            ->get();

        // Get active announcements for the parent's school
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // Get unread message count for the parent
        $unreadMessageCount = \App\Models\Message::where('school_id', $schoolId)
            ->where('receiver_id', $user->id)
            ->where('read_status', 0)
            ->count();

        // Get total unpaid fees for linked children
        $linkedStudentIds = $linkedStudents->pluck('id');
        $totalUnpaid = 0;
        if ($linkedStudentIds->isNotEmpty()) {
            $totalUnpaid = \App\Models\Invoice::where('school_id', $schoolId)
                ->whereIn('student_id', $linkedStudentIds->toArray())
                ->whereIn('status', ['unpaid', 'overdue'])
                ->with('payments')->get()->sum(fn ($invoice) => $invoice->balance);
        }

        return view('parent.dashboard', compact(
            'user',
            'linkedStudents',
            'announcements',
            'unreadMessageCount',
            'totalUnpaid'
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
                $query->where('parent_id', $user->id);
            })
            ->with(['user', 'attendances', 'grades', 'invoices.payments'])
            ->firstOrFail();

        // Get linked parent relationship
        $parentStudent = ParentStudent::where('student_id', $student->id)
            ->where('parent_id', $user->id)
            ->first();

        // Get announcements
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        // Attendance history plus the summary the tab renders.
        $attendance = $student->attendances->sortByDesc('attendance_date');
        $attendanceData = (object) [
            'present' => $attendance->where('status', 'Present')->count(),
            'absent' => $attendance->where('status', 'Absent')->count(),
            'total' => $attendance->count(),
            'attendances' => $attendance,
        ];

        // Get grades
        $grades = $student->grades->sortByDesc('created_at');

        // Invoices and balance summary.
        $invoices = $student->invoices->whereIn('status', ['unpaid', 'overdue', 'paid']);
        $invoiceData = (object) [
            'invoices' => $invoices,
            'totalUnpaid' => $invoices->whereIn('status', ['unpaid', 'overdue'])->sum(fn ($invoice) => $invoice->balance),
            'totalPaid' => $invoices->sum(fn ($invoice) => $invoice->payments->sum('amount')),
        ];

        // Leave requests for this child.
        $leaveRequests = $student->leaveRequests()
            ->where('school_id', $schoolId)
            ->orderByDesc('created_at')
            ->get();

        $school = $student->school;

        return view('parent.child-dashboard', compact('user', 'student', 'parentStudent', 'attendance', 'attendanceData', 'grades', 'announcements', 'invoices', 'invoiceData', 'leaveRequests', 'school'));
    }

    public function attendance(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $attendanceData = [];
        if ($student) {
            $attendanceData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'present' => $student->attendances?->where('status', 'Present')->count() ?? 0,
                'absent' => $student->attendances?->where('status', 'Absent')->count() ?? 0,
                'total' => $student->attendances?->count() ?? 0,
                'attendances' => $student->attendances->sortByDesc('attendance_date'),
            ];
        }

        return view('parent.attendance', compact('user', 'linkedStudents', 'attendanceData', 'studentId'));
    }

    public function grades(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $gradesData = [];
        if ($student) {
            $marks = \App\Models\StudentMark::query()
                ->where('student_marks.student_id', $student->id)
                ->where('student_marks.school_id', $schoolId)
                ->join('assessments', 'assessments.id', '=', 'student_marks.assessment_id')
                ->join('courses', 'courses.id', '=', 'assessments.course_id')
                ->orderByDesc('student_marks.graded_at')
                ->get([
                    'student_marks.id',
                    'assessments.title',
                    'courses.course_name',
                    'courses.course_code',
                    'student_marks.marks_obtained',
                    'assessments.max_marks',
                    'student_marks.remarks',
                    'student_marks.graded_at',
                ]);

            $gradesData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'grades' => $student->grades->sortByDesc('created_at'),
                'marks' => $marks,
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
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $invoices = [];
        $invoiceData = [];

        if ($student) {
            $invoices = $student->invoices()->with('payments')
                ->where('school_id', $schoolId)
                ->orderBy('due_date', 'asc')
                ->get();

            $invoiceData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'invoices' => $invoices,
                'totalUnpaid' => $invoices->whereIn('status', ['unpaid', 'overdue'])->sum(fn ($invoice) => $invoice->balance),
                'totalPaid' => $invoices->sum(fn ($invoice) => $invoice->payments->sum('amount')),
            ];
        }

        return view('parent.fees', compact('user', 'linkedStudents', 'invoiceData', 'studentId'));
    }

    public function leaveRequests(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $leaveRequests = [];
        if ($student) {
            $leaveRequests = $student->leaveRequests()
                ->where('school_id', $schoolId)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('parent.leave', compact('user', 'linkedStudents', 'leaveRequests', 'studentId'));
    }

    public function messages(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) use ($user) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $messageType = $request->type ?? 'all';

        $messages = Message::where('school_id', $schoolId)
            ->where(function ($query) use ($user, $messageType) {
                if ($messageType === 'sent') {
                    $query->where('sender_id', $user->id);
                } elseif ($messageType === 'received') {
                    $query->where('receiver_id', $user->id);
                } else {
                    $query->where('sender_id', $user->id)
                        ->orWhere('receiver_id', $user->id);
                }
            })
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        return view('parent.messages', compact('user', 'messageType', 'messages'));
    }

    public function sendMessage(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'receiver_type' => ['required', 'in:student,parent,teacher,staff'],
            'receiver_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string'],
        ]);

        // Tenant isolation: the receiver must belong to the same school.
        $receiver = \App\Models\User::where('id', $request->receiver_id)
            ->where('school_id', $schoolId)
            ->where('is_active', 1)
            ->first();

        if (! $receiver) {
            return back()->withErrors(['receiver_id' => 'Receiver not found in your school or is inactive.']);
        }

        // Verify the receiver's role matches the declared receiver_type.
        $roleMap = [
            'student' => 'student',
            'parent' => 'parent',
            'teacher' => 'teacher',
            'staff' => ['super_admin', 'school_admin', 'admin', 'principal', 'accountant', 'hr_manager', 'librarian', 'transport_manager'],
        ];
        $allowedRoles = $roleMap[$request->receiver_type] ?? [];
        if (is_array($allowedRoles)) {
            if (! in_array($receiver->role, $allowedRoles, true)) {
                return back()->withErrors(['receiver_id' => 'Receiver does not match the selected type.']);
            }
        } elseif ($receiver->role !== $allowedRoles) {
            return back()->withErrors(['receiver_id' => 'Receiver does not match the selected type.']);
        }

        // Create message
        Message::create([
            'school_id' => $schoolId,
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'receiver_type' => $request->receiver_type,
            'content' => $request->message,
            'subject' => $request->subject,
            'type' => 'Parent',
            'read_status' => 0,
        ]);

        return back()->with('success', 'Message sent successfully.');
    }
}
