<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table): void {
            $table->foreignUuid('pro_order_id')->nullable()->constrained('pro_orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table): void {
            $table->dropForeign(['pro_order_id']);
            $table->dropColumn('pro_order_id');
        });
    }
};
