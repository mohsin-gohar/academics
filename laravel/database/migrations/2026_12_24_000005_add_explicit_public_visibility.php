<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Existing internal notices and calendar entries require explicit review before public publication.
        Schema::table('announcements', fn(Blueprint $table) => $table->boolean('is_public')->default(false));
        Schema::table('school_events', fn(Blueprint $table) => $table->boolean('is_public')->default(false));
    }
    public function down(): void
    {
        Schema::table('school_events', fn(Blueprint $table) => $table->dropColumn('is_public'));
        Schema::table('announcements', fn(Blueprint $table) => $table->dropColumn('is_public'));
    }
};
