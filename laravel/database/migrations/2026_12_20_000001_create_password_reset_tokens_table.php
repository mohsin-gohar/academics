<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PRIOR = '2026_12_15_000002_create_password_reset_tokens_table';

    private function priorRecorded(): bool
    {
        return Schema::hasTable('migrations') && DB::table('migrations')->where('migration', self::PRIOR)->exists();
    }

    private function compatibleExistingTable(): bool
    {
        $columns = collect(Schema::getColumns('password_reset_tokens'))->keyBy('name');
        if ($columns->count() !== 3 || ! $columns->has(['email', 'token', 'created_at'])) {
            return false;
        }
        foreach (['email', 'token'] as $name) {
            $column = $columns[$name];
            if ($column['nullable'] || ! in_array(strtolower($column['type']), ['varchar', 'varchar(255)'], true)) {
                return false;
            }
        }
        return $columns['created_at']['nullable']
            && in_array(strtolower($columns['created_at']['type_name']), ['timestamp', 'datetime'], true)
            && collect(Schema::getIndexes('password_reset_tokens'))->contains(
                fn ($index) => $index['primary'] && $index['columns'] === ['email']
            );
    }

    public function up(): void
    {
        $prior = $this->priorRecorded();
        if ($prior || Schema::hasTable('password_reset_tokens')) {
            // Adopt only the exact known historical migration and compatible schema.
            if (! $prior || ! Schema::hasTable('password_reset_tokens') || ! $this->compatibleExistingTable()) {
                throw new RuntimeException('Password reset table requires reviewed schema reconciliation before migration.');
            }
            return;
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // Never delete a table owned by the earlier migration.
        if (! $this->priorRecorded()) {
            Schema::dropIfExists('password_reset_tokens');
        }
    }
};
