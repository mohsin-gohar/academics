<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PRIOR = '2026_12_13_000001_add_messaging_columns_and_assignments';

    private function priorRecorded(): bool
    {
        return Schema::hasTable('migrations') && DB::table('migrations')->where('migration', self::PRIOR)->exists();
    }

    private function compatibleExistingColumn(): bool
    {
        $column = collect(Schema::getColumns('messages'))->firstWhere('name', 'subject');
        return is_array($column) && $column['nullable']
            && in_array(strtolower($column['type']), ['varchar', 'varchar(200)'], true);
    }

    public function up(): void
    {
        $prior = $this->priorRecorded();
        if ($prior || Schema::hasColumn('messages', 'subject')) {
            if (! $prior || ! Schema::hasColumn('messages', 'subject') || ! $this->compatibleExistingColumn()) {
                throw new RuntimeException('Message subject column requires reviewed schema reconciliation before migration.');
            }
            return;
        }
        Schema::table('messages', fn (Blueprint $table) => $table->string('subject', 200)->nullable());
    }

    public function down(): void
    {
        if (! $this->priorRecorded()) {
            Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('subject'));
        }
    }
};
