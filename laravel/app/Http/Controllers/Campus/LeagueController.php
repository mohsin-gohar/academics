<?php

namespace App\Http\Controllers\Campus;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeagueController extends CampusController
{
    public function __invoke(Request $request)
    {
        $school = $this->school([...self::ACADEMIC, 'student']);
        $mine = auth()->user()->role === 'student' ? $this->student($school)->id : null;
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $now = CarbonImmutable::now(self::ZONE);
        $month = CarbonImmutable::parse(($request->month ?: $now->format('Y-m')).'-01', self::ZONE);
        abort_if($month->isAfter($now), 422);
        $end = $month->addMonth();
        $attendance = $this->table('attendance', $school)
            ->where('attendance_date', '>=', $month->toDateString())
            ->where('attendance_date', '<', $end->toDateString())
            ->where('attendance_date', '<=', $now->toDateString())
            ->whereIn('status', ['present','late'])->groupBy('student_id')
            ->selectRaw('student_id, count(*) as attended');
        $marks = DB::table('student_marks as m')->join('assessments as a','a.id','=','m.assessment_id')
            ->where('m.school_id', $school)->where('a.school_id', $school)
            ->where('m.graded_at','>=',$month->utc())->where('m.graded_at','<',$end->utc())
            ->where('m.graded_at','<=',$now->utc())->where('a.max_marks','>',0)
            ->whereRaw('m.marks_obtained * 100 >= a.max_marks * 80')
            ->groupBy('m.student_id')->selectRaw('m.student_id, count(*) as excellent');
        $scores = DB::table('students as s')->where('s.school_id', $school)->where('s.status','Active')
            ->leftJoinSub($attendance,'d','d.student_id','=','s.id')
            ->leftJoinSub($marks,'g','g.student_id','=','s.id')
            ->selectRaw('s.id, s.full_name, COALESCE(d.attended,0) as days_count, COALESCE(g.excellent,0) as high_scores,
                COALESCE(d.attended,0) * 2 + COALESCE(g.excellent,0) * 10 as points');
        $ranked = DB::query()->fromSub($scores,'scores')->selectRaw('scores.*, RANK() OVER (ORDER BY points DESC) AS place');
        $board = DB::query()->fromSub($ranked,'ranked');
        $leaders = (clone $board)->where('points','>',0)->orderByDesc('points')->orderBy('id')->limit(10)->get();
        $me = $mine ? $board->where('id',$mine)->first() : null;
        $awards = [
            ['First step', 'Attend one day', 'shoe-prints', $me?->days_count, 1],
            ['Regular', 'Attend ten days', 'calendar-check', $me?->days_count, 10],
            ['High achiever', 'Score 80% or more once', 'medal', $me?->high_scores, 1],
            ['Triple star', 'Score 80% or more three times', 'star', $me?->high_scores, 3],
        ];
        return view('campus.league', compact('leaders','me','month','now','awards'));
    }
}
