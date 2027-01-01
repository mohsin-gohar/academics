<?php
namespace Tests\Feature;
use App\Models\{School, User, Student, SchoolClass, Section, Subject, Examination, Result, ParentStudent};
use Tests\TestCase;
final class TranscriptPublicationPolicyTest extends TestCase {
 public function test_published_grade_and_credits_survive_later_policy_changes(): void {
    $school=School::create(['school_name'=>'Fictional QA Campus', 'school_code'=>'QATEST', 'school_email'=>'qa@example.test', 'owner_name'=>'QA', 'status'=>'active', 'is_active'=>true,'grading_mode'=>'percentage']);
    $admin=User::create(['school_id'=>$school->id,'full_name'=>'QA Admin','email'=>'admin@example.test','role'=>'school_admin','password'=>bcrypt('only-fixture'),'is_active'=>true]);
    $learner=User::create(['school_id'=>$school->id,'full_name'=>'QA Student','email'=>'student@example.test','role'=>'student','password'=>bcrypt('only-fixture'),'is_active'=>true]);
    $parent=User::create(['school_id'=>$school->id,'full_name'=>'QA Parent','email'=>'parent@example.test','role'=>'parent','password'=>bcrypt('only-fixture'),'is_active'=>true]);
    $student=Student::create(['school_id'=>$school->id,'user_id'=>$learner->id,'student_number'=>'QA-1','full_name'=>'QA Student','email'=>'student@example.test','status'=>'Active']);
    ParentStudent::create(['school_id'=>$school->id,'parent_id'=>$parent->id,'student_id'=>$student->id,'relationship'=>'guardian']);
    $class=SchoolClass::create(['school_id'=>$school->id,'class_code'=>'Q1','class_name'=>'QA Class','status'=>'Active']);
    $section=Section::create(['school_id'=>$school->id,'class_id'=>$class->id,'section_code'=>'Q1','section_name'=>'QA Section','capacity'=>10]);
    $this->actingAs($admin)->post(route('academic.exam-desk.subject'),['subject_code'=>'SUBQA','subject_name'=>'QA Subject','credits'=>3])->assertSessionHas('success');
    $subject=Subject::where('school_id',$school->id)->firstOrFail();
    $this->post(route('academic.exam-desk.assign'),['student_id'=>$student->id,'section_id'=>$section->id])->assertSessionHas('success');
    $this->post(route('academic.exam-desk.schedule'),['class_id'=>$class->id,'subject_id'=>$subject->id,'title'=>'QA Published Exam','exam_date'=>today()->toDateString(),'max_marks'=>100])->assertSessionHas('success');
    $exam=Examination::firstOrFail(); $result=Result::firstOrFail();
    $this->post(route('academic.exam-desk.record',[$exam->id,$result->id]),['outcome_status'=>'marked','total_marks'=>45])->assertSessionHas('success');
    $this->post(route('academic.exam-desk.publish',$exam->id))->assertSessionHas('success');
    $this->assertSame('D',$result->fresh()->grade);
    $this->assertTrue((bool)$result->fresh()->published);
    $this->flushSession();
    $before=$this->actingAs($learner)->get(route('credentials.transcript'))->assertOk()->viewData('transcript');
    $b=$before['entries']->first();
    $this->assertSame('D',$b['grade_letter']);$this->assertSame('Pass',$b['status_label']);$this->assertSame(3,$b['earned_credits']);$this->assertSame(1.0,$before['summary']['cgpa']);
    $this->flushSession();
    $this->actingAs($admin)->put(route('school-admin.settings.update'),['school_name'=>$school->school_name,'primary_color'=>'#112233','secondary_color'=>'#445566','grading_mode'=>'gpa_4'])->assertSessionHas('success');
    $this->assertSame('gpa_4',$school->fresh()->grading_mode);
    $subject->update(['credits'=>5]); // Synthetic future catalog update.
    $this->assertSame('percentage',$exam->fresh()->publication_policy['grading_mode']);
    $this->assertSame(3,$exam->fresh()->publication_policy['credits']);
    $this->assertSame('D',$result->fresh()->grade);
    $this->flushSession();
    $this->actingAs($learner)->get(route('student.dashboard'))->assertOk()->assertSee('QA Published Exam')->assertSee('45.00 / 100')->assertSee('<td>D</td>',false);
    $after=$this->get(route('credentials.transcript'))->assertOk()->viewData('transcript');
    $a=$after['entries']->first();
    $this->assertSame('D',$a['grade_letter']);$this->assertSame('Pass',$a['status_label']);$this->assertSame(3,$a['earned_credits']);$this->assertSame(1.0,$after['summary']['cgpa']);
    $this->assertSame('percentage',$after['grading_mode']);
    $this->assertSame('D',$after['summary']['overall_grade']);
    $this->assertFalse($after['has_legacy_estimates']);
    $this->flushSession();
    $parentView=$this->actingAs($parent)->get(route('credentials.transcript',$student->id))->assertOk()->viewData('transcript');
    $this->assertSame('D',$parentView['entries']->first()['grade_letter']);
    // A fresh exam uses the new policy and current credits, not the existing snapshot.
    $this->flushSession();
    $this->actingAs($admin)->post(route('academic.exam-desk.schedule'),['class_id'=>$class->id,'subject_id'=>$subject->id,'title'=>'QA New GPA Exam','exam_date'=>today()->toDateString(),'max_marks'=>100])->assertSessionHas('success');
    $new=Examination::where('title','QA New GPA Exam')->firstOrFail();
    $newResult=Result::where('exam_id',$new->id)->firstOrFail();
    $this->post(route('academic.exam-desk.record',[$new->id,$newResult->id]),['outcome_status'=>'marked','total_marks'=>45])->assertSessionHas('success');
    $this->post(route('academic.exam-desk.publish',$new->id))->assertSessionHas('success');
    $this->assertSame('F',$newResult->fresh()->grade);
    $this->flushSession();
    $mixed=$this->actingAs($learner)->get(route('credentials.transcript'))->assertOk()->assertSee('Different grading policies')->viewData('transcript');
    $this->assertTrue($mixed['mixed_policies']);
    $this->assertNull($mixed['summary']['cgpa']);
    $this->assertNull($mixed['summary']['overall_grade']);
    $this->assertSame(8,$mixed['summary']['credits_attempted']);
    $this->assertSame(3,$mixed['summary']['credits_earned']);
    $this->assertSame('D',$mixed['entries']->first()['grade_letter']);
    $this->assertSame('F',$mixed['entries']->last()['grade_letter']);

    // Existing records without a snapshot keep their recorded label. Do not invent the old policy.
    $legacy=Examination::create(['school_id'=>$school->id,'class_id'=>$class->id,'subject_id'=>$subject->id,'title'=>'QA Legacy','exam_date'=>today(),'max_marks'=>100,'status'=>'Completed','roster_frozen_at'=>now()]);
    $legacyResult=Result::create(['school_id'=>$school->id,'student_id'=>$student->id,'exam_id'=>$legacy->id,'total_marks'=>45,'grade'=>'D','outcome_status'=>'marked','published'=>true]);
    $legacyView=$this->get(route('credentials.transcript'))->assertOk()->assertSee('Historical policy not recorded')->viewData('transcript');
    $historic=$legacyView['entries']->last();
    $this->assertSame('D',$historic['grade_letter']);
    $this->assertSame('Unverified',$historic['status_label']);
    $this->assertNull($historic['grade_points']);
    $this->assertNull($historic['earned_credits']);
    $this->assertNull($legacy->fresh()->publication_policy);
    $this->assertSame('D',$legacyResult->fresh()->grade);

    // A longer competency preset label is accepted by the same real workflow.
    $this->flushSession();
    $this->actingAs($admin)->post(route('academic.structure.scales.preset'),['mode'=>'competency'])->assertSessionHas('success');
    $this->post(route('academic.exam-desk.schedule'),['class_id'=>$class->id,'subject_id'=>$subject->id,'title'=>'QA Competency Exam','exam_date'=>today()->toDateString(),'max_marks'=>100])->assertSessionHas('success');
    $competency=Examination::where('title','QA Competency Exam')->firstOrFail();
    $compResult=Result::where('exam_id',$competency->id)->firstOrFail();
    $this->post(route('academic.exam-desk.record',[$competency->id,$compResult->id]),['outcome_status'=>'marked','total_marks'=>90])->assertSessionHas('success');
    $this->assertSame('Distinction',$compResult->fresh()->grade);
    $this->post(route('academic.exam-desk.publish',$competency->id))->assertSessionHas('success');
    $this->assertSame('competency',$competency->fresh()->publication_policy['grading_mode']);

 }
}
