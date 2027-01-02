<?php

namespace Tests\Feature;

use App\Models\{Course, School, Student, Timetable, User};
use Tests\TestCase;

final class TimetableWeekdayIntersectionTest extends TestCase
{
    private function fixture(): array
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-02 12:00:00'));
        $school=School::create(['school_name'=>'QA Campus','school_code'=>'WEEK-QA','school_email'=>'qa@example.test','owner_name'=>'QA','status'=>'active','is_active'=>true]);
        $makeUser=fn($role,$name)=>User::create(['school_id'=>$school->id,'role'=>$role,'full_name'=>$name,'email'=>$name.'@example.test','password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
        $admin=$makeUser('school_admin','admin');
        $teacher=$makeUser('teacher','teacher');
        $second=$makeUser('teacher','second');
        $third=$makeUser('teacher','third');
        $makeCourse=fn($teacher,$code,$from,$until)=>Course::create(['school_id'=>$school->id,'course_code'=>$code,'course_name'=>$code,'instructor_id'=>$teacher->id,'created_by'=>$admin->id,'status'=>'Active','credits'=>1,'capacity'=>10,'start_date'=>$from,'end_date'=>$until]);
        $slot=fn($course,$room)=>['course_id'=>$course->id,'day_of_week'=>'Monday','start_time'=>'09:00','end_time'=>'10:00','room'=>$room];
        $this->actingAs($admin);
        return compact('school','admin','teacher','second','third','makeCourse','slot');
    }

    public function test_weekly_slot_conflicts_require_an_actual_shared_date(): void
    {
        extract($this->fixture());
        $a=$makeCourse($teacher,'A','2027-01-04','2027-01-13');
        $b=$makeCourse($teacher,'B','2027-01-12','2027-01-19');
        $c=$makeCourse($second,'C','2027-01-12','2027-01-19');
        $d=$makeCourse($teacher,'D','2027-01-11','2027-01-19');
        $this->post('/timetable',$slot($a,'Room A'))->assertSessionHas('success');
        $this->post('/timetable',$slot($b,'Room B'))->assertSessionHas('success');
        $this->post('/timetable',$slot($c,'room a'))->assertSessionHas('success');
        $this->post('/timetable',$slot($d,'Room D'))->assertSessionHasErrors('start_time');
        $this->post('/timetable',array_replace($slot($d,'Room D'),['start_time'=>'10:00','end_time'=>'11:00']))->assertSessionHas('success');
        $this->assertDatabaseCount('timetables',4);
    }

    public function test_enrollment_conflicts_require_an_actual_shared_date(): void
    {
        extract($this->fixture());
        $a=$makeCourse($teacher,'A','2027-01-04','2027-01-13');
        $b=$makeCourse($second,'B','2027-01-12','2027-01-19');
        $c=$makeCourse($third,'C','2027-01-11','2027-01-19');
        foreach ([[$a,'A'],[$b,'B'],[$c,'C']] as [$course,$room]) {
            $this->post('/timetable',$slot($course,$room))->assertSessionHas('success');
        }
        $student=Student::create(['school_id'=>$school->id,'student_number'=>'QA-1','full_name'=>'QA Child','email'=>'child@example.test','status'=>'Active']);
        $enroll=fn($course)=>['course_id'=>$course->id,'student_id'=>$student->id,'enrollment_date'=>today()->toDateString()];
        $this->post('/academic/enrollments',$enroll($a))->assertSessionHas('success');
        $this->post('/academic/enrollments',$enroll($b))->assertSessionHas('success');
        $this->post('/academic/enrollments',$enroll($c))->assertSessionHasErrors('course_id');
        $this->assertDatabaseCount('enrollments',2);
    }

    public function test_recurring_slot_must_have_at_least_one_occurrence(): void
    {
        extract($this->fixture());
        $course=$makeCourse($teacher,'TUES','2027-01-12','2027-01-12');
        $this->post('/timetable',$slot($course,'Room A'))->assertSessionHasErrors('day_of_week');
        $this->assertDatabaseCount('timetables',0);
        $this->post('/timetable',array_replace($slot($course,'Room A'),['day_of_week'=>'Tuesday']))->assertSessionHas('success');
        $this->assertDatabaseCount('timetables',1);
    }

    public function test_persisted_windows_and_conservative_legacy_fallback(): void
    {
        extract($this->fixture());
        $a=$makeCourse($teacher,'A','2027-01-04','2027-01-13');
        $b=$makeCourse($teacher,'B','2027-01-12','2027-01-19');
        $c=$makeCourse($teacher,'C','2027-01-11','2027-01-11');
        $this->post('/timetable',$slot($a,'Room A'))->assertSessionHas('success');
        $existing=Timetable::where('course_id',$a->id)->firstOrFail();
        // A partial legacy window is unknown, even when its course dates look disjoint by weekday.
        $existing->update(['effective_from'=>'2027-01-04','effective_until'=>null]);
        $this->post('/timetable',$slot($b,'Room A'))->assertSessionHasErrors('start_time');
        // When both legacy dates are absent, rely on the valid course date range.
        $existing->update(['effective_from'=>null,'effective_until'=>null]);
        $this->post('/timetable',$slot($c,'Room A'))->assertSessionHasErrors('start_time');
        // A saved, bounded effective window takes precedence over a broader course range.
        $existing->update(['effective_from'=>'2027-01-04','effective_until'=>'2027-01-04']);
        $this->post('/timetable',$slot($c,'Room A'))->assertSessionHas('success');
        $this->post('/timetable',$slot($b,'Room A'))->assertSessionHas('success');
        $this->assertDatabaseCount('timetables',3);
    }
}
