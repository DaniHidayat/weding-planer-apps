<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'otp_codes' => [
            [['phone', 'consumed_at', 'id'], 'otp_codes_phone_consumed_id_index'],
        ],
        'timeline_tasks' => [
            [['wedding_id', 'sort_order'], 'timeline_tasks_wedding_sort_index'],
            [['wedding_id', 'end_date'], 'timeline_tasks_wedding_end_date_index'],
        ],
        'savings_entries' => [
            [['wedding_id', 'month'], 'savings_entries_wedding_month_index'],
        ],
        'gift_items' => [
            [['wedding_id', 'category'], 'gift_items_wedding_category_index'],
        ],
        'admin_documents' => [
            [['wedding_id', 'id'], 'admin_documents_wedding_id_index'],
        ],
        'vendors' => [
            [['wedding_id', 'name'], 'vendors_wedding_name_index'],
        ],
        'guests' => [
            [['wedding_id', 'name'], 'guests_wedding_name_index'],
        ],
        'rundown_items' => [
            [['wedding_id', 'sort_order', 'start_time'], 'rundown_items_wedding_order_index'],
        ],
        'playlist_songs' => [
            [['wedding_id', 'sort_order'], 'playlist_songs_wedding_order_index'],
        ],
        'vendor_catalog' => [
            [['city_id', 'is_active', 'status', 'vendor_category_id'], 'vendor_catalog_city_status_index'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            Schema::table($tableName, function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as [$columns, $name]) {
                    $table->index($columns, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $tableName => $indexes) {
            Schema::table($tableName, function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as [, $name]) {
                    $table->dropIndex($name);
                }
            });
        }
    }
};
