<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Notification;
class ProductionPreparationTest extends TestCase
{
    public function test_existing_null_session_versions_are_backfilled_before_not_null_constraint(): void
    {
        Schema::table('users', fn(Blueprint $table) => $table->string('session_version',20)->nullable()->change());
        $user=User::factory()->create(['role'=>'super_admin','school_id'=>null,'session_version'=>null]);
        $other=User::factory()->create(['role'=>'super_admin','school_id'=>null,'session_version'=>'7']);
        (require database_path('migrations/2026_12_15_000001_add_must_change_password_and_session_version_default_to_users_table.php'))->up();
        $this->assertSame('0',(string)$user->fresh()->session_version);
        $this->assertSame('7',(string)$other->fresh()->session_version);
    }
    public function test_disabled_email_does_not_send_reset_notifications(): void
    {
        config(['mail.enabled'=>false]); Notification::fake();
        $this->get('/login')->assertDontSee('Forgot password?');
        $this->get('/forgot-password')->assertSee('Email recovery is unavailable.')->assertDontSee('Send Password Reset Link');
        $this->post('/forgot-password',['email'=>'audit@example.test'])->assertSessionHas('status','Email recovery is unavailable. Contact your school administrator.');
        Notification::assertNothingSent(); $this->assertDatabaseCount('password_reset_tokens',0);
    }
}
