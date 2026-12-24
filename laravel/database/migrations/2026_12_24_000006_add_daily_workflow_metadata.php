<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->index(['school_id', 'user_id', 'status', 'start_date', 'end_date'], 'leave_scope_dates_idx');
        });
        Schema::table('timetables', function (Blueprint $table) {
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->index(['school_id', 'status', 'day_of_week'], 'timetable_scope_day_idx');
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropIndex('timetable_scope_day_idx');
            $table->dropColumn(['effective_from', 'effective_until']);
        });
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('leave_scope_dates_idx');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn('decided_at');
        });
    }
};
