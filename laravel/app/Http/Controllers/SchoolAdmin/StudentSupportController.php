<?php
namespace App\Http\Controllers\SchoolAdmin;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,School,Student,StudentSupportRequest,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StudentSupportController extends Controller
{
    private function staff(Request $r):bool{return in_array($r->user()->role,['school_admin','admin','principal'],true);}
    private function school(Request $r):int{
        abort_unless($r->user()->school_id&&($this->staff($r)||in_array($r->user()->role,['student','parent'],true)),403);return (int)$r->user()->school_id;
    }
    private function children(Request $r,int $sid){
        $q=Student::where('school_id',$sid)->active();
        if($r->user()->role==='student')$q->where('user_id',$r->user()->id);
        elseif($r->user()->role==='parent')$q->whereHas('parentStudent',fn($q)=>$q->where('school_id',$sid)->where('parent_id',$r->user()->id));
        else abort(403);
        return $q;
    }
    private function owners(int $sid){return User::where('school_id',$sid)->where('is_active',true)->whereIn('role',['school_admin','admin','principal']);}
    private function requesterScope(Request $r,int $sid){
        $q=StudentSupportRequest::where('school_id',$sid)->whereHas('student',fn($q)=>$q->where('school_id',$sid));
        if(!$this->staff($r))$q->where('submitted_by',$r->user()->id)->whereIn('student_id',$this->children($r,$sid)->select('id'));
        return $q;
    }
    private function lockSchool(Request $r,int $sid):void{
        $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('role',$r->user()->role)->where('is_active',true)->exists(),403);
    }
    private function audit(Request $r,string $action,int $id):void{ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'student_support.'.$action,'entity_type'=>'student_support_request','entity_id'=>$id,'description'=>'Private student support workflow updated.']);}
    public function index(Request $r){
        $sid=$this->school($r);$manage=$this->staff($r);$children=$manage?collect():$this->children($r,$sid)->orderBy('full_name')->get(['id','full_name']);
        abort_if($r->user()->role==='student'&&$children->count()>1,409);
        $tickets=$this->requesterScope($r,$sid)->with(['student'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','full_name'),'owner'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','full_name')])->latest('id')->paginate(20);
        $owners=$manage?$this->owners($sid)->orderBy('full_name')->get(['id','full_name']):collect();
        return view('school-admin.student-support',compact('manage','children','tickets','owners'));
    }
    public function submit(Request $r){
        $sid=$this->school($r);abort_unless(!$this->staff($r),403);
        $d=$r->validate(['student_id'=>'required|integer','category'=>'required|in:academic_support,administrative,concern,feedback,class_transfer','subject'=>'required|string|max:150','description'=>'required|string|min:10|max:3000']);
        DB::transaction(function()use($r,$sid,$d){
            $this->lockSchool($r,$sid);
            abort_if($r->user()->role==='student'&&$this->children($r,$sid)->limit(2)->count()>1,409);
            $this->children($r,$sid)->whereKey($d['student_id'])->firstOrFail();
            $ticket=StudentSupportRequest::create($d+['school_id'=>$sid,'submitted_by'=>$r->user()->id,'status'=>'open']);$this->audit($r,'submitted',$ticket->id);
        });return back()->with('success','Private support request submitted to authorized campus staff.');
    }
    public function update(Request $r,int $id){
        $sid=$this->school($r);abort_unless($this->staff($r),403);
        $d=$r->validate(['assigned_to'=>'nullable|integer','status'=>'required|in:open,review,resolved,rejected','staff_response'=>'nullable|string|max:2000|required_if:status,resolved,rejected']);
        DB::transaction(function()use($r,$sid,$id,$d){
            $this->lockSchool($r,$sid);$ticket=$this->requesterScope($r,$sid)->whereKey($id)->lockForUpdate()->firstOrFail();
            if(!in_array($ticket->status,['open','review'],true))throw ValidationException::withMessages(['status'=>'Closed requests are retained as history.']);
            if(!empty($d['assigned_to'])&&!$this->owners($sid)->whereKey($d['assigned_to'])->exists())throw ValidationException::withMessages(['assigned_to'=>'Choose an active authorized campus staff member.']);
            $ticket->update(['assigned_to'=>$d['assigned_to']??null,'status'=>$d['status'],'staff_response'=>$d['staff_response']??null,'resolved_at'=>in_array($d['status'],['resolved','rejected'],true)?now():null]);
            $this->audit($r,'updated',$id);
        });return back()->with('success','Support request updated. No class enrollment or external message was changed.');
    }
    public function cancel(Request $r,int $id){
        $sid=$this->school($r);abort_unless(!$this->staff($r),403);
        DB::transaction(function()use($r,$sid,$id){$this->lockSchool($r,$sid);$ticket=$this->requesterScope($r,$sid)->whereKey($id)->lockForUpdate()->firstOrFail();
            if($ticket->status==='withdrawn')return;if($ticket->status!=='open')throw ValidationException::withMessages(['status'=>'Only an open request can be withdrawn.']);
            $ticket->update(['status'=>'withdrawn','resolved_at'=>now()]);$this->audit($r,'withdrawn',$id);
        });return back()->with('success','Request withdrawn.');
    }
}
