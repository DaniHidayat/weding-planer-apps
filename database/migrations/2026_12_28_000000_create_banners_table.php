<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title', 150);
            $table->string('advertiser_name', 150)->nullable();
            $table->text('description');
            $table->string('image_path');
            $table->string('target_url', 2048)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->foreignUuid('target_city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_ad')->default(false);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
