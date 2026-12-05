<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const ID_TABLES = [
        'users',
        'auth_identities',
        'otp_codes',
        'weddings',
        'wedding_members',
        'budget_scenarios',
        'budget_scenario_items',
        'timeline_tasks',
        'vendors',
        'budget_items',
        'payments',
        'savings_entries',
        'gift_items',
        'admin_documents',
        'guests',
        'rundown_items',
        'playlist_songs',
        'gift_item_templates',
        'app_settings',
        'cities',
        'vendor_categories',
        'vendor_catalog',
    ];

    private const REFERENCES = [
        ['auth_identities', 'user_id', 'users', false, 'cascade', true],
        ['sessions', 'user_id', 'users', true, null, false],
        ['weddings', 'owner_id', 'users', false, 'cascade', true],
        ['weddings', 'venue_city_id', 'cities', true, 'set null', true],
        ['wedding_members', 'wedding_id', 'weddings', false, 'cascade', true],
        ['wedding_members', 'user_id', 'users', false, 'cascade', true],
        ['budget_scenario_items', 'scenario_id', 'budget_scenarios', false, 'cascade', true],
        ['timeline_tasks', 'wedding_id', 'weddings', false, 'cascade', true],
        ['vendors', 'wedding_id', 'weddings', false, 'cascade', true],
        ['budget_items', 'wedding_id', 'weddings', false, 'cascade', true],
        ['budget_items', 'vendor_id', 'vendors', true, 'set null', true],
        ['payments', 'budget_item_id', 'budget_items', false, 'cascade', true],
        ['savings_entries', 'wedding_id', 'weddings', false, 'cascade', true],
        ['gift_items', 'wedding_id', 'weddings', false, 'cascade', true],
        ['admin_documents', 'wedding_id', 'weddings', false, 'cascade', true],
        ['guests', 'wedding_id', 'weddings', false, 'cascade', true],
        ['rundown_items', 'wedding_id', 'weddings', false, 'cascade', true],
        ['playlist_songs', 'wedding_id', 'weddings', false, 'cascade', true],
        ['vendor_catalog', 'city_id', 'cities', false, 'restrict', true],
        ['vendor_catalog', 'vendor_category_id', 'vendor_categories', false, 'restrict', true],
    ];

    private const INDEXES = [
        ['sessions', ['user_id'], false],
        ['auth_identities', ['user_id', 'provider'], false],
        ['weddings', ['owner_id'], true],
        ['wedding_members', ['wedding_id', 'user_id'], true],
        ['wedding_members', ['user_id', 'role'], false],
        ['budget_scenario_items', ['scenario_id', 'sort_order'], false],
        ['timeline_tasks', ['wedding_id', 'status'], false],
        ['vendors', ['wedding_id', 'status'], false],
        ['budget_items', ['wedding_id', 'event'], false],
        ['payments', ['budget_item_id', 'paid_at'], false],
        ['savings_entries', ['wedding_id', 'owner_side', 'month'], false],
        ['gift_items', ['wedding_id', 'status'], false],
        ['admin_documents', ['wedding_id', 'status'], false],
        ['guests', ['wedding_id', 'side', 'category'], false],
        ['rundown_items', ['wedding_id', 'event_type', 'sort_order'], false],
        ['playlist_songs', ['wedding_id', 'moment', 'sort_order'], false],
        ['vendor_catalog', ['city_id', 'vendor_category_id', 'is_active'], false],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Mengubah ID aplikasi ke UUID membutuhkan MySQL.');
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $this->addUuidColumns();
            $this->populateUuidColumns();
            $this->dropForeignKeys();
            $this->dropIndexes();
            $this->replaceIntegerColumns();
            $this->restoreIndexesAndPrimaryKeys();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->restoreForeignKeys();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        throw new LogicException('Konversi ID UUID tidak dapat dibatalkan otomatis. Pulihkan backup database sebelum migrasi ini.');
    }

    private function addUuidColumns(): void
    {
        foreach (self::ID_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('uuid_id')->nullable();
            });
        }

        foreach (self::REFERENCES as [$tableName, $column]) {
            $shadowColumn = 'uuid_'.$column;
            Schema::table($tableName, function (Blueprint $table) use ($shadowColumn): void {
                $table->uuid($shadowColumn)->nullable();
            });
        }
    }

    private function populateUuidColumns(): void
    {
        foreach (self::ID_TABLES as $tableName) {
            DB::table($tableName)->select('id')->orderBy('id')->chunkById(500, function ($rows) use ($tableName): void {
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update([
                        'uuid_id' => (string) Str::uuid(),
                    ]);
                }
            });
        }

        foreach (self::REFERENCES as [$tableName, $column, $parentTable]) {
            $shadowColumn = 'uuid_'.$column;
            DB::table($tableName.' as source')
                ->join($parentTable.' as parent', 'parent.id', '=', 'source.'.$column)
                ->update([
                    'source.'.$shadowColumn => DB::raw('parent.uuid_id'),
                ]);
        }
    }

    private function dropForeignKeys(): void
    {
        foreach (self::REFERENCES as [$tableName, $column, $parentTable, $nullable, $onDelete, $hasConstraint]) {
            if (! $hasConstraint) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column): void {
                $table->dropForeign([$column]);
            });
        }
    }

    private function dropIndexes(): void
    {
        foreach (self::INDEXES as [$tableName, $columns, $unique]) {
            Schema::table($tableName, function (Blueprint $table) use ($columns, $unique): void {
                if ($unique) {
                    $table->dropUnique($columns);
                } else {
                    $table->dropIndex($columns);
                }
            });
        }
    }

    private function replaceIntegerColumns(): void
    {
        foreach (self::ID_TABLES as $tableName) {
            DB::statement("ALTER TABLE `{$tableName}` MODIFY `id` BIGINT UNSIGNED NOT NULL");
            $columns = ['id'];
            foreach (self::REFERENCES as [$referenceTable, $column]) {
                if ($referenceTable === $tableName) {
                    $columns[] = $column;
                }
            }

            Schema::table($tableName, function (Blueprint $table) use ($columns): void {
                $table->dropPrimary();
                $table->dropColumn($columns);
            });
        }

        Schema::table('sessions', function (Blueprint $table): void {
            $table->dropColumn('user_id');
        });

        foreach (self::ID_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->renameColumn('uuid_id', 'id');
            });

            foreach (self::REFERENCES as [$referenceTable, $column]) {
                if ($referenceTable === $tableName) {
                    Schema::table($tableName, function (Blueprint $table) use ($column): void {
                        $table->renameColumn('uuid_'.$column, $column);
                    });
                }
            }
        }

        Schema::table('sessions', function (Blueprint $table): void {
            $table->renameColumn('uuid_user_id', 'user_id');
        });

        foreach (self::REFERENCES as [$tableName, $column, $parentTable, $nullable]) {
            Schema::table($tableName, function (Blueprint $table) use ($column, $nullable): void {
                $table->uuid($column)->nullable($nullable)->change();
            });
        }
    }

    private function restoreIndexesAndPrimaryKeys(): void
    {
        foreach (self::ID_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->primary('id');
            });
        }

        foreach (self::INDEXES as [$tableName, $columns, $unique]) {
            Schema::table($tableName, function (Blueprint $table) use ($columns, $unique): void {
                if ($unique) {
                    $table->unique($columns);
                } else {
                    $table->index($columns);
                }
            });
        }
    }

    private function restoreForeignKeys(): void
    {
        foreach (self::REFERENCES as [$tableName, $column, $parentTable, $nullable, $onDelete, $hasConstraint]) {
            if (! $hasConstraint) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column, $parentTable, $onDelete): void {
                $table->foreign($column)
                    ->references('id')
                    ->on($parentTable)
                    ->onDelete($onDelete);
            });
        }
    }
};
