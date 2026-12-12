<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('full_name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('license_no', 50)->nullable();
            $table->date('license_expiry')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->unique(['school_id', 'license_no']);
            $table->index(['school_id']);
        });

        Schema::create('transport_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('registration_no', 30);
            $table->string('model', 100)->nullable();
            $table->integer('capacity')->default(0);
            $table->foreignId('driver_id')->nullable()->constrained('transport_drivers')->onDelete('set null');
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->date('insurance_expiry')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'registration_no']);
            $table->index(['school_id']);
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('route_name', 100);
            $table->string('start_point', 120)->nullable();
            $table->string('end_point', 120)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('transport_vehicles')->onDelete('set null');
            $table->foreignId('driver_id')->nullable()->constrained('transport_drivers')->onDelete('set null');
            $table->decimal('fee_amount', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'route_name']);
            $table->index(['school_id']);
        });

        Schema::create('transport_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('route_id')->constrained('transport_routes')->onDelete('cascade');
            $table->string('stop_name', 120);
            $table->time('pickup_time')->nullable();
            $table->integer('sequence_no')->default(1);
            $table->timestamps();
            $table->index(['school_id']);
            $table->index(['route_id']);
        });

        Schema::create('transport_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('route_id')->constrained('transport_routes')->onDelete('cascade');
            $table->foreignId('stop_id')->nullable()->constrained('transport_stops')->onDelete('set null');
            $table->string('academic_session', 20)->default('');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->unique(['student_id', 'academic_session']);
            $table->index(['school_id']);
            $table->index(['route_id']);
        });

        Schema::create('transport_fuel_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('transport_vehicles')->onDelete('cascade');
            $table->date('fuel_date');
            $table->decimal('liters', 10, 2)->default(0);
            $table->decimal('cost', 10, 2)->default(0);
            $table->integer('odometer')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->index(['school_id']);
            $table->index(['vehicle_id']);
        });

        Schema::create('transport_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('transport_vehicles')->onDelete('cascade');
            $table->date('maintenance_date');
            $table->string('description', 255)->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->enum('status', ['scheduled', 'completed'])->default('completed');
            $table->timestamps();
            $table->index(['school_id']);
            $table->index(['vehicle_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_maintenance');
        Schema::dropIfExists('transport_fuel_records');
        Schema::dropIfExists('transport_allocations');
        Schema::dropIfExists('transport_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('transport_vehicles');
        Schema::dropIfExists('transport_drivers');
    }
};
