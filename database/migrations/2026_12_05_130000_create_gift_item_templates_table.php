<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_item_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('purchase_url', 2048)->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->string('category', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['category', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_item_templates');
    }
};
