<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, ClassMembership, Examination, Result, School, SchoolClass, Section, Student, Subject};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule, ValidationException};

class ExamDeskController extends Controller
{
    private function school(): int
    {
        $user = auth()->user();
        abort_unless($user->school_id && in_array($user->role, ['school_admin','admin','principal'], true), 403);
        return $user->school_id;
    }

    private function lockSchool(int $school): void
    {
        School::whereKey($school)->lockForUpdate()->firstOrFail();
    }

    private function log(string $action, string $type, int $id): void
    {
        ActivityLog::create(['user_id'=>auth()->id(),'action'=>$action,'entity_type'=>$type,'entity_id'=>$id,'description'=>$action]);
    }

    public function index()
    {
        $school = $this->school();
        $students = Student::where('school_id',$school)->active()->orderBy('full_name')->get();
        $classes = SchoolClass::where('school_id',$school)->active()->orderBy('class_name')->get();
        $sections = Section::where('school_id',$school)->whereIn('class_id',$classes->pluck('id'))->with('classModel')->orderBy('section_name')->get();
        $subjects = Subject::where('school_id',$school)->orderBy('subject_name')->get();
        $memberships = ClassMembership::where('school_id',$school)->current()
            ->whereHas('student',fn($q)=>$q->where('school_id',$school))
            ->whereHas('classModel',fn($q)=>$q->where('school_id',$school))
            ->whereHas('section',fn($q)=>$q->where('school_id',$school))
            ->with(['student','classModel','section'])->latest('id')->paginate(25, ['*'], 'roster_page')->withQueryString();
        $exams = Examination::where('school_id',$school)->whereNotNull('roster_frozen_at')
            ->whereHas('classModel',fn($q)=>$q->where('school_id',$school))
            ->whereHas('subject',fn($q)=>$q->where('school_id',$school))
            ->with(['classModel','subject','academicTerm'])->latest('id')->paginate(20, ['*'], 'exam_page')->withQueryString();
        $terms = \App\Models\AcademicTerm::where('school_id', $school)->orderByDesc('is_current')->orderByDesc('start_date')->get();
        return view('academic.exam-desk.index', compact('students','classes','sections','subjects','memberships','exams','terms'));
    }

    public function assign(Request $request)
    {
        $school = $this->school();
        $data = $request->validate(['student_id'=>'required|integer','section_id'=>'required|integer']);
        DB::transaction(function() use($school,$data) {
            $this->lockSchool($school);
            $student = Student::where('school_id',$school)->active()->findOrFail($data['student_id']);
            $section = Section::where('school_id',$school)->findOrFail($data['section_id']);
            $class = SchoolClass::where('school_id',$school)->active()->findOrFail($section->class_id);
            $current = ClassMembership::where('school_id',$school)->where('student_id',$student->id)->current()->first();
            if ($current?->section_id == $section->id) return;
            $classCount = ClassMembership::where('school_id',$school)->where('class_id',$class->id)->where('student_id','!=',$student->id)->current()->count();
            $sectionCount = ClassMembership::where('school_id',$school)->where('section_id',$section->id)->where('student_id','!=',$student->id)->current()->count();
            if (($class->capacity > 0 && $classCount >= $class->capacity) || ($section->capacity > 0 && $sectionCount >= $section->capacity)) {
                throw ValidationException::withMessages(['section_id'=>'Class or section capacity reached.']);
            }
            if ($current) $current->update(['current_slot'=>null,'left_on'=>today()]);
            $membership = ClassMembership::create(['school_id'=>$school,'student_id'=>$student->id,'class_id'=>$class->id,'section_id'=>$section->id,'joined_on'=>today(),'current_slot'=>1]);
            $this->log('class_membership_assigned','ClassMembership',$membership->id);
        });
        return back()->with('success','Class roster updated; prior membership retained.');
    }

    public function closeMembership(int $id)
    {
        $school = $this->school();
        DB::transaction(function() use($school,$id) {
            $this->lockSchool($school);
            $membership = ClassMembership::where('school_id',$school)->findOrFail($id);
            if ($membership->current_slot) {
                $membership->update(['current_slot'=>null,'left_on'=>today()]);
                $this->log('class_membership_closed','ClassMembership',$id);
            }
        });
        return back()->with('success','Class membership closed; history retained.');
    }

    public function subject(Request $request)
    {
        $school = $this->school();
        $data = $request->validate([
            'subject_code'=>['required','string','max:20',Rule::unique('subjects')->where('school_id',$school)],
            'subject_name'=>'required|string|max:150','description'=>'nullable|string|max:2000','credits'=>'required|integer|min:1|max:100',
        ]);
        Subject::create($data+['school_id'=>$school,'status'=>'Active','created_by'=>auth()->id()]);
        return back()->with('success','Subject created.');
    }

    public function subjectStatus(Request $request, int $id)
    {
        $school = $this->school();
        $data = $request->validate(['status'=>'required|in:Active,Inactive']);
        DB::transaction(function() use($school,$id,$data) {
            $this->lockSchool($school);
            Subject::where('school_id',$school)->findOrFail($id)->update($data);
        });
        return back()->with('success','Subject status updated.');
    }

    public function schedule(Request $request)
    {
        $school = $this->school();
        $data = $request->validate(['class_id'=>'required|integer','subject_id'=>'required|integer','academic_term_id'=>'nullable|integer','title'=>'required|string|max:200','exam_date'=>'required|date_format:Y-m-d','max_marks'=>'required|numeric|decimal:0,2|min:0.01|max:9999.99']);
        $exam = DB::transaction(function() use($school,$data) {
            $this->lockSchool($school);
            $class = SchoolClass::where('school_id',$school)->active()->findOrFail($data['class_id']);
            Subject::where('school_id',$school)->active()->findOrFail($data['subject_id']);
            if (! empty($data['academic_term_id'])) {
                \App\Models\AcademicTerm::where('school_id', $school)->findOrFail($data['academic_term_id']);
            }
            $previous = Examination::where('school_id',$school)->where('class_id',$class->id)->where('subject_id',$data['subject_id'])
                ->where('title',$data['title'])->whereDate('exam_date',$data['exam_date'])->whereNotNull('roster_frozen_at')->first();
            if ($previous) {
                if ((float)$previous->max_marks !== (float)$data['max_marks']) throw ValidationException::withMessages(['title'=>'Matching exam already scheduled with different maximum marks.']);
                return $previous;
            }
            $members = ClassMembership::where('school_id',$school)->where('class_id',$class->id)->current()
                ->whereHas('section',fn($q)=>$q->where('school_id',$school)->where('class_id',$class->id))
                ->whereHas('student',fn($q)=>$q->where('school_id',$school)->active())->get();
            if ($members->isEmpty()) throw ValidationException::withMessages(['class_id'=>'Assign active students before scheduling an exam.']);
            $exam = Examination::create($data+['school_id'=>$school,'status'=>'Scheduled','created_by'=>auth()->id(),'roster_frozen_at'=>now()]);
            foreach ($members as $member) Result::create(['school_id'=>$school,'student_id'=>$member->student_id,'exam_id'=>$exam->id,'published'=>false,'outcome_status'=>'pending']);
            $this->log('exam_roster_frozen','Examination',$exam->id);
            return $exam;
        });
        return redirect()->route('academic.exam-desk.show',$exam->id)->with('success','Exam scheduled and class roster snapshotted.');
    }

    private function exam(int $school, int $id, bool $lock = false): Examination
    {
        return Examination::where('school_id',$school)->whereNotNull('roster_frozen_at')
            ->whereHas('classModel',fn($q)=>$q->where('school_id',$school))
            ->whereHas('subject',fn($q)=>$q->where('school_id',$school))
            ->when($lock,fn($q)=>$q->lockForUpdate())->findOrFail($id);
    }

    private function results(Examination $exam)
    {
        return $exam->results()->where('school_id',$exam->school_id)
            ->whereHas('student',fn($q)=>$q->where('school_id',$exam->school_id));
    }

    public function show(int $id)
    {
        $exam = $this->exam($this->school(),$id);
        $exam->load(['classModel','subject']);
        $results = $this->results($exam)->with('student')->orderBy('student_id')->paginate(30);
        return view('academic.exam-desk.show',compact('exam','results'));
    }

    public function record(Request $request,int $id,int $resultId)
    {
        $school = $this->school();
        $data = $request->validate(['outcome_status'=>'required|in:marked,absent','total_marks'=>'nullable|required_if:outcome_status,marked|prohibited_if:outcome_status,absent|numeric|decimal:0,2|min:0','grade'=>'nullable|prohibited_if:outcome_status,absent|string|max:25','comments'=>'nullable|string|max:2000']);
        DB::transaction(function() use($school,$id,$resultId,$data) {
            $exam = $this->exam($school,$id,true);
            abort_unless($exam->status === 'Scheduled',409,'Exam is no longer editable.');
            if (\Illuminate\Support\Carbon::parse($exam->exam_date)->toDateString() > today()->toDateString()) throw ValidationException::withMessages(['total_marks'=>'The examination has not taken place yet.']);
            $result = $this->results($exam)->findOrFail($resultId);
            abort_if($result->published,409,'Published results cannot be edited.');
            if (($data['total_marks'] ?? 0) > $exam->max_marks) throw ValidationException::withMessages(['total_marks'=>'Marks exceed the exam maximum.']);
            $grade = $data['grade'] ?? null;
            if ($data['outcome_status'] === 'marked' && empty($grade) && (float) $exam->max_marks > 0) {
                $pct = ((float) $data['total_marks'] / (float) $exam->max_marks) * 100;
                $schoolModel = School::find($school);
                $grade = app(\App\Services\AcademicTranscriptService::class)->resolveGrade($school, $pct, (string) ($schoolModel?->grading_mode ?? 'percentage'))['grade_letter'] ?? null;
            }
            $result->update(['outcome_status'=>$data['outcome_status'],'total_marks'=>$data['total_marks']??null,'grade'=>$grade,'comments'=>$data['comments']??null,'rank'=>null]);
            $this->log('exam_result_draft_saved','Result',$result->id);
        });
        return back()->with('success','Draft result saved; not yet visible to families.');
    }

    public function publish(int $id)
    {
        $school = $this->school();
        abort_unless(in_array(auth()->user()->role,['school_admin','admin'],true),403);
        DB::transaction(function() use($school,$id) {
            // Same lock order as school settings and scale mutations.
            $this->lockSchool($school);
            $exam = $this->exam($school,$id,true);
            if ($exam->status === 'Completed') return;
            abort_unless($exam->status === 'Scheduled',409);
            if (\Illuminate\Support\Carbon::parse($exam->exam_date)->toDateString() > today()->toDateString()) throw ValidationException::withMessages(['exam'=>'Cannot publish before the exam date.']);
            $results = $this->results($exam)->get();
            if ($results->isEmpty() || $results->count() !== $exam->results()->count() || $results->pluck('student_id')->unique()->count() !== $results->count()
                || $results->contains(fn($r)=>!in_array($r->outcome_status,['marked','absent'],true)
                    || ($r->outcome_status==='marked' && ($r->total_marks===null || $r->total_marks<0 || $r->total_marks>$exam->max_marks))
                    || ($r->outcome_status==='absent' && $r->total_marks!==null))) {
                throw ValidationException::withMessages(['exam'=>'Resolve every roster result before publication.']);
            }
            $schoolModel = School::whereKey($school)->firstOrFail();
            $subject = Subject::where('school_id', $school)->findOrFail($exam->subject_id);
            $policy = app(\App\Services\AcademicTranscriptService::class)->publicationPolicy(
                $school, (string) ($schoolModel->grading_mode ?? 'percentage'), (int) $subject->credits, (float) $exam->max_marks
            );
            foreach ($results as $result) {
                if ($result->outcome_status === 'marked' && trim((string) $result->grade) === '') {
                    $grade = app(\App\Services\AcademicTranscriptService::class)->resolveGrade(
                        $school, ((float) $result->total_marks / (float) $exam->max_marks) * 100, $policy['grading_mode']
                    )['grade_letter'];
                    $result->update(['grade' => $grade]);
                }
            }
            $this->results($exam)->update(['published'=>true]);
            $exam->update(['status'=>'Completed', 'publication_policy'=>$policy]);
            $this->log('exam_results_published','Examination',$exam->id);
            $studentUserIds = Student::where('school_id', $school)->whereIn('id', $results->pluck('student_id'))->whereNotNull('user_id')->pluck('user_id')->all();
            \App\Services\InAppNotifier::send($school, $studentUserIds, 'Exam results published', "Results for {$exam->title} are now available.", route('credentials.transcript'), 'fa-graduation-cap', 'success');
        });
        return back()->with('success','Results published to authorized students and linked parents.');
    }
}
