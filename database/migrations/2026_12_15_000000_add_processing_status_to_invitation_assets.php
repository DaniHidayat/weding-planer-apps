<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitation_assets', function (Blueprint $table) {
            $table->string('processing_status', 20)->default('ready')->after('bytes');
        });
    }

    public function down(): void
    {
        Schema::table('invitation_assets', function (Blueprint $table) {
            $table->dropColumn('processing_status');
        });
    }
};
