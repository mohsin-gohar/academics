<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Student::class;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Get linked children via parent_student relationship
        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->with('user', 'attendances')
            ->orderBy('full_name')
            ->get();

        // Get announcements for this school
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get student attendance summaries
        $attendanceData = [];
        foreach ($linkedStudents as $student) {
            $attendanceData[$student->id] = [
                'present' => $student->attendances?->where('status', 'Present')->count() ?? 0,
                'absent' => $student->attendances?->where('status', 'Absent')->count() ?? 0,
                'total' => $student->attendances?->count() ?? 0,
            ];
        }

        // Get grades for linked students
        $gradesData = [];
        foreach ($linkedStudents as $student) {
            $gradesData[$student->id] = $student->grades?->sortByDesc('created_at')->take(5) ?? collect();
        }

        // Get fees/invoices
        $invoices = \App\Models\Invoice::where('school_id', $schoolId)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->with('student')
            ->get();

        return view('parent.dashboard', compact('user', 'linkedStudents', 'attendanceData', 'gradesData', 'announcements', 'invoices'));
    }

    public function child(string $studentId): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $student = Student::where('school_id', $schoolId)
            ->where('id', $studentId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->with(['user', 'attendances', 'grades', 'invoices'])
            ->firstOrFail();

        // Get linked parent relationship
        $parentStudent = \App\Models\ParentStudent::where('student_id', $student->id)
            ->where('parent_id', $user->id)
            ->first();

        // Get announcements
        $announcements = \App\Models\Announcement::where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        // Get attendance
        $attendance = $student->attendances->sortByDesc('attendance_date');

        // Get grades
        $grades = $student->grades->sortByDesc('created_at');

        // Get invoices
        $invoices = $student->invoices->whereIn('status', ['unpaid', 'overdue', 'paid']);

        return view('parent.child-dashboard', compact('user', 'student', 'parentStudent', 'attendance', 'grades', 'announcements', 'invoices'));
    }

    public function attendance(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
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
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $gradesData = [];
        if ($student) {
            $gradesData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'grades' => $student->grades->sortByDesc('created_at'),
            ];
        }

        return view('parent.grades', compact('user', 'linkedStudents', 'gradesData', 'studentId'));
    }

    public function fees(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->where('id', $studentId)
            ->first();

        $invoices = [];
        $invoiceData = [];

        if ($student) {
            $invoices = $student->invoices()
                ->where('school_id', $schoolId)
                ->orderBy('due_date', 'asc')
                ->get();

            $invoiceData = [
                'studentId' => $student->id,
                'studentName' => $student->full_name,
                'invoices' => $invoices,
                'totalUnpaid' => $invoices->whereIn('status', ['unpaid', 'overdue'])->sum('amount'),
                'totalPaid' => $invoices->where('status', 'paid')->sum('amount'),
            ];
        }

        return view('parent.fees', compact('user', 'linkedStudents', 'invoiceData', 'studentId'));
    }

    public function leaveRequests(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $linkedStudents = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $studentId = $request->student ?? '';
        $student = Student::where('school_id', $schoolId)
            ->whereHas('parentStudent', function ($query) {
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
            ->whereHas('parentStudent', function ($query) {
                $query->where('parent_id', $user->id);
            })
            ->get();

        $messageType = $request->type ?? 'all';

        $messages = \App\Models\Message::where('school_id', $schoolId)
            ->where(function ($query) use ($messageType) {
                if ($messageType === 'all' || $messageType === 'sent') {
                    $query->where('sender_id', $user->id);
                }
                if ($messageType === 'all' || $messageType === 'received') {
                    $query->where('receiver_id', $user->id);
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
            'receiver_id' => ['required', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string'],
        ]);

        // Determine the actual receiver based on type
        $receiverType = $request->receiver_type;
        $receiverId = $request->receiver_id;

        // Create message
        \App\Models\Message::create([
            'school_id' => $schoolId,
            'sender_id' => $user->id,
            'receiver_type' => $receiverType,
            'receiver_id' => $receiverId,
            'subject' => $request->subject,
            'message' => $request->message,
            'status' => 'unread',
        ]);

        return back()->with('success', 'Message sent successfully.');
    }
}