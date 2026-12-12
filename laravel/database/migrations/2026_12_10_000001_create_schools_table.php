<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('school_name', 150);
            $table->string('school_code', 20)->unique();
            $table->string('subdomain', 50)->nullable()->unique();
            $table->string('school_email', 150)->unique();
            $table->string('school_phone', 20)->nullable();
            $table->text('school_address')->nullable();
            $table->string('owner_name', 100);
            $table->enum('status', ['active', 'trial', 'suspended', 'disabled'])->default('trial');
            $table->enum('plan', ['basic', 'pro', 'enterprise'])->default('basic');
            $table->string('subscription_plan', 20)->nullable();
            $table->dateTime('trial_ends_at')->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamps();

            $table->index(['status']);
            $table->index(['is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
