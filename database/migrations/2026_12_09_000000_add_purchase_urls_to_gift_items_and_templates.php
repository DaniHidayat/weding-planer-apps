<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gift_items', function (Blueprint $table): void {
            $table->json('purchase_urls')->nullable();
        });

        Schema::table('gift_item_templates', function (Blueprint $table): void {
            $table->json('purchase_urls')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gift_item_templates', function (Blueprint $table): void {
            $table->dropColumn('purchase_urls');
        });

        Schema::table('gift_items', function (Blueprint $table): void {
            $table->dropColumn('purchase_urls');
        });
    }
};
