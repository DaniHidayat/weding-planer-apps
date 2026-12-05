<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('provider_uid', 190);
            $table->timestamps();
            $table->unique(['provider', 'provider_uid']);
            $table->index(['user_id', 'provider']);
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 16)->index();
            $table->string('code_hash');
            $table->timestamp('expires_at')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('weddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('groom_name');
            $table->string('bride_name');
            $table->date('wedding_date')->nullable();
            $table->unsignedBigInteger('total_budget')->default(0);
            $table->unsignedBigInteger('savings_target')->default(0);
            $table->date('timeline_start_date')->nullable();
            $table->timestamps();
            $table->unique('owner_id');
        });

        Schema::create('wedding_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('owner');
            $table->timestamps();
            $table->unique(['wedding_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('budget_scenarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('amount')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('budget_scenario_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained('budget_scenarios')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['scenario_id', 'sort_order']);
        });

        Schema::create('timeline_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('todo');
            $table->string('assignee', 20)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['wedding_id', 'status']);
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('category', 60);
            $table->string('name');
            $table->string('phone', 24)->nullable();
            $table->string('pic')->nullable();
            $table->string('status', 20)->default('candidate');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['wedding_id', 'status']);
        });

        Schema::create('budget_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('event', 40);
            $table->string('category', 80);
            $table->string('name');
            $table->unsignedBigInteger('amount_due');
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['wedding_id', 'event']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_item_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('amount');
            $table->date('paid_at');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['budget_item_id', 'paid_at']);
        });

        Schema::create('savings_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('owner_side', 20);
            $table->date('month');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->index(['wedding_id', 'owner_side', 'month']);
        });

        Schema::create('gift_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('purchase_url', 2048)->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->string('category', 80);
            $table->string('status', 20)->default('todo');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['wedding_id', 'status']);
        });

        Schema::create('admin_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 20)->default('todo');
            $table->unsignedBigInteger('amount')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['wedding_id', 'status']);
        });

        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('side', 20);
            $table->string('category', 40);
            $table->string('phone', 24)->nullable();
            $table->unsignedSmallInteger('pax')->default(1);
            $table->string('rsvp_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['wedding_id', 'side', 'category']);
        });

        Schema::create('rundown_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 30);
            $table->unsignedInteger('sort_order')->default(0);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('title');
            $table->string('pic')->nullable();
            $table->text('description')->nullable();
            $table->json('highlights')->nullable();
            $table->boolean('is_done')->default(false);
            $table->timestamps();
            $table->index(['wedding_id', 'event_type', 'sort_order']);
        });

        Schema::create('playlist_songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('artist');
            $table->string('moment', 30);
            $table->string('url', 2048)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['wedding_id', 'moment', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playlist_songs');
        Schema::dropIfExists('rundown_items');
        Schema::dropIfExists('guests');
        Schema::dropIfExists('admin_documents');
        Schema::dropIfExists('gift_items');
        Schema::dropIfExists('savings_entries');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('timeline_tasks');
        Schema::dropIfExists('budget_scenario_items');
        Schema::dropIfExists('budget_scenarios');
        Schema::dropIfExists('wedding_members');
        Schema::dropIfExists('weddings');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('auth_identities');
    }
};
