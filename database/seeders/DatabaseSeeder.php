<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            BudgetScenarioSeeder::class,
            GiftItemTemplateSeeder::class,
            CityCoordinateSeeder::class,
            VendorCategorySeeder::class,
            InvitationTemplateSeeder::class,
        ]);
    }
}
