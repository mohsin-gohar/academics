<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->string('category', 60);
            $table->string('location', 100)->nullable();
            $table->date('acquired_on')->nullable();
            $table->string('status', 20)->default('in_service');
            $table->timestamps();
            $table->unique(['school_id','code']);
            $table->index(['school_id','status']);
        });
        Schema::create('school_asset_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('school_asset_id')->constrained('school_assets')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('issue', 200);
            $table->date('scheduled_on')->nullable();
            $table->string('status', 20)->default('open');
            $table->text('resolution')->nullable();
            $table->date('closed_on')->nullable();
            $table->timestamps();
            $table->index(['school_id','status']);
            $table->index(['school_asset_id','status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_asset_maintenance');
        Schema::dropIfExists('school_assets');
    }
};
