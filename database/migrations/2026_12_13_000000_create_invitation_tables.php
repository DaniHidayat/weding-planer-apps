<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('tagline', 160)->nullable();
            $table->string('culture', 80)->nullable();
            $table->json('tags')->nullable();
            $table->json('manifest');
            $table->string('preview_path', 2048)->nullable();
            $table->unsignedInteger('price_idr')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('version')->default(1);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('wedding_id');
            $table->uuid('template_id');
            $table->string('slug', 40)->unique();
            $table->string('status', 20)->default('draft');
            $table->json('content')->nullable();
            $table->json('theme_overrides')->nullable();
            $table->json('section_config')->nullable();
            $table->json('settings')->nullable();
            $table->json('music')->nullable();
            $table->json('published_snapshot')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('unpublished_at')->nullable();
            $table->string('plan', 20)->default('free');
            $table->timestamp('expires_at')->nullable();
            $table->uuid('og_asset_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('wedding_id')->references('id')->on('weddings')->cascadeOnDelete();
            $table->foreign('template_id')->references('id')->on('invitation_templates')->restrictOnDelete();
            $table->index(['wedding_id', 'status']);
            $table->index('og_asset_id');
        });

        Schema::create('invitation_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('invitation_id');
            $table->uuid('wedding_id');
            $table->string('kind', 20);
            $table->string('path_base', 2048);
            $table->json('variants');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('bytes')->nullable();
            $table->decimal('focal_x', 4, 3)->default(0.5);
            $table->decimal('focal_y', 4, 3)->default(0.5);
            $table->string('alt_text', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
            $table->foreign('wedding_id')->references('id')->on('weddings')->cascadeOnDelete();
            $table->index(['invitation_id', 'kind', 'sort_order']);
            $table->index('wedding_id');
        });

        Schema::create('invitation_rsvps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('invitation_id');
            $table->uuid('wedding_id');
            $table->uuid('guest_id')->nullable();
            $table->string('name', 80);
            $table->string('status', 20);
            $table->unsignedTinyInteger('pax')->default(1);
            $table->string('message', 300)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
            $table->foreign('wedding_id')->references('id')->on('weddings')->cascadeOnDelete();
            $table->foreign('guest_id')->references('id')->on('guests')->nullOnDelete();
            $table->unique(['invitation_id', 'guest_id']);
            $table->index(['invitation_id', 'status']);
        });

        Schema::create('invitation_wishes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('invitation_id');
            $table->uuid('wedding_id');
            $table->uuid('guest_id')->nullable();
            $table->string('name', 60);
            $table->string('message', 300);
            $table->string('status', 20)->default('visible');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
            $table->foreign('wedding_id')->references('id')->on('weddings')->cascadeOnDelete();
            $table->foreign('guest_id')->references('id')->on('guests')->nullOnDelete();
            $table->index(['invitation_id', 'status', 'created_at']);
        });

        Schema::create('invitation_daily_stats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('invitation_id');
            $table->uuid('wedding_id');
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('unique_views')->default(0);
            $table->timestamps();

            $table->foreign('invitation_id')->references('id')->on('invitations')->cascadeOnDelete();
            $table->foreign('wedding_id')->references('id')->on('weddings')->cascadeOnDelete();
            $table->unique(['invitation_id', 'date']);
        });

        Schema::create('invitation_music_tracks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 160);
            $table->string('artist', 160);
            $table->string('mood', 60)->nullable();
            $table->string('file_path', 2048);
            $table->unsignedInteger('duration')->nullable();
            $table->text('license_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_music_tracks');
        Schema::dropIfExists('invitation_daily_stats');
        Schema::dropIfExists('invitation_wishes');
        Schema::dropIfExists('invitation_rsvps');
        Schema::dropIfExists('invitation_assets');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('invitation_templates');
    }
};
