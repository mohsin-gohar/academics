<?php

namespace Tests\Feature;

use App\Models\{School, SchoolSubscription, User};
use App\Services\DashboardInsights;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class SchoolRentalBoundaryTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name'=>"QA $code",'school_code'=>$code,'school_email'=>"$code@example.test",'owner_name'=>'QA Owner','status'=>'active','is_active'=>true]);
    }

    private function actor(?School $school,string $role,string $name): User
    {
        return User::create(['school_id'=>$school?->id,'full_name'=>$name,'email'=>"$name@example.test",'role'=>$role,'password'=>bcrypt('FixtureOnly123'),'is_active'=>true]);
    }

    public function test_paid_expiry_does_not_silently_change_access_and_platform_indicators_follow_expiry(): void
    {
        $expiry = Carbon::parse('2027-01-10 12:00:00','UTC');
        $this->travelTo($expiry->copy()->subSecond());
        $a=$this->school('RENT-A'); $b=$this->school('RENT-B');
        $adminA=$this->actor($a,'school_admin','rental-admin-a');
        $adminB=$this->actor($b,'school_admin','rental-admin-b');
        $platform=$this->actor(null,'super_admin','rental-platform');
        $subA=SchoolSubscription::create(['school_id'=>$a->id,'plan'=>'basic','status'=>'active','price'=>100,'expires_at'=>$expiry]);
        $subB=SchoolSubscription::create(['school_id'=>$b->id,'plan'=>'basic','status'=>'active','price'=>100,'expires_at'=>$expiry->copy()->addDays(60)]);
        $this->actingAs($adminA)->get('/school-admin')->assertOk()->assertSee('Campus command center');
        $this->assertAuthenticatedAs($adminA);
        $observed=[];
        foreach ([-1,0,1] as $second) {
            $this->travelTo($expiry->copy()->addSeconds($second));
            $panel=app(DashboardInsights::class)->forUser($platform);
            $soon=collect($panel['metrics'])->firstWhere('label','Subscriptions expiring')['value'];
            $observed[]=$soon;
            $this->assertSame($second<0,$subA->fresh()->isActive());
            $this->assertTrue($subB->fresh()->isActive());
            $this->assertTrue($a->fresh()->isAccessible());
            $this->assertTrue($b->fresh()->isAccessible());
            $this->get('/school-admin')->assertOk()->assertSee('Campus command center');
            $this->get(route('school-admin.accounts.index'))->assertOk();
            $this->assertAuthenticatedAs($adminA);
        }
        $this->flushSession();
        $this->actingAs($adminB)->get('/school-admin')->assertOk()->assertSee('QA RENT-B');
        $this->flushSession();
        $dashboard=$this->actingAs($platform)->get('/super-admin')->assertOk()->getContent();
        $this->assertSame([1,0,0],$observed,'Expired-at-boundary subscriptions must not be counted as expiring soon.');
        $this->assertMatchesRegularExpression('/Active Subscriptions<\/p>\s*<h3[^>]*>1<\/h3>/',$dashboard,'Expired subscriptions must not inflate active count.');
        // Existing access control is manual and independent of billing.
        $this->post(route('super-admin.schools.access',$a->id),['status'=>'suspended'])->assertSessionHas('success');
        $this->assertFalse($a->fresh()->isAccessible()); $this->assertTrue($b->fresh()->isAccessible());
        $this->post(route('super-admin.schools.access',$a->id),['status'=>'active'])->assertSessionHas('success');
        $this->assertTrue($a->fresh()->isAccessible()); $this->assertFalse($subA->fresh()->isActive());
        $this->assertSame('active',$subA->fresh()->status); // no billing change
        $this->travelBack();
    }
}
