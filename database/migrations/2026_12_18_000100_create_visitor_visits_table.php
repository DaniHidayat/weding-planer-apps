<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_visits', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('visited_at');
            $table->date('visitor_date');
            $table->char('visitor_hash', 64);
            $table->string('source', 80)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['visitor_date', 'visited_at']);
            $table->index(['visited_at', 'visitor_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_visits');
    }
};
