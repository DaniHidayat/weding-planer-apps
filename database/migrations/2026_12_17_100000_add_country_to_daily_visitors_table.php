<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->string('country', 80)->nullable()->after('referrer');
        });
    }

    public function down(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->dropColumn('country');
        });
    }
};
