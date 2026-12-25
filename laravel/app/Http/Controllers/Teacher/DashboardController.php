<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\{Assessment, Attendance, Course, Enrollment, StudentMark};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private function courses(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isTeacher() && $user->school_id, 403);
        return Course::where('school_id', $user->school_id)->where('instructor_id', $user->id);
    }

    private function roster(Request $request)
    {
        $school = $request->user()->school_id;
        return Enrollment::where('school_id', $school)->where('status', 'Enrolled')
            ->whereHas('student', fn ($q) => $q->where('school_id', $school))
            ->whereIn('course_id', $this->courses($request)->select('id'));
    }

    public function __invoke(Request $request)
    {
        $school = $request->user()->school_id;
        $courses = $this->courses($request)->orderBy('course_name')->get();
        $roster = $this->roster($request)->with(['course', 'student' => fn ($q) => $q
            ->withCount([
                'attendances as present' => fn ($a) => $a->where('school_id', $school)->where('status', 'present'),
                'attendances as absent' => fn ($a) => $a->where('school_id', $school)->where('status', 'absent'),
            ])])->orderBy('course_id')->orderBy('student_id')->paginate(25);
        $assignments = Assessment::where('school_id', $school)->where('assessment_type', 'assignment')
            ->whereIn('course_id', $courses->modelKeys())->latest('id')->paginate(25, ['*'], 'assignments');
        return view('teacher.dashboard', compact('courses','roster','assignments'));
    }

    public function takeAttendance(Request $request)
    {
        $data = $request->validate([
            'course_id' => 'required|integer', 'student_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'status' => ['required', Rule::in(['Present','Absent','Late','Excused'])],
        ]);
        $row = $this->roster($request)->where('course_id', $data['course_id'])
            ->where('student_id', $data['student_id'])->firstOrFail();
        Attendance::updateOrCreate([
            'school_id' => $row->school_id, 'student_id' => $row->student_id, 'attendance_date' => $data['date'],
        ], ['status' => strtolower($data['status']), 'marked_by' => $request->user()->id]);
        return back()->with('success', 'Daily attendance saved.');
    }

    public function assignmentCreate(Request $request)
    {
        $data = $request->validate([
            'course_id'=>'required|integer', 'title'=>'required|string|max:200',
            'description'=>'nullable|string|max:5000', 'due_date'=>'required|date_format:Y-m-d',
            'max_score'=>'required|numeric|decimal:0,2|min:0.01|max:999999.99',
        ]);
        $course = $this->courses($request)->findOrFail($data['course_id']);
        Assessment::create([
            'school_id'=>$course->school_id, 'course_id'=>$course->id, 'assessment_type'=>'assignment',
            'title'=>$data['title'], 'description'=>$data['description'] ?? null, 'due_date'=>$data['due_date'],
            'max_marks'=>$data['max_score'], 'created_by'=>$request->user()->id,
        ]);
        return back()->with('success', 'Assignment created.');
    }

    public function assignmentSubmit(Request $request)
    {
        $request->validate(['assignment_id'=>'required|integer','student_id'=>'required|integer','submission_file'=>'prohibited']);
        $assignment = Assessment::where('school_id', $request->user()->school_id)
            ->where('assessment_type', 'assignment')->whereIn('course_id', $this->courses($request)->select('id'))
            ->findOrFail($request->assignment_id);
        $row = $this->roster($request)->where('course_id', $assignment->course_id)
            ->where('student_id', $request->student_id)->firstOrFail();
        $data = $request->validate(['score'=>'required|numeric|decimal:0,2|min:0|max:'.$assignment->max_marks]);
        StudentMark::updateOrCreate([
            'school_id'=>$row->school_id, 'assessment_id'=>$assignment->id, 'student_id'=>$row->student_id,
        ], ['marks_obtained'=>$data['score'], 'graded_by'=>$request->user()->id, 'graded_at'=>now()]);
        return back()->with('success', 'Assignment score saved.');
    }
}
