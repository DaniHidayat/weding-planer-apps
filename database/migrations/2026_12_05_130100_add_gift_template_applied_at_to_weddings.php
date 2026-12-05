<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->timestamp('gift_template_applied_at')->nullable();
        });

        DB::table('weddings')
            ->whereIn('id', DB::table('gift_items')->select('wedding_id'))
            ->update(['gift_template_applied_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('gift_template_applied_at');
        });
    }
};
