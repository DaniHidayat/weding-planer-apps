<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->string('source', 80)->nullable()->after('visitor_hash');
            $table->string('referrer', 255)->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('daily_visitors', function (Blueprint $table): void {
            $table->dropColumn(['source', 'referrer']);
        });
    }
};
