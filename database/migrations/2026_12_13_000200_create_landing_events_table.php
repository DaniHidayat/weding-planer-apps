<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_events', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 40);
            $table->string('label', 40)->nullable();
            $table->char('visitor_hash', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['name', 'created_at']);
            $table->index('visitor_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_events');
    }
};
