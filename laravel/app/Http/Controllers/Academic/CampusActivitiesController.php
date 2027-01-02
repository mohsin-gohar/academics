<?php
namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog,CampusActivityBooking,CampusActivitySession,School,Student,User};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CampusActivitiesController extends Controller
{
    private function staff(Request $r):bool{return in_array($r->user()->role,['school_admin','admin','principal'],true);}
    private function school(Request $r):int
    {
        abort_unless($r->user()->school_id&&($this->staff($r)||$r->user()->role==='student'),403);return (int)$r->user()->school_id;
    }
    private function student(Request $r,int $sid):?Student
    {
        abort_unless($r->user()->role==='student',403);
        $matches=Student::where('school_id',$sid)->where('user_id',$r->user()->id)->active()->limit(2)->get();
        abort_if($matches->count()>1,409);return $matches->first();
    }
    private function lockSchool(Request $r,int $sid):void
    {
        $school=School::whereKey($sid)->lockForUpdate()->firstOrFail();
        abort_unless($school->isAccessible()&&User::whereKey($r->user()->id)->where('school_id',$sid)->where('is_active',true)->where('role',$r->user()->role)->exists(),403);
    }
    private function record(int $sid,int $id):CampusActivitySession {return CampusActivitySession::where('school_id',$sid)->whereKey($id)->lockForUpdate()->firstOrFail();}
    private function audit(Request $r,CampusActivitySession $item,string $event):void
    {
        ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'campus_activity.'.$event,'entity_type'=>'campus_activity_session','entity_id'=>$item->id,'description'=>'Campus activity workflow updated.']);
    }
    private function time(string $value,string $zone,string $field):CarbonImmutable
    {
        try{$time=CarbonImmutable::createFromFormat('Y-m-d\TH:i',$value,$zone);}
        catch(\Throwable){throw ValidationException::withMessages([$field=>'Enter a valid local session time.']);}
        if(!$time||$time->format('Y-m-d\TH:i')!==$value)throw ValidationException::withMessages([$field=>'Choose an unambiguous valid local date and time.']);
        return $time->utc();
    }
    public function index(Request $r)
    {
        $sid=$this->school($r);$manage=$this->staff($r);$student=$manage?null:$this->student($r,$sid);
        $query=CampusActivitySession::where('school_id',$sid)->withCount(['bookings as reserved_count'=>fn($q)=>$q->where('school_id',$sid)->where('status','reserved')->whereHas('student',fn($q)=>$q->where('school_id',$sid))]);
        if(!$manage)$query->where('status','scheduled')->where('starts_at','>',now());
        $sessions=$query->orderBy('starts_at')->paginate(20);
        $booked=$student?CampusActivityBooking::where('school_id',$sid)->where('student_id',$student->id)->where('status','reserved')->whereIn('session_id',$sessions->pluck('id'))->pluck('session_id')->all():[];
        return view('academic.campus-activities',compact('manage','student','sessions','booked'));
    }
    public function create(Request $r)
    {
        $sid=$this->school($r);abort_unless($this->staff($r),403);
        $data=$r->validate(['title'=>'required|string|max:150','category'=>'required|in:workshop,lab,event','resource_label'=>'required|string|max:100','description'=>'nullable|string|max:2000','starts_at'=>'required|date_format:Y-m-d\TH:i','ends_at'=>'required|date_format:Y-m-d\TH:i','timezone'=>'required|timezone|max:80','capacity'=>'required|integer|min:1|max:5000']);
        $start=$this->time($data['starts_at'],$data['timezone'],'starts_at');$end=$this->time($data['ends_at'],$data['timezone'],'ends_at');
        if($start<=now()||$end<=$start)throw ValidationException::withMessages(['ends_at'=>'Choose a future session with an end after its start.']);
        $key=Str::lower(trim(preg_replace('/\s+/u',' ',$data['resource_label'])));
        DB::transaction(function()use($r,$sid,$data,$start,$end,$key){
            $this->lockSchool($r,$sid);
            if(CampusActivitySession::where('school_id',$sid)->where('status','scheduled')->where('resource_key',$key)->where('starts_at','<',$end)->where('ends_at','>',$start)->exists())throw ValidationException::withMessages(['resource_label'=>'This resource already has an overlapping session.']);
            $item=CampusActivitySession::create(array_merge($data,['school_id'=>$sid,'created_by'=>$r->user()->id,'resource_key'=>$key,'starts_at'=>$start,'ends_at'=>$end,'status'=>'scheduled']));
            $this->audit($r,$item,'created');
        });
        return back()->with('success','Internal activity session created. No public page or notification changed.');
    }
    public function reserve(Request $r,int $id)
    {
        $sid=$this->school($r);abort_unless($r->user()->role==='student',403);
        DB::transaction(function()use($r,$sid,$id){
            $this->lockSchool($r,$sid);$student=$this->student($r,$sid);abort_unless($student,403);
            $session=$this->record($sid,$id);abort_unless($session->status==='scheduled'&&$session->starts_at->isFuture(),422);
            $booking=CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)->where('student_id',$student->id)->lockForUpdate()->first();
            if($booking&&$booking->status==='reserved')return;
            $reserved=CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)->where('status','reserved')->count();
            if($reserved >= $session->capacity)throw ValidationException::withMessages(['capacity'=>'This session is full.']);
            if(CampusActivityBooking::where('school_id',$sid)->where('student_id',$student->id)->where('status','reserved')
                ->whereHas('session',fn($q)=>$q->where('school_id',$sid)->where('status','scheduled')->where('starts_at','<',$session->ends_at)->where('ends_at','>',$session->starts_at))->exists())
                throw ValidationException::withMessages(['session'=>'You already reserved an overlapping campus activity.']);
            if($booking)$booking->update(['status'=>'reserved','cancelled_at'=>null]);else CampusActivityBooking::create(['school_id'=>$sid,'session_id'=>$id,'student_id'=>$student->id,'status'=>'reserved']);
            $this->audit($r,$session,'seat_reserved');
        });
        return back()->with('success','Seat reserved. This is an internal free activity.');
    }
    public function release(Request $r,int $id)
    {
        $sid=$this->school($r);abort_unless($r->user()->role==='student',403);
        DB::transaction(function()use($r,$sid,$id){
            $this->lockSchool($r,$sid);$student=$this->student($r,$sid);abort_unless($student,403);$session=$this->record($sid,$id);
            abort_unless($session->status==='scheduled'&&$session->starts_at->isFuture(),422);
            $b=CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)->where('student_id',$student->id)->lockForUpdate()->firstOrFail();
            if($b->status==='reserved'){$b->update(['status'=>'cancelled','cancelled_at'=>now()]);$this->audit($r,$session,'seat_released');}
        });
        return back()->with('success','Reservation cancelled.');
    }
    public function releaseDeparted(Request $r,int $id,int $bookingId)
    {
        $sid=$this->school($r);abort_unless($this->staff($r),403);
        DB::transaction(function()use($r,$sid,$id,$bookingId){
            // Serialize against reservation, cancellation and Student Desk status updates.
            $this->lockSchool($r,$sid);
            $session=$this->record($sid,$id);
            abort_unless($session->status==='scheduled'&&$session->starts_at->isFuture(),422);
            $booking=CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)
                ->whereKey($bookingId)->lockForUpdate()->firstOrFail();
            $student=Student::where('school_id',$sid)->whereKey($booking->student_id)->firstOrFail();
            if($booking->status==='cancelled')return;
            abort_unless($booking->status==='reserved'&&in_array($student->status,['Inactive','Graduated'],true),422);
            $booking->update(['status'=>'cancelled','cancelled_at'=>now()]);
            ActivityLog::create(['user_id'=>$r->user()->id,'action'=>'campus_activity.staff_seat_released',
                'entity_type'=>'campus_activity_booking','entity_id'=>$booking->id,
                'description'=>'Organizer released a future seat for an inactive or graduated student. Session #'.$session->id]);
        });
        return back()->with('success','Seat released. The activity and booking history are preserved.');
    }
    public function cancel(Request $r,int $id)
    {
        $sid=$this->school($r);abort_unless($this->staff($r),403);
        DB::transaction(function()use($r,$sid,$id){
            $this->lockSchool($r,$sid);$session=$this->record($sid,$id);
            if($session->status==='cancelled')return;
            abort_unless($session->starts_at->isFuture(),422);
            $session->update(['status'=>'cancelled']);CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)->where('status','reserved')->update(['status'=>'cancelled','cancelled_at'=>now()]);
            $this->audit($r,$session,'cancelled');
        });
        return back()->with('success','Session cancelled and reserved seats released. No messages were sent.');
    }
    public function roster(Request $r,int $id)
    {
        $sid=$this->school($r);abort_unless($this->staff($r),403);
        $session=CampusActivitySession::where('school_id',$sid)->whereKey($id)->firstOrFail();
        $bookings=CampusActivityBooking::where('school_id',$sid)->where('session_id',$id)->whereHas('student',fn($q)=>$q->where('school_id',$sid))
            ->with(['student'=>fn($q)=>$q->where('school_id',$sid)->select(['id','school_id','full_name','student_number','status'])])->latest('id')->paginate(30);
        return view('academic.activity-roster',compact('session','bookings'));
    }
}
