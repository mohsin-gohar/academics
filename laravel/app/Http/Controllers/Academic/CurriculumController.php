<?php
namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,Course,CourseTopic,CourseTopicDelivery,CourseLearningResource,Enrollment,School,Student,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CurriculumController extends Controller
{
    private function school(Request $r): int
    {
        abort_unless($r->user()->school_id&&in_array($r->user()->role,['school_admin','admin','principal','teacher','student','parent'],true),403);
        return (int)$r->user()->school_id;
    }
    private function staff(Request $r): bool {return in_array($r->user()->role,['school_admin','admin','principal','teacher'],true);}
    private function scope(Request $r,int $sid,?Student $student=null)
    {
        $q=Course::where('school_id',$sid)->where('status','Active');
        if($r->user()->role==='teacher')$q->where('instructor_id',$r->user()->id);
        elseif(!$this->staff($r)){
            $ids=$student?Enrollment::where('school_id',$sid)->where('student_id',$student->id)->active()->pluck('course_id'):[];
            $q->whereIn('id',$ids);
        }
        return $q;
    }
    private function actorLock(Request $r,int $sid): void
    {
        abort_unless($this->staff($r),403);
        $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
    }
    private function audit(Request $r,CourseTopic $topic,string $event): void
    {
        ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'curriculum.'.$event,'entity_type'=>'course_topic','entity_id'=>$topic->id,'description'=>'Course curriculum workflow recorded.']);
    }
    public function index(Request $r)
    {
        $sid=$this->school($r);$manage=$this->staff($r);$children=collect();$selectedChild=null;
        $data=$r->validate(['course'=>'nullable|integer','student'=>'nullable|integer']);
        if($r->user()->role==='parent'){
            $children=Student::where('school_id',$sid)->active()->whereHas('parentStudent',fn($q)=>$q->where('school_id',$sid)->where('parent_id',$r->user()->id))->orderBy('full_name')->get(['id','full_name','school_id']);
            $selectedChild=isset($data['student'])?$children->firstWhere('id',(int)$data['student']):$children->first();
            abort_if(isset($data['student'])&&!$selectedChild,404);
        }elseif($r->user()->role==='student'){
            $linked=Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->limit(2)->get();abort_if($linked->count()>1,409);$selectedChild=$linked->first();
        }
        $courses=$this->scope($r,$sid,$selectedChild)->orderBy('course_name')->get(['id','school_id','course_name','course_code','instructor_id']);
        $course=isset($data['course'])?$courses->firstWhere('id',(int)$data['course']):$courses->first();
        abort_if(isset($data['course'])&&!$course,404);
        $topics=$course?CourseTopic::where('school_id',$sid)->where('course_id',$course->id)->where('status','!=','archived')
            ->with(['delivery'=>fn($q)=>$q->where('school_id',$sid)])->orderBy('position')->get():collect();
        $completed=$topics->filter(fn($t)=>$t->status==='delivered'&&$t->delivery)->count();
        $percent=$topics->isNotEmpty()?round(100*$completed/$topics->count(),1):null;
        $resources=$course?CourseLearningResource::where('school_id',$sid)->where('course_id',$course->id)->where('is_active',true)->latest('id')->get():collect();
        return view('academic.curriculum',compact('manage','children','selectedChild','courses','course','topics','completed','percent','resources'));
    }
    public function add(Request $r,int $courseId)
    {
        $sid=$this->school($r);$data=$r->validate(['title'=>'required|string|max:150','objectives'=>'nullable|string|max:2000']);
        DB::transaction(function()use($r,$sid,$courseId,$data){
            $this->actorLock($r,$sid);$course=$this->scope($r,$sid)->whereKey($courseId)->lockForUpdate()->firstOrFail();
            $position=(int)CourseTopic::where('school_id',$sid)->where('course_id',$course->id)->max('position')+1;
            $topic=CourseTopic::create($data+['school_id'=>$sid,'course_id'=>$course->id,'position'=>$position,'created_by'=>$r->user()->id,'status'=>'planned']);
            $this->audit($r,$topic,'topic_added');
        });
        return redirect()->route('curriculum.index',['course'=>$courseId])->with('success','Curriculum topic added.');
    }
    public function deliver(Request $r,int $courseId,int $id)
    {
        $sid=$this->school($r);$data=$r->validate(['delivered_on'=>'required|date_format:Y-m-d|before_or_equal:today','staff_summary'=>'nullable|string|max:1500']);
        DB::transaction(function()use($r,$sid,$courseId,$id,$data){
            $this->actorLock($r,$sid);$course=$this->scope($r,$sid)->whereKey($courseId)->lockForUpdate()->firstOrFail();
            $topic=CourseTopic::where('school_id',$sid)->where('course_id',$course->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if($topic->status==='archived')throw ValidationException::withMessages(['topic'=>'Archived topics cannot be delivered.']);
            if(($course->start_date&&$data['delivered_on']<$course->start_date->toDateString())||($course->end_date&&$data['delivered_on']>$course->end_date->toDateString()))throw ValidationException::withMessages(['delivered_on'=>'Delivery date must be inside the course dates.']);
            $existing=CourseTopicDelivery::where('school_id',$sid)->where('course_topic_id',$topic->id)->first();
            if($existing){
                if($existing->delivered_on->toDateString()!==$data['delivered_on']||($existing->staff_summary??'')!==($data['staff_summary']??''))throw ValidationException::withMessages(['topic'=>'This topic already has a delivery record. Review it rather than double-counting.']);
                return;
            }
            abort_unless($topic->status==='planned',409);
            CourseTopicDelivery::create($data+['school_id'=>$sid,'course_topic_id'=>$topic->id,'recorded_by'=>$r->user()->id]);
            $topic->update(['status'=>'delivered']);$this->audit($r,$topic,'delivered');
        });
        return redirect()->route('curriculum.index',['course'=>$courseId])->with('success','Topic delivery recorded exactly once.');
    }
    public function archive(Request $r,int $courseId,int $id)
    {
        $sid=$this->school($r);
        DB::transaction(function()use($r,$sid,$courseId,$id){
            $this->actorLock($r,$sid);$course=$this->scope($r,$sid)->whereKey($courseId)->lockForUpdate()->firstOrFail();
            $topic=CourseTopic::where('school_id',$sid)->where('course_id',$course->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if($topic->status==='archived')return;
            if($topic->status!=='planned'||CourseTopicDelivery::where('school_id',$sid)->where('course_topic_id',$topic->id)->exists())throw ValidationException::withMessages(['topic'=>'Delivered topics cannot be archived from the progress calculation.']);
            $topic->update(['status'=>'archived']);$this->audit($r,$topic,'archived');
        });
        return redirect()->route('curriculum.index',['course'=>$courseId])->with('success','Unused planned topic archived. History retained.');
    }
    public function resource(Request $r,int $courseId)
    {
        $sid=$this->school($r);$data=$r->validate(['title'=>'required|string|max:150','kind'=>'required|in:exam_prep,project_guide,reference','content'=>'required|string|max:8000','file'=>'prohibited']);
        DB::transaction(function()use($r,$sid,$courseId,$data){
            $this->actorLock($r,$sid);$course=$this->scope($r,$sid)->whereKey($courseId)->lockForUpdate()->firstOrFail();
            $resource=CourseLearningResource::create($data+['school_id'=>$sid,'course_id'=>$course->id,'created_by'=>$r->user()->id,'is_active'=>true]);
            ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'curriculum.resource_published','entity_type'=>'course_learning_resource','entity_id'=>$resource->id,'description'=>'Course learning resource published.']);
        });
        return redirect()->route('curriculum.index',['course'=>$courseId])->with('success','Course resource published to enrolled learners.');
    }
    public function archiveResource(Request $r,int $courseId,int $id)
    {
        $sid=$this->school($r);DB::transaction(function()use($r,$sid,$courseId,$id){
            $this->actorLock($r,$sid);$course=$this->scope($r,$sid)->whereKey($courseId)->lockForUpdate()->firstOrFail();
            $item=CourseLearningResource::where('school_id',$sid)->where('course_id',$course->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if($item->is_active){$item->update(['is_active'=>false]);ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'curriculum.resource_archived','entity_type'=>'course_learning_resource','entity_id'=>$id,'description'=>'Course learning resource archived.']);}
        });return redirect()->route('curriculum.index',['course'=>$courseId])->with('success','Resource archived.');
    }
}
