<?php
namespace App\Http\Controllers\SchoolAdmin;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,AdmissionApplication,Attendance,CampusTarget,School,User};
use App\Services\DashboardInsights;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class CampusTargetsController extends Controller
{
    private const METRICS=[
        'enrollments'=>['label'=>'Admissions enrolled','unit'=>'students'],
        'attendance_rate'=>['label'=>'Recorded attendance rate','unit'=>'%'],
        'fees_collected'=>['label'=>'Offline fees collected','unit'=>'PKR'],
    ];
    private function school(Request $r):int{abort_unless($r->user()->school_id&&in_array($r->user()->role,['school_admin','admin','principal','accountant'],true),403);return (int)$r->user()->school_id;}
    private function allowed(Request $r):array{
        return match($r->user()->role){'principal'=>['enrollments','attendance_rate'],'accountant'=>['fees_collected'],default=>array_keys(self::METRICS)};
    }
    private function month(string $month):Carbon{return Carbon::createFromFormat('!Y-m',$month)->startOfMonth();}
    public function index(Request $r){
        $sid=$this->school($r);$d=$r->validate(['month'=>'nullable|date_format:Y-m']);$month=$d['month']??today()->format('Y-m');$first=$this->month($month);$end=$first->copy()->addMonth();
        $manage=in_array($r->user()->role,['school_admin','admin'],true);
        $stored=CampusTarget::where('school_id',$sid)->whereDate('month_start',$first)->whereIn('metric',$this->allowed($r))->get()->keyBy('metric');
        $rows=[];
        foreach($this->allowed($r) as $metric){
            $actual=null;
            if($metric==='enrollments')$actual=AdmissionApplication::where('school_id',$sid)->where('status','enrolled')->whereDate('enrolled_on','>=',$first)->whereDate('enrolled_on','<',$end)->count();
            elseif($metric==='fees_collected')$actual=(float)app(DashboardInsights::class)->paymentQuery($sid)->whereDate('payment_date','>=',$first)->whereDate('payment_date','<',$end)->sum('amount');
            else{
                $summary=Attendance::where('school_id',$sid)->whereHas('student',fn($q)=>$q->where('school_id',$sid))->whereDate('attendance_date','>=',$first)->whereDate('attendance_date','<',$end)
                    ->selectRaw("COUNT(*) as recorded,SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as attended")->first();
                $actual=$summary->recorded?round(100*$summary->attended/$summary->recorded,2):null;
            }
            $target=$stored->get($metric)?->target;
            $meta=self::METRICS[$metric];
            if($metric==='fees_collected')$meta['unit']=\App\Services\InstitutionProfile::currency(School::find($sid));
            $rows[$metric]=$meta+['target'=>$target,'actual'=>$actual,'progress'=>$target&&$actual!==null?round(100*$actual/(float)$target,1):null];
        }
        return view('school-admin.campus-targets',compact('rows','month','manage'));
    }
    public function store(Request $r){
        $sid=$this->school($r);abort_unless(in_array($r->user()->role,['school_admin','admin'],true),403);
        $d=$r->validate(['month'=>'required|date_format:Y-m','metric'=>'required|in:enrollments,attendance_rate,fees_collected','target'=>'required|numeric|decimal:0,2|min:0.01|max:99999999999.99']);
        $first=$this->month($d['month']);if($first<today()->startOfMonth()||$first>today()->startOfMonth()->addMonths(12))throw ValidationException::withMessages(['month'=>'Set targets for the current month or up to 12 future months.']);
        if($d['metric']==='attendance_rate'&&(float)$d['target']>100)throw ValidationException::withMessages(['target'=>'Attendance target cannot exceed 100%.']);
        if($d['metric']==='enrollments'&&(float)$d['target']!==floor((float)$d['target']))throw ValidationException::withMessages(['target'=>'Enrollment target must be a whole number.']);
        DB::transaction(function()use($r,$sid,$d,$first){
            $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
            $item=CampusTarget::where('school_id',$sid)->whereDate('month_start',$first)->where('metric',$d['metric'])->first();
            if($item)$item->update(['target'=>$d['target'],'updated_by'=>$r->user()->id]);else$item=CampusTarget::create(['school_id'=>$sid,'month_start'=>$first->toDateString(),'metric'=>$d['metric'],'target'=>$d['target'],'updated_by'=>$r->user()->id]);
            ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'campus_target.updated','entity_type'=>'campus_target','entity_id'=>$item->id,'description'=>'Campus target configured.']);
        });return redirect()->route('campus-targets.index',['month'=>$d['month']])->with('success','Campus target saved.');
    }
}
