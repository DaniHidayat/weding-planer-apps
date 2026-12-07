<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_categories', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->json('field_schema')->nullable();
        });

        Schema::table('vendor_catalog', function (Blueprint $table): void {
            $table->string('tagline', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('address')->nullable();
            $table->unsignedBigInteger('price_min')->nullable();
            $table->unsignedBigInteger('price_max')->nullable();
            $table->string('price_unit', 30)->nullable();
            $table->string('whatsapp', 24)->nullable();
            $table->string('email')->nullable();
            $table->string('instagram')->nullable();
            $table->string('video_url', 2048)->nullable();
            $table->json('attributes')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('published');
        });

        DB::table('vendor_catalog')
            ->where('is_active', false)
            ->update(['status' => 'draft']);
    }

    public function down(): void
    {
        Schema::table('vendor_catalog', function (Blueprint $table): void {
            $table->dropColumn([
                'tagline',
                'description',
                'address',
                'price_min',
                'price_max',
                'price_unit',
                'whatsapp',
                'email',
                'instagram',
                'video_url',
                'attributes',
                'is_verified',
                'is_featured',
                'status',
            ]);
        });

        Schema::table('vendor_categories', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'sort_order', 'field_schema']);
        });
    }
};
