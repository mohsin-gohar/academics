<?php

namespace App\Http\Controllers\Campus;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabController extends CampusController
{
    public function index()
    {
        $school = $this->school([...self::ACADEMIC, 'student']);
        $student = auth()->user()->role === 'student' ? $this->student($school) : null;
        $slots = $this->table('lab_slots',$school)->where('ends_at','>',now())
            ->orderBy('starts_at')->orderBy('id')->paginate(20);
        $bookings = DB::table('lab_bookings as b')->join('students as s','s.id','=','b.student_id')
            ->where('b.school_id',$school)->where('s.school_id',$school)->whereIn('b.slot_id',$slots->pluck('id'))
            ->get(['b.slot_id','b.student_id', ...($student ? [] : ['s.full_name','s.student_number'])])->groupBy('slot_id');
        return view('campus.labs', compact('slots','bookings','student'));
    }

    public function store(Request $request)
    {
        $school = $this->school(self::ACADEMIC);
        $data = $request->validate([
            'room' => 'required|string|max:80', 'capacity' => 'required|integer|min:1|max:500',
            'starts_at' => 'required|date_format:Y-m-d\TH:i', 'ends_at' => 'required|date_format:Y-m-d\TH:i|after:starts_at',
        ]);
        $room = preg_replace('/\s+/u',' ',trim($data['room']));
        $start = CarbonImmutable::parse($data['starts_at'], self::ZONE)->utc();
        $end = CarbonImmutable::parse($data['ends_at'], self::ZONE)->utc();
        $this->reject($start <= now() || $end > $start->addHours(12), 'Choose a future slot of up to 12 hours.');
        DB::transaction(function () use ($school,$room,$start,$end,$data) {
            DB::table('schools')->where('id',$school)->lockForUpdate()->firstOrFail();
            $overlap = $this->table('lab_slots',$school)->whereRaw('LOWER(room) = LOWER(?)',[$room])
                ->where('cancelled',false)->where('starts_at','<',$end)->where('ends_at','>',$start)->exists();
            $this->reject($overlap, 'This lab already has a session at that time.');
            DB::table('lab_slots')->insert(['school_id'=>$school,'room'=>$room,'capacity'=>$data['capacity'],
                'starts_at'=>$start,'ends_at'=>$end]);
        }, 3);
        return back()->with('success','Lab session published.');
    }

    public function book(int $slot)
    {
        $school = $this->school(['student']);
        DB::transaction(function () use ($school,$slot) {
            // Lock both resources before reading availability, including bookings for other rooms.
            $student = $this->student($school,true);
            $session = $this->table('lab_slots',$school)->where('id',$slot)->lockForUpdate()->firstOrFail();
            $this->reject($session->cancelled || $session->starts_at <= now()->toDateTimeString(), 'Booking has closed.');
            $taken = $this->table('lab_bookings',$school)->where('slot_id',$slot)->count();
            $this->reject($taken >= $session->capacity, 'This session is full.');
            $clash = DB::table('lab_bookings as b')->join('lab_slots as l','l.id','=','b.slot_id')
                ->where('b.school_id',$school)->where('l.school_id',$school)->where('b.student_id',$student->id)
                ->where('l.cancelled',false)->where('l.starts_at','<',$session->ends_at)
                ->where('l.ends_at','>',$session->starts_at)->exists();
            $this->reject($clash, 'You already have a booking at that time.');
            DB::table('lab_bookings')->insert(['school_id'=>$school,'slot_id'=>$slot,'student_id'=>$student->id]);
        }, 3);
        return back()->with('success','Seat reserved.');
    }

    public function cancel(int $slot)
    {
        $school = $this->school([...self::ACADEMIC, 'student']);
        DB::transaction(function () use ($school,$slot) {
            $student = auth()->user()->role === 'student' ? $this->student($school,true) : null;
            $query = $this->table('lab_slots',$school)->where('id',$slot);
            $session = (clone $query)->lockForUpdate()->firstOrFail();
            $this->reject($session->cancelled || $session->starts_at <= now()->toDateTimeString(), 'Session is closed.');
            if ($student) {
                abort_unless($this->table('lab_bookings',$school)->where('slot_id',$slot)
                    ->where('student_id',$student->id)->delete(),404);
            } else {
                $query->update(['cancelled'=>true]);
            }
        }, 3);
        return back()->with('success','Cancellation confirmed.');
    }
}
