<?php
namespace App\Http\Controllers\Academic;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,CareerApplication,CareerOpportunity,CareerProfile,School,Student,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CareerPortalController extends Controller
{
    private const PROFILE_FIELDS=['headline','skills','education','projects','experience'];
    private function staff(Request $r):bool{return in_array($r->user()->role,['school_admin','admin','principal'],true);}
    private function school(Request $r):int{abort_unless($r->user()->school_id&&($this->staff($r)||$r->user()->role==='student'),403);return (int)$r->user()->school_id;}
    private function enabled(int $sid):bool{return (bool)DB::table('campus_career_settings')->where('school_id',$sid)->value('enabled');}
    private function adult(Request $r,int $sid):?Student{
        abort_unless($r->user()->role==='student',403);
        $matches=Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->limit(2)->get();
        abort_if($matches->count()>1,409);
        $st=$matches->first();return $st&&$st->date_of_birth&&$st->date_of_birth->lte(today()->subYears(18))?$st:null;
    }
    private function requireAdult(Request $r,int $sid):Student{abort_unless($this->enabled($sid),403);$st=$this->adult($r,$sid);abort_unless($st,403,'Career features are available only to eligible adult learners.');return $st;}
    private function lockSchool(Request $r,int $sid):void{
        $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
    }
    private function audit(Request $r,string $event,string $type,int $id):void{
        ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'career.'.$event,'entity_type'=>$type,'entity_id'=>$id,'description'=>'Internal career workflow updated.']);
    }
    public function index(Request $r){
        $sid=$this->school($r);$manage=$this->staff($r);$enabled=$this->enabled($sid);$student=null;$profile=null;$opportunities=collect();$applications=collect();
        if($enabled){
            if($manage){
                $opportunities=CareerOpportunity::where('school_id',$sid)->withCount(['applications'=>fn($q)=>$q->where('school_id',$sid)])->latest('id')->paginate(20,['*'],'job_page');
                $applications=CareerApplication::where('school_id',$sid)->whereHas('student',fn($q)=>$q->where('school_id',$sid)->whereDate('date_of_birth','<=',today()->subYears(18)))->whereHas('opportunity',fn($q)=>$q->where('school_id',$sid))
                    ->with(['student'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','full_name'),'opportunity'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','title')])->latest('id')->paginate(15,['*'],'app_page');
            }else{
                $student=$this->adult($r,$sid);
                if($student){
                    $profile=CareerProfile::where('school_id',$sid)->where('student_id',$student->id)->first();
                    $opportunities=CareerOpportunity::where('school_id',$sid)->where('status','open')->whereDate('deadline','>=',today())->latest('id')->paginate(20,['*'],'job_page');
                    $applications=CareerApplication::where('school_id',$sid)->where('student_id',$student->id)->whereHas('opportunity',fn($q)=>$q->where('school_id',$sid))->with(['opportunity'=>fn($q)=>$q->where('school_id',$sid)])->latest('id')->paginate(15,['*'],'app_page');
                }
            }
        }
        return view('academic.career-portal',compact('manage','enabled','student','profile','opportunities','applications'));
    }
    public function settings(Request $r){
        $sid=$this->school($r);abort_unless(in_array($r->user()->role,['school_admin','admin'],true),403);
        $r->validate(['enabled'=>'required|boolean']);
        DB::transaction(function()use($r,$sid){$this->lockSchool($r,$sid);DB::table('campus_career_settings')->updateOrInsert(['school_id'=>$sid],['enabled'=>$r->boolean('enabled'),'updated_at'=>now()]);$this->audit($r,'settings_updated','school',$sid);});
        return back()->with('success','Optional adult-learner career portal setting updated.');
    }
    public function profile(Request $r){
        $sid=$this->school($r);$student=$this->requireAdult($r,$sid);
        $data=$r->validate(['headline'=>'required|string|max:150','skills'=>'required|string|max:2000','education'=>'required|string|max:2000','projects'=>'nullable|string|max:3000','experience'=>'nullable|string|max:3000']);
        DB::transaction(function()use($r,$sid,$student,$data){$this->lockSchool($r,$sid);$student=$this->requireAdult($r,$sid);
            $p=CareerProfile::updateOrCreate(['school_id'=>$sid,'student_id'=>$student->id],$data);$this->audit($r,'profile_saved','career_profile',$p->id);
        });return back()->with('success','Private CV saved. Nothing was submitted to an employer.');
    }
    public function create(Request $r){
        $sid=$this->school($r);abort_unless($this->staff($r)&&$this->enabled($sid),403);
        $data=$r->validate(['title'=>'required|string|max:150','organization'=>'required|string|max:150','location'=>'nullable|string|max:150','description'=>'required|string|max:3000','deadline'=>'required|date_format:Y-m-d|after_or_equal:today']);
        DB::transaction(function()use($r,$sid,$data){$this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            $job=CareerOpportunity::create($data+['school_id'=>$sid,'created_by'=>$r->user()->id,'status'=>'open']);$this->audit($r,'opportunity_created','career_opportunity',$job->id);
        });return back()->with('success','Internal opportunity posted.');
    }
    public function close(Request $r,int $id){
        $sid=$this->school($r);abort_unless($this->staff($r)&&$this->enabled($sid),403);
        DB::transaction(function()use($r,$sid,$id){$this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            $job=CareerOpportunity::where('school_id',$sid)->whereKey($id)->lockForUpdate()->firstOrFail();if($job->status==='open'){$job->update(['status'=>'closed']);$this->audit($r,'opportunity_closed','career_opportunity',$id);}
        });return back()->with('success','Opportunity closed. Past applications retained.');
    }
    public function apply(Request $r,int $id){
        $sid=$this->school($r);$student=$this->requireAdult($r,$sid);$data=$r->validate(['share_internal'=>'accepted','cover_note'=>'nullable|string|max:2000']);
        DB::transaction(function()use($r,$sid,$student,$id,$data){$this->lockSchool($r,$sid);$student=$this->requireAdult($r,$sid);
            $job=CareerOpportunity::where('school_id',$sid)->whereKey($id)->lockForUpdate()->firstOrFail();abort_unless($job->status==='open'&&$job->deadline->gte(today()),422);
            if(CareerApplication::where('school_id',$sid)->where('opportunity_id',$id)->where('student_id',$student->id)->exists())return;
            $profile=CareerProfile::where('school_id',$sid)->where('student_id',$student->id)->first();
            if(!$profile)throw ValidationException::withMessages(['profile'=>'Create your CV before applying.']);
            $application=CareerApplication::create(['school_id'=>$sid,'opportunity_id'=>$id,'student_id'=>$student->id,'profile_snapshot'=>$profile->only(self::PROFILE_FIELDS),'cover_note'=>$data['cover_note']??null,'status'=>'submitted']);
            $this->audit($r,'application_submitted','career_application',$application->id);
        });return back()->with('success','Application recorded for authorized campus staff only. No external message was sent.');
    }
    public function withdraw(Request $r,int $id){
        $sid=$this->school($r);$student=$this->requireAdult($r,$sid);
        DB::transaction(function()use($r,$sid,$id,$student){$this->lockSchool($r,$sid);$student=$this->requireAdult($r,$sid);
            $app=CareerApplication::where('school_id',$sid)->where('student_id',$student->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if($app->status==='withdrawn')return;
            if(!in_array($app->status,['submitted','review','shortlisted'],true))throw ValidationException::withMessages(['status'=>'This application cannot be withdrawn in its current state.']);
            $app->update(['status'=>'withdrawn']);$this->audit($r,'withdrawn','career_application',$id);
        });return back()->with('success','Application withdrawn.');
    }
    public function decide(Request $r,int $id){
        $sid=$this->school($r);abort_unless($this->staff($r)&&$this->enabled($sid),403);$data=$r->validate(['status'=>'required|in:review,shortlisted,rejected,placed']);
        DB::transaction(function()use($r,$sid,$id,$data){
            $this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            $app=CareerApplication::where('school_id',$sid)->whereHas('student',fn($q)=>$q->where('school_id',$sid)->whereDate('date_of_birth','<=',today()->subYears(18)))->whereHas('opportunity',fn($q)=>$q->where('school_id',$sid))->whereKey($id)->lockForUpdate()->firstOrFail();
            if($app->status===$data['status'])return;
            $allowed=['submitted'=>['review','rejected'],'review'=>['shortlisted','rejected'],'shortlisted'=>['placed','rejected']];
            if(!in_array($data['status'],$allowed[$app->status]??[],true))throw ValidationException::withMessages(['status'=>'This application cannot move to that status.']);
            $app->update(['status'=>$data['status']]);$this->audit($r,'status_updated','career_application',$id);
        });return back()->with('success','Internal placement status updated.');
    }
    public function cv(Request $r){
        $sid=$this->school($r);$student=$this->requireAdult($r,$sid);
        $profile=CareerProfile::where('school_id',$sid)->where('student_id',$student->id)->first();
        if (!$profile) {
            return redirect()->route('career.index')->with('error', 'Save your CV profile first before opening the printable preview.');
        }
        return view('academic.career-cv',compact('student','profile'));
    }
}
