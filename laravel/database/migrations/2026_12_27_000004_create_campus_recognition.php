<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('recognition_settings',function(Blueprint $t){$t->id();$t->foreignId('school_id')->unique()->constrained('schools')->cascadeOnDelete();$t->boolean('enabled')->default(false);$t->boolean('private_league_enabled')->default(false);$t->timestamps();});
        Schema::create('recognition_badges',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name',100);$t->string('kind',20);$t->text('criteria');$t->unsignedInteger('points');$t->boolean('is_active')->default(true);$t->timestamps();
            $t->unique(['school_id','name']);$t->index(['school_id','is_active']);
        });
        Schema::create('recognition_awards',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('badge_id')->constrained('recognition_badges')->restrictOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();$t->foreignId('awarded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('period_start');$t->unsignedInteger('points');$t->string('badge_name',100);$t->string('kind',20);$t->dateTime('revoked_at')->nullable();$t->timestamps();
            $t->unique(['badge_id','student_id','period_start']);$t->index(['school_id','period_start','student_id']);
        });
    }
    public function down():void {Schema::dropIfExists('recognition_awards');Schema::dropIfExists('recognition_badges');Schema::dropIfExists('recognition_settings');}
};
