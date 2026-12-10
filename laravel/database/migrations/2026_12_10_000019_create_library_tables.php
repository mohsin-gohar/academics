<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id']);
        });

        Schema::create('library_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
            $table->index(['school_id']);
        });

        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained('library_categories')->onDelete('set null');
            $table->foreignId('author_id')->nullable()->constrained('library_authors')->onDelete('set null');
            $table->string('title', 200);
            $table->string('isbn', 20)->nullable();
            $table->string('publisher', 120)->nullable();
            $table->smallInteger('published_year')->nullable();
            $table->timestamps();
            $table->index(['school_id']);
            $table->index(['isbn']);
        });

        Schema::create('library_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('book_id')->constrained('library_books')->onDelete('cascade');
            $table->string('copy_code', 50);
            $table->enum('status', ['available', 'issued', 'lost', 'damaged'])->default('available');
            $table->timestamps();
            $table->unique(['school_id', 'copy_code']);
            $table->index(['book_id']);
        });

        Schema::create('library_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
            $table->foreignId('copy_id')->constrained('library_copies')->onDelete('cascade');
            $table->foreignId('member_user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('issued_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('issued_at')->useCurrent();
            $table->date('due_date');
            $table->dateTime('returned_at')->nullable();
            $table->enum('status', ['active', 'returned', 'lost'])->default('active');
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->boolean('fine_paid')->default(0);
            $table->timestamps();
            $table->index(['school_id']);
            $table->index(['member_user_id']);
            $table->index(['copy_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_issues');
        Schema::dropIfExists('library_copies');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('library_authors');
        Schema::dropIfExists('library_categories');
    }
};
