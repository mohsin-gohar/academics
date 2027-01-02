<?php

namespace Tests\Feature;

use App\Models\{Course, CourseAttendance, Enrollment, ParentStudent, School, Student, User};
use Tests\TestCase;

final class CourseAttendanceHistoricalSaveTest extends TestCase
{
    private function fixture(): array
    {
        $school = School::create(['school_name'=>'QA Campus','school_code'=>'HIST','school_email'=>'qa@example.test','owner_name'=>'QA','status'=>'active','is_active'=>true]);
        $makeUser = fn ($role,$name) => User::create(['school_id'=>$school->id,'role'=>$role,'full_name'=>$name,'email'=>$name.'@example.test','password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
        $teacher = $makeUser('teacher','marker');
        $admin = $makeUser('school_admin','original-marker');
        $parent = $makeUser('parent','parent');
        $laterUser = $makeUser('student','later');
        $course = Course::create(['school_id'=>$school->id,'course_name'=>'QA Lecture Course','course_code'=>'LC1','instructor_id'=>$teacher->id,'created_by'=>$teacher->id,'credits'=>3,'status'=>'Active']);
        $date = today()->subDays(3)->toDateString();
        $students = [];
        foreach (['first'=>today()->subDays(7),'later'=>today(),'same'=>today()->subDays(3),'unchanged'=>today()->subDays(7)] as $name=>$enrolled) {
            $student = Student::create(['school_id'=>$school->id,'user_id'=>$name==='later'?$laterUser->id:null,'student_number'=>'QA-'.$name,'full_name'=>'QA '.$name,'email'=>$name.'-child@example.test','status'=>'Active']);
            Enrollment::create(['school_id'=>$school->id,'course_id'=>$course->id,'student_id'=>$student->id,'status'=>'Enrolled','enrollment_date'=>$enrolled]);
            $students[$name]=$student;
        }
        ParentStudent::create(['school_id'=>$school->id,'parent_id'=>$parent->id,'student_id'=>$students['later']->id,'relationship'=>'guardian']);
        foreach (['first','unchanged'] as $name) {
            CourseAttendance::create(['school_id'=>$school->id,'course_id'=>$course->id,'student_id'=>$students[$name]->id,'session_date'=>$date,'session_label'=>'Old Lecture','status'=>'present','marked_by'=>$admin->id,'remarks'=>'Original note']);
        }
        // SQLite stores a date cast as a timestamp; mirror MariaDB DATE storage for this baseline.
        \Illuminate\Support\Facades\DB::table('course_attendance')->update(['session_date'=>$date]);
        $query=['course_id'=>$course->id,'session_date'=>$date,'session_label'=>'Old Lecture'];
        return compact('school','teacher','admin','parent','laterUser','course','students','query');
    }

    // Serialize the actual rendered POST form: all named inputs/selects, selected or default options.
    private function renderedForm(array $query): array
    {
        $html = $this->get(route('course-attendance.index',$query))->assertOk()->getContent();
        $dom = new \DOMDocument();
        $previous=libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xp = new \DOMXPath($dom);
        $form = $xp->query('//form[@method="POST" and @action="'.route('course-attendance.store').'"]')->item(0);
        $this->assertNotNull($form);
        $pairs=[];
        foreach ($xp->query('.//input[@name and not(@disabled)]|.//select[@name and not(@disabled)]',$form) as $field) {
            $value=$field->getAttribute('value');
            if ($field->tagName==='select') {
                $option=$xp->query('./option[@selected]',$field)->item(0) ?? $xp->query('./option',$field)->item(0);
                $value=$option->getAttribute('value');
            }
            $pairs[]=urlencode($field->getAttribute('name')).'='.urlencode($value);
        }
        parse_str(implode('&',$pairs),$payload);
        return $payload;
    }

    public function test_reopening_old_session_only_changes_intentionally_marked_rows(): void
    {
        extract($this->fixture());
        $this->actingAs($teacher);
        $payload=$this->renderedForm($query);
        $payload['entries'][$students['first']->id]['status']='late';
        $this->post(route('course-attendance.store'),$payload)->assertSessionHas('success');
        $this->assertDatabaseCount('course_attendance',2);
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['first']->id,'status'=>'late','marked_by'=>$teacher->id]);
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['unchanged']->id,'status'=>'present','marked_by'=>$admin->id,'remarks'=>'Original note']);
        $this->assertDatabaseMissing('course_attendance',['student_id'=>$students['later']->id]);
        $this->assertDatabaseMissing('course_attendance',['student_id'=>$students['same']->id]);
        $this->flushSession();
        $this->actingAs($laterUser)->get(route('course-attendance.index'))->assertOk()->assertSee('No course/lecture attendance recorded yet.');
        $this->flushSession();
        $this->actingAs($parent)->get(route('course-attendance.index'))->assertOk()->assertSee('No course/lecture attendance recorded yet.');
    }

    public function test_server_rejects_later_enrollee_and_bulk_marks_only_eligible_unmarked_students(): void
    {
        extract($this->fixture());
        $this->actingAs($teacher);
        $this->post(route('course-attendance.store'),$query+['entries'=>[
            $students['first']->id=>['status'=>'absent'],
            $students['later']->id=>['status'=>'present'],
        ]])->assertForbidden();
        $this->assertDatabaseCount('course_attendance',2);
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['first']->id,'status'=>'present','marked_by'=>$admin->id]);
        $payload=$this->renderedForm($query);
        $this->assertArrayNotHasKey($students['later']->id,$payload['entries']);
        $this->assertSame('', $payload['entries'][$students['same']->id]['status']);
        $this->post(route('course-attendance.store'),$payload)->assertSessionHas('success','Saved 0 lecture/course attendance entries.');
        $this->assertDatabaseCount('course_attendance',2);
        $this->post(route('course-attendance.store'),$payload+['bulk_present'=>'1'])->assertSessionHas('success');
        $this->assertDatabaseCount('course_attendance',3);
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['same']->id,'status'=>'present','marked_by'=>$teacher->id]);
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['unchanged']->id,'status'=>'present','marked_by'=>$admin->id]);
        $this->assertDatabaseMissing('course_attendance',['student_id'=>$students['later']->id]);
        // A stale form must not overwrite an already marked row, including dates stored as timestamps.
        $this->flushSession();
        $this->actingAs($admin)->post(route('course-attendance.store'),$query+['entries'=>[$students['same']->id=>['status'=>'excused','remarks'=>'Approved absence']]])->assertSessionHas('success');
        $this->flushSession();
        $this->actingAs($teacher)->post(route('course-attendance.store'),$payload+['bulk_present'=>'1'])->assertSessionHas('success','Saved 0 lecture/course attendance entries.');
        $this->assertDatabaseHas('course_attendance',['student_id'=>$students['same']->id,'status'=>'excused','marked_by'=>$admin->id,'remarks'=>'Approved absence']);
        // Closed enrollment remains in history, not an eligible new mark.
        Enrollment::where('student_id',$students['same']->id)->update(['status'=>'Withdrawn']);
        $this->get(route('course-attendance.index',$query))->assertOk()->assertSee('QA same');
        $this->post(route('course-attendance.store'),$query+['entries'=>[$students['same']->id=>['status'=>'late']]])->assertForbidden();
        $this->assertDatabaseCount('course_attendance',3);
    }
}
