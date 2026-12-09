<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wedding_organizer_inquiries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('brand_name', 160);
            $table->string('email', 254);
            $table->string('whatsapp', 32);
            $table->unsignedInteger('clients_per_month')->nullable();
            $table->timestamp('consented_at');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_organizer_inquiries');
    }
};
