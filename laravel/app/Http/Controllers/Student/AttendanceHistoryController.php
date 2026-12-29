<?php
namespace App\Http\Controllers\Student;
use App\Http\Controllers\Controller;
use App\Models\{Attendance,Student};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
final class AttendanceHistoryController extends Controller
{
    public function __invoke(Request $r)
    {
        abort_unless($r->user()->role==='student'&&$r->user()->school_id,403);
        $sid=$r->user()->school_id;
        $linked=Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->limit(2)->get();
        abort_if($linked->count()>1,409);$student=$linked->first();
        $data=$r->validate(['month'=>'nullable|date_format:Y-m']);$month=$data['month']??today()->format('Y-m');$first=Carbon::createFromFormat('!Y-m',$month)->startOfMonth();$end=$first->copy()->addMonth();
        $records=$student?Attendance::where('school_id',$sid)->where('student_id',$student->id)->whereDate('attendance_date','>=',$first)->whereDate('attendance_date','<',$end)->orderBy('attendance_date')->get()->keyBy(fn($a)=>$a->attendance_date->format('Y-m-d')):collect();
        $days=[];for($date=$first->copy();$date<$end;$date->addDay()){$rec=$records->get($date->toDateString());$days[]=['date'=>$date->format('D, d M'),'state'=>$rec?->status];}
        $recorded=$records->count();$attended=$records->whereIn('status',['present','late'])->count();$percentage=$recorded?round(100*$attended/$recorded,1):null;
        return view('student.attendance-history',compact('month','days','recorded','percentage','records','student'));
    }
}
