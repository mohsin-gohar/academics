<?php
namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,RecognitionAward,RecognitionBadge,School,Student,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecognitionController extends Controller
{
    private function staff(Request $r):bool{return in_array($r->user()->role,['school_admin','admin','principal'],true);}
    private function school(Request $r):int{abort_unless($r->user()->school_id&&($this->staff($r)||$r->user()->role==='student'),403);return (int)$r->user()->school_id;}
    private function enabled(int $sid):bool{return (bool)DB::table('recognition_settings')->where('school_id',$sid)->value('enabled');}
    private function lockSchool(Request $r,int $sid):void{
        abort_unless($this->staff($r),403);$school=School::whereKey($sid)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
    }
    private function audit(Request $r,string $event,string $type,int $id):void{
        ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'recognition.'.$event,'entity_type'=>$type,'entity_id'=>$id,'description'=>'Campus recognition workflow recorded.']);
    }
    public function index(Request $r)
    {
        $sid=$this->school($r);$manage=$this->staff($r);$month=today()->startOfMonth()->toDateString();
        $enabled=$this->enabled($sid);
        $badges=$enabled?RecognitionBadge::where('school_id',$sid)->where('is_active',true)->orderBy('name')->get():collect();
        $base=RecognitionAward::where('school_id',$sid)->whereHas('student',fn($q)=>$q->where('school_id',$sid));
        $league=(bool)DB::table('recognition_settings')->where('school_id',$sid)->value('private_league_enabled');
        $students=collect();$leaderboard=collect();$ownPoints=0;$ownRank=null;$student=null;
        if(!$enabled){
            $awards=collect();
            return view('academic.recognition',compact('manage','enabled','badges','awards','students','leaderboard','ownPoints','ownRank','league','student'));
        }
        if($manage){
            $students=Student::where('school_id',$sid)->active()->orderBy('full_name')->get(['id','full_name','student_number']);
            $awards=(clone $base)->with(['student'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','full_name')])->latest('id')->paginate(20);
            $leaderboard=(clone $base)->whereNull('revoked_at')->whereDate('period_start',$month)->whereHas('student',fn($q)=>$q->where('school_id',$sid)->active())
                ->selectRaw('student_id,SUM(points) as total')->groupBy('student_id')->orderByDesc('total')->orderBy('student_id')->limit(20)->with(['student'=>fn($q)=>$q->where('school_id',$sid)->select('id','school_id','full_name')])->get();
        }else{
            $matches=Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->limit(2)->get();
            abort_if($matches->count()>1,409);$student=$matches->first();
            $mine=(clone $base)->whereIn('student_id',$student?[$student->id]:[])->whereNull('revoked_at');
            $awards=(clone $mine)->latest('id')->paginate(20);$ownPoints=(int)(clone $mine)->whereDate('period_start',$month)->sum('points');
            if($league&&$student&&$ownPoints>0){
                $totals=(clone $base)->whereNull('revoked_at')->whereDate('period_start',$month)->whereHas('student',fn($q)=>$q->where('school_id',$sid)->active())->selectRaw('student_id,SUM(points) as total')->groupBy('student_id');
                $ownRank=1+DB::query()->fromSub($totals->toBase(),'rank_totals')->where('total','>',$ownPoints)->count();
            }
        }
        return view('academic.recognition',compact('manage','enabled','badges','awards','students','leaderboard','ownPoints','ownRank','league','student'));
    }
    public function create(Request $r){
        $sid=$this->school($r);$data=$r->validate(['name'=>'required|string|max:100','kind'=>'required|in:badge,quest,monthly_award','criteria'=>'required|string|max:1500','points'=>'required|integer|min:1|max:1000']);
        DB::transaction(function()use($r,$sid,$data){$this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            if(RecognitionBadge::where('school_id',$sid)->where('name',$data['name'])->exists())throw ValidationException::withMessages(['name'=>'A badge with this name exists.']);
            $badge=RecognitionBadge::create($data+['school_id'=>$sid,'created_by'=>$r->user()->id,'is_active'=>true]);$this->audit($r,'badge_created','recognition_badge',$badge->id);
        });return back()->with('success','Recognition criteria added.');
    }
    public function award(Request $r){
        $sid=$this->school($r);$data=$r->validate(['badge_id'=>'required|integer','student_id'=>'required|integer']);
        DB::transaction(function()use($r,$sid,$data){$this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            $badge=RecognitionBadge::where('school_id',$sid)->where('is_active',true)->whereKey($data['badge_id'])->firstOrFail();
            $student=Student::where('school_id',$sid)->active()->whereKey($data['student_id'])->firstOrFail();$month=today()->startOfMonth()->toDateString();
            $existing=RecognitionAward::where('school_id',$sid)->where('badge_id',$badge->id)->where('student_id',$student->id)->whereDate('period_start',$month)->first();
            if($existing){if($existing->revoked_at)throw ValidationException::withMessages(['badge_id'=>'This award was revoked and cannot be counted twice this month.']);return;}
            if($badge->kind==='monthly_award'&&RecognitionAward::where('school_id',$sid)->where('badge_id',$badge->id)->whereDate('period_start',$month)->whereNull('revoked_at')->exists())throw ValidationException::withMessages(['badge_id'=>'This monthly award already has a recipient.']);
            $award=RecognitionAward::create(['school_id'=>$sid,'badge_id'=>$badge->id,'student_id'=>$student->id,'awarded_by'=>$r->user()->id,'period_start'=>$month,'points'=>$badge->points,'badge_name'=>$badge->name,'kind'=>$badge->kind]);
            $this->audit($r,'awarded','recognition_award',$award->id);
        });return back()->with('success','Recognition recorded once for this month.');
    }
    public function revoke(Request $r,int $id){
        $sid=$this->school($r);DB::transaction(function()use($r,$sid,$id){$this->lockSchool($r,$sid);abort_unless($this->enabled($sid),403);
            $award=RecognitionAward::where('school_id',$sid)->whereKey($id)->lockForUpdate()->firstOrFail();if(!$award->revoked_at){$award->update(['revoked_at'=>now()]);$this->audit($r,'revoked','recognition_award',$award->id);}
        });return back()->with('success','Recognition revoked; history preserved.');
    }
    public function settings(Request $r){
        $sid=$this->school($r);abort_unless(in_array($r->user()->role,['school_admin','admin'],true),403);
        $r->validate(['enabled'=>'required|boolean','private_league_enabled'=>'required|boolean']);
        DB::transaction(function()use($r,$sid){$this->lockSchool($r,$sid);DB::table('recognition_settings')->updateOrInsert(['school_id'=>$sid],['enabled'=>$r->boolean('enabled'),'private_league_enabled'=>$r->boolean('enabled')&&$r->boolean('private_league_enabled'),'updated_at'=>now()]);$this->audit($r,'settings_updated','school',$sid);});return back()->with('success','Private ranking setting saved. No student names or scores are published.');
    }
}
