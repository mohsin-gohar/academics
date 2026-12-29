<?php

namespace Tests\Feature;

use App\Models\{ActivityLog, School, SchoolAsset, SchoolAssetMaintenance, User};
use Tests\TestCase;

class SchoolAssetsWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test',
            'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => 'QA '.$role,
            'email' => $school->school_code.$role.'@example.test', 'role' => $role,
            'password' => bcrypt('synthetic-pass'), 'is_active' => true]);
    }

    private function data(string $code = 'LAB-01'): array
    {
        return ['code'=>$code,'name'=>'QA laboratory equipment','category'=>'Computer','location'=>'Lab'];
    }

    public function test_asset_lifecycle_and_maintenance_history(): void
    {
        $school=$this->school('A'); $this->actingAs($this->actor($school,'school_admin'));
        $this->get('/school-assets')->assertOk()->assertSee('School asset register');
        $this->post('/school-assets',$this->data()+['school_id'=>999,'status'=>'retired'])->assertRedirect();
        $asset=SchoolAsset::firstOrFail();
        $this->assertSame($school->id,$asset->school_id);
        $this->assertSame('in_service',$asset->fresh()->status);
        $this->postJson('/school-assets',$this->data('lab-01'))->assertUnprocessable();
        $this->put('/school-assets/'.$asset->id,array_replace($this->data(),['location'=>'Lab B']))->assertRedirect();
        $this->post('/school-assets/'.$asset->id.'/maintenance',['issue'=>'Synthetic inspection','scheduled_on'=>today()->toDateString()])->assertRedirect();
        $job=SchoolAssetMaintenance::firstOrFail();
        $this->assertSame('maintenance',$asset->fresh()->status);
        $this->postJson('/school-assets/'.$asset->id.'/maintenance',['issue'=>'Duplicate'])->assertUnprocessable();
        $this->postJson('/school-assets/'.$asset->id.'/retire',[])->assertUnprocessable();
        $this->putJson('/school-assets/'.$asset->id,$this->data('NEW-CODE'))->assertUnprocessable();
        $this->postJson('/school-assets/maintenance/'.$job->id.'/close',['resolution'=>'Fixed','closed_on'=>today()->subDay()->toDateString()])->assertUnprocessable();
        $this->post('/school-assets/maintenance/'.$job->id.'/close',['resolution'=>'Synthetic fix','closed_on'=>today()->toDateString()])->assertRedirect();
        $this->assertSame('in_service',$asset->fresh()->status);
        $this->assertSame('completed',$job->fresh()->status);
        $this->post('/school-assets/maintenance/'.$job->id.'/close',['resolution'=>'Replay','closed_on'=>today()->toDateString()])->assertRedirect();
        $this->assertSame('Synthetic fix',$job->fresh()->resolution);
        $this->assertSame(1,ActivityLog::where('action','assets.maintenance.completed')->count());
        $this->post('/school-assets/'.$asset->id.'/retire')->assertRedirect();
        $this->assertSame('retired',$asset->fresh()->status);
        $this->postJson('/school-assets/'.$asset->id.'/maintenance',['issue'=>'No'])->assertUnprocessable();
        $this->get('/school-assets?status=retired')->assertOk()->assertSee('Synthetic fix');
    }

    public function test_asset_and_maintenance_cross_school_and_non_manager_denial(): void
    {
        $a=$this->school('A');$b=$this->school('B');
        $adminA=$this->actor($a,'admin');$adminB=$this->actor($b,'school_admin');$teacher=$this->actor($a,'teacher');
        $this->actingAs($adminA)->post('/school-assets',$this->data())->assertRedirect();
        $asset=SchoolAsset::firstOrFail();
        $this->post('/school-assets/'.$asset->id.'/maintenance',['issue'=>'Private issue'])->assertRedirect();
        $job=SchoolAssetMaintenance::firstOrFail();
        $this->flushSession();$this->actingAs($adminB)->get('/school-assets')->assertOk()->assertDontSee('Private issue');
        $this->putJson('/school-assets/'.$asset->id,$this->data())->assertNotFound();
        $this->postJson('/school-assets/'.$asset->id.'/retire',[])->assertNotFound();
        $this->postJson('/school-assets/'.$asset->id.'/maintenance',['issue'=>'No'])->assertNotFound();
        $this->postJson('/school-assets/maintenance/'.$job->id.'/close',['resolution'=>'No','closed_on'=>today()->toDateString()])->assertNotFound();
        $this->post('/school-assets',$this->data())->assertRedirect();
        $this->assertDatabaseCount('school_assets',2);
        $this->flushSession();$this->actingAs($teacher)->get('/school-assets')->assertForbidden();
    }
}
