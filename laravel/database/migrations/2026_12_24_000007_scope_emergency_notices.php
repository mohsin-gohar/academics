<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Old global notices are deliberately left unassigned and invisible
        // until an authorized, reviewed legacy migration maps their school.
        Schema::table('emergency_alerts', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('audience', 20)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->index(['school_id', 'is_active', 'audience', 'effective_date', 'end_date'], 'emergency_school_window_idx');
        });
    }

    public function down(): void
    {
        Schema::table('emergency_alerts', function (Blueprint $table) {
            $table->dropIndex('emergency_school_window_idx');
            $table->dropConstrainedForeignId('school_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['audience', 'revoked_at']);
        });
    }
};
