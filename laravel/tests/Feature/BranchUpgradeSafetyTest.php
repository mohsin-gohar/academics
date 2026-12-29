<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class BranchUpgradeSafetyTest extends TestCase
{
    private function isolated(callable $callback): void
    {
        $original = config('database.default');
        config(['database.connections.branch_upgrade_fixture' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'database.default' => 'branch_upgrade_fixture']);
        try {
            Schema::create('migrations', function (Blueprint $table) {
                $table->increments('id'); $table->string('migration'); $table->integer('batch');
            });
            Schema::create('messages', function (Blueprint $table) {
                $table->id(); $table->string('body'); $table->string('subject', 200)->nullable();
            });
            $callback();
        } finally {
            config(['database.default' => $original]);
            DB::purge('branch_upgrade_fixture');
        }
    }

    private function legacyTables(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary(); $table->string('token'); $table->timestamp('created_at')->nullable();
        });
    }

    private function migrations(): array
    {
        return [
            require database_path('migrations/2026_12_20_000001_create_password_reset_tokens_table.php'),
            require database_path('migrations/2026_12_24_000001_add_message_subject.php'),
        ];
    }

    public function test_recognized_wave_one_objects_are_adopted_and_rollback_preserves_rows(): void
    {
        $this->isolated(function () {
            $this->legacyTables();
            DB::table('migrations')->insert([
                ['migration' => '2026_12_15_000002_create_password_reset_tokens_table', 'batch' => 1],
                ['migration' => '2026_12_13_000001_add_messaging_columns_and_assignments', 'batch' => 1],
            ]);
            DB::table('password_reset_tokens')->insert(['email' => 'fixture@example.test', 'token' => 'synthetic-token']);
            DB::table('messages')->insert(['body' => 'fixture body', 'subject' => 'fixture subject']);
            foreach ($this->migrations() as $migration) {
                $migration->up();
                $migration->down();
            }
            $this->assertSame('synthetic-token', DB::table('password_reset_tokens')->value('token'));
            $this->assertSame('fixture subject', DB::table('messages')->value('subject'));
            $this->assertSame(2, DB::table('migrations')->count());
        });
    }

    public function test_unknown_existing_objects_fail_closed_without_destroying_data(): void
    {
        $this->isolated(function () {
            $this->legacyTables();
            foreach ($this->migrations() as $migration) {
                try {
                    $migration->up();
                    $this->fail('Unknown migration provenance was silently accepted.');
                } catch (\RuntimeException $e) {
                    $this->assertStringContainsString('reviewed schema reconciliation', $e->getMessage());
                }
            }
            $this->assertTrue(Schema::hasTable('password_reset_tokens'));
            $this->assertTrue(Schema::hasColumn('messages', 'subject'));
        });
    }

    public function test_known_lineage_with_wrong_schema_is_rejected(): void
    {
        $this->isolated(function () {
            Schema::create('password_reset_tokens', fn (Blueprint $table) => $table->string('email'));
            DB::table('migrations')->insert(['migration' => '2026_12_15_000002_create_password_reset_tokens_table', 'batch' => 1]);
            $this->expectExceptionMessage('reviewed schema reconciliation');
            $this->migrations()[0]->up();
        });
    }

    public function test_known_messaging_lineage_with_incompatible_column_is_rejected(): void
    {
        $this->isolated(function () {
            Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('subject'));
            Schema::table('messages', fn (Blueprint $table) => $table->integer('subject'));
            DB::table('migrations')->insert(['migration' => '2026_12_13_000001_add_messaging_columns_and_assignments', 'batch' => 1]);
            $this->expectExceptionMessage('reviewed schema reconciliation');
            $this->migrations()[1]->up();
        });
    }

    public function test_known_prior_history_without_schema_is_rejected(): void
    {
        $this->isolated(function () {
            DB::table('migrations')->insert(['migration' => '2026_12_15_000002_create_password_reset_tokens_table', 'batch' => 1]);
            $this->expectExceptionMessage('reviewed schema reconciliation');
            $this->migrations()[0]->up();
        });
    }

    public function test_fresh_install_owns_its_objects_and_can_rollback(): void
    {
        $this->isolated(function () {
            Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('subject'));
            foreach ($this->migrations() as $migration) {
                $migration->up();
                $migration->down();
            }
            $this->assertFalse(Schema::hasTable('password_reset_tokens'));
            $this->assertFalse(Schema::hasColumn('messages', 'subject'));
        });
    }

    public function test_production_demo_seeding_refuses_before_writing(): void
    {
        $original = app()->environment();
        $before = DB::table('users')->count();
        app()->instance('env', 'production');
        try {
            (new \Database\Seeders\DatabaseSeeder)->run();
            $this->fail('Production demo seeding was allowed.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Demo seeding is restricted', $e->getMessage());
            $this->assertSame($before, DB::table('users')->count());
        } finally {
            app()->instance('env', $original);
        }
    }
}
