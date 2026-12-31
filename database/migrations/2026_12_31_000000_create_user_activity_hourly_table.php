<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_activity_hourly', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('activity_date');
            $table->unsignedTinyInteger('activity_hour');
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'activity_date', 'activity_hour']);
            $table->index(['activity_date', 'activity_hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_hourly');
    }
};
