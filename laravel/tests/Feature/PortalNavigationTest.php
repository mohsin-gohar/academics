<?php

namespace Tests\Feature;

use App\Models\{School,User};
use Tests\TestCase;

class PortalNavigationTest extends TestCase
{
    public function test_principal_navigation_respects_fee_permissions(): void
    {
        $school=School::create(['school_name'=>'QA school','school_code'=>'QA','school_email'=>'school@example.test','owner_name'=>'Owner','status'=>'active','is_active'=>true]);
        $principal=User::create(['school_id'=>$school->id,'full_name'=>'QA Principal','email'=>'principal@example.test','role'=>'principal','password'=>bcrypt('password123'),'is_active'=>true]);
        $this->actingAs($principal)->get(route('principal.dashboard'))->assertOk()->assertDontSee(route('accountant.finance-desk'),false)->assertSee(route('principal.expenses'),false);
        $this->get(route('accountant.finance-desk'))->assertForbidden();
    }

    public function test_public_and_guest_templates_do_not_reference_external_asset_cdns_or_unverified_support_address(): void
    {
        foreach (['/','/login','/register','/contact'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('cdn.tailwindcss.com')->assertDontSee('cdn.jsdelivr.net')
                ->assertDontSee('cdnjs.cloudflare.com')->assertDontSee('fonts.googleapis.com')->assertDontSee('support@academics.app');
        }
    }
}
