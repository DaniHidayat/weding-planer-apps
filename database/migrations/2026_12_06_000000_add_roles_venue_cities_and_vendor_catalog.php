<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('customer')->after('password');
            $table->boolean('must_change_password')->default(false)->after('role');
        });

        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        Schema::create('vendor_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::table('weddings', function (Blueprint $table): void {
            $table->foreignId('venue_city_id')->nullable()->after('wedding_date')->constrained('cities')->nullOnDelete();
        });

        Schema::table('vendors', function (Blueprint $table): void {
            $table->string('website_url', 2048)->nullable()->after('pic');
        });

        Schema::create('vendor_catalog', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 24)->nullable();
            $table->string('pic')->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['city_id', 'vendor_category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_catalog');
        Schema::table('vendors', function (Blueprint $table): void {
            $table->dropColumn('website_url');
        });
        Schema::table('weddings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('venue_city_id');
        });
        Schema::dropIfExists('vendor_categories');
        Schema::dropIfExists('cities');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'must_change_password']);
        });
    }
};
