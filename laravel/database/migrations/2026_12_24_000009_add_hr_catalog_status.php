<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['departments', 'designations'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
                $table->index(['school_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        foreach (['designations', 'departments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['school_id', 'is_active']);
                $table->dropColumn('is_active');
            });
        }
    }
};
