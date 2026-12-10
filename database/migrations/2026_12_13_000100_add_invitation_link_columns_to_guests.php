<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->char('invite_token', 32)->nullable()->unique()->after('note');
            $table->timestamp('invite_sent_at')->nullable()->after('invite_token');
            $table->timestamp('invite_opened_at')->nullable()->after('invite_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropUnique(['invite_token']);
            $table->dropColumn(['invite_token', 'invite_sent_at', 'invite_opened_at']);
        });
    }
};
