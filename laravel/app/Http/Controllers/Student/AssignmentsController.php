<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Assessment, AssessmentTextSubmission, Course, Enrollment, School, Student, StudentMark, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentsController extends Controller
{
    private function student(Request $request): Student
    {
        $user=$request->user();
        abort_unless($user->role==='student' && $user->school_id,403);
        $students=Student::where('school_id',$user->school_id)->where('user_id',$user->id)->limit(2)->get();
        abort_if($students->count()>1,409,'Ask your school to resolve duplicate student linkage.');
        abort_unless($students->first() && $students->first()->status==='Active',403);
        return $students->first();
    }

    public function index(Request $request)
    {
        $student=$this->student($request); $school=$student->school_id;
        $courses=Enrollment::where('school_id',$school)->where('student_id',$student->id)->where('status','Enrolled')
            ->whereHas('course',fn($q)=>$q->where('school_id',$school)->where('status','Active'))->pluck('course_id');
        $assignments=Assessment::where('school_id',$school)->whereIn('assessment_type',['assignment','project'])->where('accepts_text_submissions',true)
            ->whereHas('course',fn($q)=>$q->where('school_id',$school))
            ->where(fn($q)=>$q->whereIn('course_id',$courses)->orWhereHas('textSubmissions',fn($s)=>$s->where('school_id',$school)->where('student_id',$student->id)))
            ->with(['course','textSubmissions'=>fn($q)=>$q->where('school_id',$school)->where('student_id',$student->id),
                'marks'=>fn($q)=>$q->where('school_id',$school)->where('student_id',$student->id)])->orderByDesc('due_date')->paginate(20);
        return view('student.assignments',compact('assignments','courses'));
    }

    public function submit(Request $request, int $id)
    {
        $student=$this->student($request);$school=$student->school_id;
        $data=$request->validate(['answer'=>'required|string|max:10000','submission_file'=>'prohibited','file'=>'prohibited']);
        DB::transaction(function() use($request,$student,$school,$id,$data){
            abort_unless(School::whereKey($school)->lockForUpdate()->firstOrFail()->isAccessible()
                && User::whereKey($request->user()->id)->where('school_id',$school)->where('role','student')->where('is_active',true)->exists(),403);
            $student=Student::whereKey($student->id)->where('school_id',$school)->where('user_id',$request->user()->id)->where('status','Active')->lockForUpdate()->firstOrFail();
            $assignment=Assessment::where('school_id',$school)->whereIn('assessment_type',['assignment','project'])->where('accepts_text_submissions',true)->whereKey($id)->lockForUpdate()->firstOrFail();
            Course::where('school_id',$school)->where('status','Active')->whereKey($assignment->course_id)->lockForUpdate()->firstOrFail();
            abort_unless(Enrollment::where('school_id',$school)->where('student_id',$student->id)->where('course_id',$assignment->course_id)->where('status','Enrolled')->lockForUpdate()->first(),403);
            $exists=AssessmentTextSubmission::where('assessment_id',$id)->where('student_id',$student->id)->first();
            if ($exists) {
                if ($exists->school_id===$school && $exists->answer===$data['answer']) return;
                throw ValidationException::withMessages(['answer'=>'A submission already exists. Submitted answers cannot be replaced.']);
            }
            if (! $assignment->due_date || $assignment->due_date->lt(today())) throw ValidationException::withMessages(['answer'=>'The submission deadline has passed.']);
            $item=AssessmentTextSubmission::create(['school_id'=>$school,'assessment_id'=>$id,'student_id'=>$student->id,
                'answer'=>$data['answer'],'submitted_at'=>now()]);
            ActivityLog::create(['user_id'=>$request->user()->id,'action'=>'assignment.submitted','entity_type'=>'assessment_text_submission',
                'entity_id'=>$item->id,'description'=>'Text assignment hand-in recorded.']);
        });
        return back()->with('success','Assignment submitted. Your grade is not yet released.');
    }
}
