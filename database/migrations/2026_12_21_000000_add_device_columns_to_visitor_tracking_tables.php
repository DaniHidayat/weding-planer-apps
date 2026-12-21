<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->string('device_type', 20)->nullable()->after('country');
            $table->string('device_os', 40)->nullable()->after('device_type');
            $table->string('device_browser', 40)->nullable()->after('device_os');
            $table->string('device_brand', 40)->nullable()->after('device_browser');
        });

        Schema::table('visitor_visits', function (Blueprint $table): void {
            $table->string('device_type', 20)->nullable()->after('source');
            $table->string('device_os', 40)->nullable()->after('device_type');
            $table->string('device_browser', 40)->nullable()->after('device_os');
            $table->string('device_brand', 40)->nullable()->after('device_browser');
        });
    }

    public function down(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->dropColumn(['device_type', 'device_os', 'device_browser', 'device_brand']);
        });

        Schema::table('visitor_visits', function (Blueprint $table): void {
            $table->dropColumn(['device_type', 'device_os', 'device_browser', 'device_brand']);
        });
    }
};
