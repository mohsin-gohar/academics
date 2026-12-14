<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wave 1 repair:
     *  - Adds `must_change_password`, which ResetPasswordController writes on
     *    every completed reset. Before this migration the column did not exist,
     *    so every successful password reset failed with SQLSTATE[42S22] after
     *    the token was consumed.
     *  - Gives `session_version` a non-null default of '0' and backfills
     *    existing rows, so `increment('session_version')` (and the equivalent
     *    forceFill) actually produces a new version instead of NULL + 1 = NULL.
     *
     * Safe on fresh databases (migration chain) and existing databases
     * (ALTER + backfill are additive; no data is dropped).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('session_version', 20)->default('0')->change();
        });

        // Existing users start at version 0 so the first reset bumps to 1.
        DB::table('users')->whereNull('session_version')->update(['session_version' => '0']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'must_change_password')) {
                $table->dropColumn('must_change_password');
            }

            $table->string('session_version', 20)->nullable()->change();
        });
    }
};
