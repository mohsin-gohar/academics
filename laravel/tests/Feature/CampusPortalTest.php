<?php

namespace Tests\Feature;

use App\Models\{School,Student,User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CampusPortalTest extends TestCase
{
    private function freshActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function account(string $role, string $name, string $code = 'A'): User
    {
        $school = School::firstOrCreate(['school_code'=>$code], [
            'school_name'=>"School $code", 'school_email'=>"$code@example.test",
            'owner_name'=>'QA','status'=>'active','is_active'=>1,
        ]);
        $user = User::create(['school_id'=>$school->id,'full_name'=>$name,'role'=>$role,
            'password'=>bcrypt('test-pass-only'),'email'=>"$name@example.test",'is_active'=>1,'session_version'=>'v1']);
        if ($role === 'student') {
            Student::create(['user_id'=>$user->id,'full_name'=>$name,'school_id'=>$school->id,
                'student_number'=>$name,'email'=>$user->email,'status'=>'Active']);
        }
        return $user;
    }

    public function test_league_is_monthly_tie_aware_and_private(): void
    {
        $this->travelTo(now()->setDate(2026,5,15));
        $student = $this->account('student','Alpha');
        $this->account('student','Beta');
        $this->account('student','Outside','B');
        $teacher = $this->account('teacher','Faculty');
        foreach (Student::all() as $pupil) {
            foreach (['2026-05-11','2026-04-01'] as $date) {
                DB::table('attendance')->insert(['student_id'=>$pupil->id,'school_id'=>$pupil->school_id,
                    'attendance_date'=>$date,'status'=>'present']);
            }
        }
        $this->freshActor($student)->get('/campus/league')->assertOk()->assertSee('Rank #1')
            ->assertSee('2 pts')->assertSee('Earned')->assertDontSee('Beta')->assertDontSee('Outside');
        $this->get('/campus/league?month=2026-03')->assertOk()->assertSee('Unranked');
        $this->get('/campus/league?month=2026-06')->assertStatus(422);
        $this->freshActor($teacher)->get('/campus/league')->assertOk()->assertSee('#1 · Beta')->assertDontSee('Outside');
    }

    public function test_booking_capacity_overlap_ownership_and_release(): void
    {
        $teacher = $this->account('teacher','Teacher');
        $a = $this->account('student','Reader');
        $b = $this->account('student','Peer');
        $outside = $this->account('student','Outsider','B');
        $data = ['capacity'=>1,'starts_at'=>'2038-10-10T12:00','ends_at'=>'2038-10-10T13:00'];
        $this->freshActor($teacher)->post('/campus/labs',$data+['room'=>'A'])->assertSessionHas('success');
        $this->post('/campus/labs',$data+['room'=>'a'])->assertSessionHasErrors('campus');
        $this->post('/campus/labs',$data+['room'=>'B'])->assertSessionHas('success');
        $first = DB::table('lab_slots')->min('id');
        $last = DB::table('lab_slots')->max('id');
        $slot = "/campus/labs/$first";
        $this->freshActor($outside)->post("$slot/book")->assertNotFound();
        $this->freshActor($a)->post('/campus/labs',$data)->assertForbidden();
        $this->post("$slot/book")->assertSessionHas('success');
        $this->post("/campus/labs/$last/book")->assertSessionHasErrors('campus');
        $this->freshActor($b)->post("$slot/book")->assertSessionHasErrors('campus');
        $this->delete($slot)->assertNotFound();
        $this->assertDatabaseCount('lab_bookings',1);
        $this->freshActor($a)->delete($slot)->assertSessionHas('success');
        $this->freshActor($b)->post("$slot/book")->assertSessionHas('success');
        $this->freshActor($teacher)->get('/campus/labs')->assertSee('Peer');
        $this->delete($slot)->assertSessionHas('success');
        $this->freshActor($a)->post("$slot/book")->assertSessionHasErrors('campus');
    }

    public function test_applications_require_consent_and_preserve_submitted_cv(): void
    {
        $hr = $this->account('hr_manager','Recruiter');
        $a = $this->account('student','Candidate');
        $outside = $this->account('hr_manager','Visitor','B');
        $this->freshActor($hr)->post('/campus/careers',['title'=>'Designer','company'=>'QA',
            'description'=>'On campus','deadline'=>'2038-10-10'])->assertSessionHas('success');
        $post = DB::table('career_posts')->sole();
        $path = "/campus/careers/$post->id";
        $this->freshActor($a)->post("$path/apply",['share'=>1])->assertSessionHasErrors('campus');
        $data = ['summary'=>'Original profile','skills'=>'Sketching','education'=>'Year 12'];
        $this->put('/campus/cv',$data)->assertSessionHas('success');
        $this->post("$path/apply")->assertSessionHasErrors('share');
        $this->post("$path/apply",['share'=>1])->assertSessionHas('success');
        $this->post("$path/apply",['share'=>1])->assertSessionHasErrors('campus');
        $this->put('/campus/cv',['summary'=>'Updated profile']+$data)->assertSessionHas('success');
        $this->get("$path/applications")->assertForbidden();
        $id = DB::table('career_applications')->sole()->id;
        $this->freshActor($outside)->get("$path/applications")->assertNotFound();
        $this->patch("/campus/applications/$id",['status'=>'Selected'])->assertNotFound();
        $this->freshActor($hr)->get("$path/applications")->assertOk()->assertSee('Original profile')->assertDontSee('Updated profile');
        $this->patch("/campus/applications/$id",['status'=>'Shortlisted'])->assertSessionHas('success');
        $this->post("$path/close")->assertSessionHas('success');
        $this->freshActor($a)->get('/campus/careers')->assertSee('Shortlisted')->assertSee('Closed');
    }
}
