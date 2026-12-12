<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'motto')) {
                $table->string('motto', 255)->nullable()->after('school_address');
            }
            if (! Schema::hasColumn('schools', 'website')) {
                $table->string('website', 255)->nullable()->after('motto');
            }
            if (! Schema::hasColumn('schools', 'primary_color')) {
                $table->string('primary_color', 12)->default('#14243B')->after('website');
            }
            if (! Schema::hasColumn('schools', 'secondary_color')) {
                $table->string('secondary_color', 12)->default('#168F8A')->after('primary_color');
            }
        });

        if (! Schema::hasTable('school_settings')) {
            Schema::create('school_settings', function (Blueprint $table) {
                $table->foreignId('school_id')->primary()->constrained('schools')->onDelete('cascade');
                $table->string('public_page_title', 200)->nullable();
                $table->text('public_page_description')->nullable();
                $table->boolean('allow_parent_auto_login')->default(true);
                $table->unsignedInteger('session_timeout_minutes')->default(30);
                $table->string('primary_color', 12)->default('#14243B');
                $table->string('secondary_color', 12)->default('#168F8A');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_subscriptions')) {
            Schema::create('school_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->string('plan', 30)->default('basic');
                $table->decimal('price', 10, 2)->default(0);
                $table->string('billing_cycle', 20)->default('monthly');
                $table->dateTime('started_at')->nullable();
                $table->dateTime('expires_at')->nullable();
                $table->string('status', 30)->default('active');
                $table->string('payment_method', 50)->nullable();
                $table->string('transaction_id', 100)->nullable();
                $table->timestamps();
                $table->index(['school_id', 'status']);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->date('expense_date');
                $table->string('category', 80)->nullable();
                $table->string('payment_method', 40)->nullable();
                $table->string('reference', 100)->nullable();
                $table->string('receipt_path', 255)->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected', 'paid'])->default('pending');
                $table->timestamps();
                $table->index(['school_id', 'status']);
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->nullable()->constrained('schools')->onDelete('set null');
                $table->string('name', 100);
                $table->string('email', 150);
                $table->string('subject', 200);
                $table->text('message');
                $table->string('ip_address', 45)->nullable();
                $table->string('status', 30)->default('new');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('school_subscriptions');
        Schema::dropIfExists('school_settings');
    }
};
