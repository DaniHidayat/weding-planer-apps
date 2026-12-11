<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_visitors', function (Blueprint $table): void {
            $table->date('visitor_date');
            $table->char('visitor_hash', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['visitor_date', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_visitors');
    }
};
