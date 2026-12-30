<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table): void {
            $table->timestamp('pro_activated_at')->nullable();
            $table->foreignUuid('pro_activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('pro_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table): void {
            $table->dropForeign(['pro_activated_by']);
            $table->dropColumn(['pro_activated_at', 'pro_activated_by', 'pro_note']);
        });
    }
};
