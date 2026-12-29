<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('campus_career_settings',function(Blueprint $t){$t->id();$t->foreignId('school_id')->unique()->constrained('schools')->cascadeOnDelete();$t->boolean('enabled')->default(false);$t->timestamps();});
        Schema::create('career_profiles',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
            $t->string('headline',150);$t->text('skills');$t->text('education');$t->text('projects')->nullable();$t->text('experience')->nullable();$t->timestamps();
        });
        Schema::create('career_opportunities',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title',150);$t->string('organization',150);$t->string('location',150)->nullable();$t->text('description');$t->date('deadline');$t->string('status',20)->default('open');$t->timestamps();
            $t->index(['school_id','status','deadline']);
        });
        Schema::create('career_applications',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('opportunity_id')->constrained('career_opportunities')->cascadeOnDelete();$t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->json('profile_snapshot');$t->text('cover_note')->nullable();$t->string('status',20)->default('submitted');$t->timestamps();
            $t->unique(['opportunity_id','student_id']);$t->index(['school_id','student_id','status']);
        });
    }
    public function down():void{Schema::dropIfExists('career_applications');Schema::dropIfExists('career_opportunities');Schema::dropIfExists('career_profiles');Schema::dropIfExists('campus_career_settings');}
};
