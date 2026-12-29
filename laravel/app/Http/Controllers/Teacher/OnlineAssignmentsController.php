<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Assessment, AssessmentTextSubmission, Course, Enrollment, School, Student, StudentMark, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OnlineAssignmentsController extends Controller
{
    private function school(Request $request): int
    {
        abort_unless($request->user()->role === 'teacher' && $request->user()->school_id, 403);
        return $request->user()->school_id;
    }

    private function lockSchool(Request $request, int $school): void
    {
        $campus = School::whereKey($school)->lockForUpdate()->firstOrFail();
        abort_unless($campus->isAccessible() && User::whereKey($request->user()->id)->where('school_id',$school)
            ->where('role','teacher')->where('is_active',true)->exists(),403);
    }

    private function ownedCourses(Request $request, int $school)
    {
        return Course::where('school_id',$school)->where('instructor_id',$request->user()->id);
    }

    private function assessment(Request $request, int $school, int $id, bool $lock = false): Assessment
    {
        $query = Assessment::where('school_id',$school)->whereIn('assessment_type',['assignment','project'])
            ->where('accepts_text_submissions',true)->whereHas('course', fn($q)=>$q->where('school_id',$school)->where('instructor_id',$request->user()->id))->whereKey($id);
        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function audit(Request $request, string $action, string $type, int $id): void
    {
        ActivityLog::create(['user_id'=>$request->user()->id,'action'=>$action,'entity_type'=>$type,'entity_id'=>$id,
            'description'=>'Text assignment activity recorded.']);
    }

    public function index(Request $request)
    {
        $school=$this->school($request);
        $courses=$this->ownedCourses($request,$school)->where('status','Active')->orderBy('course_name')->get();
        $assignments=Assessment::where('school_id',$school)->whereIn('assessment_type',['assignment','project'])->where('accepts_text_submissions',true)
            ->whereHas('course',fn($q)=>$q->where('school_id',$school)->where('instructor_id',$request->user()->id))
            ->with('course')->withCount(['textSubmissions'=>fn($q)=>$q->where('school_id',$school)->whereNull('released_at')])
            ->latest('id')->paginate(20);
        return view('teacher.online-assignments',compact('courses','assignments'));
    }

    public function publish(Request $request)
    {
        $school=$this->school($request);
        $data=$request->validate(['course_id'=>'required|integer','title'=>'required|string|max:200',
            'description'=>'required|string|max:5000','due_date'=>'required|date_format:Y-m-d|after_or_equal:today',
            'max_marks'=>'required|numeric|decimal:0,2|min:0.01|max:999999.99','assessment_type'=>'nullable|in:assignment,project']);
        DB::transaction(function() use($request,$school,$data){
            $this->lockSchool($request,$school);
            $course=$this->ownedCourses($request,$school)->where('status','Active')->whereKey($data['course_id'])->lockForUpdate()->firstOrFail();
            $item=Assessment::create(array_merge($data,['school_id'=>$school,'assessment_type'=>$data['assessment_type']??'assignment','accepts_text_submissions'=>true,'created_by'=>$request->user()->id]));
            $this->audit($request,'assignment.published','assessment',$item->id);
        });
        return back()->with('success','Text assignment published to enrolled students.');
    }

    public function show(Request $request, int $id)
    {
        $school=$this->school($request); $assignment=$this->assessment($request,$school,$id);
        $submissions=AssessmentTextSubmission::where('school_id',$school)->where('assessment_id',$id)
            ->whereHas('student',fn($q)=>$q->where('school_id',$school))
            ->with(['student'=>fn($q)=>$q->where('school_id',$school)])->latest('id')->paginate(20);
        $marks=StudentMark::where('school_id',$school)->where('assessment_id',$id)->whereIn('student_id',$submissions->pluck('student_id'))->get()->keyBy('student_id');
        return view('teacher.assignment-review',compact('assignment','submissions','marks'));
    }

    public function release(Request $request, int $id, int $submission)
    {
        $school=$this->school($request);
        $data=$request->validate(['score'=>'required|numeric|decimal:0,2|min:0','feedback'=>'nullable|string|max:255']);
        DB::transaction(function() use($request,$school,$id,$submission,$data){
            $this->lockSchool($request,$school);
            $assignment=$this->assessment($request,$school,$id,true);
            // Recheck current course ownership under the same lock.
            $this->ownedCourses($request,$school)->whereKey($assignment->course_id)->lockForUpdate()->firstOrFail();
            $item=AssessmentTextSubmission::where('school_id',$school)->where('assessment_id',$id)->whereKey($submission)->lockForUpdate()->firstOrFail();
            $student=Student::where('school_id',$school)->whereKey($item->student_id)->firstOrFail();
            abort_unless(Enrollment::where('school_id',$school)->where('course_id',$assignment->course_id)->where('student_id',$student->id)->exists(),403);
            if ((float)$data['score']>(float)$assignment->max_marks) throw ValidationException::withMessages(['score'=>'Score cannot exceed the assignment maximum.']);
            $existing=StudentMark::where('assessment_id',$id)->where('student_id',$student->id)->lockForUpdate()->first();
            if ($item->released_at) {
                // A repeated identical request is harmless; never silently replace released grades.
                if ($existing && $existing->school_id===$school && (float)$existing->marks_obtained===(float)$data['score']
                    && $existing->remarks===($data['feedback']??null)) return;
                throw ValidationException::withMessages(['score'=>'This grade has already been released. A reviewed correction is required.']);
            }
            if ($existing) throw ValidationException::withMessages(['score'=>'An existing grade requires reconciliation before release.']);
            StudentMark::create(['school_id'=>$school,'assessment_id'=>$id,'student_id'=>$student->id,'marks_obtained'=>$data['score'],
                'remarks'=>$data['feedback']??null,'graded_by'=>$request->user()->id,'graded_at'=>now()]);
            $item->update(['released_at'=>now()]);
            $this->audit($request,'assignment.grade_released','assessment_text_submission',$item->id);
        });
        return back()->with('success','Grade and feedback released to the student.');
    }
}
