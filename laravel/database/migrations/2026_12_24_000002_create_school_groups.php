<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 40)->unique();
            $table->timestamps();
        });

        // Every existing school is still a separate tenant. Group links never
        // alter school_id, billing, authentication or record ownership.
        Schema::create('school_group_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('school_group_managers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_group_id', 'user_id'], 'uq_school_group_manager');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_group_managers');
        Schema::dropIfExists('school_group_branches');
        Schema::dropIfExists('school_groups');
    }
};
