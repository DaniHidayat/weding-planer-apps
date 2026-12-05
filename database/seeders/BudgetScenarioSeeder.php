<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BudgetScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $labels = [
            'Administrasi & KUA',
            'Mahar dan cincin',
            'Catering',
            'Busana',
            'Dekorasi',
            'Undangan & souvenir',
            'Fotografi',
            'Rias pengantin',
            'Venue',
            'Dana cadangan',
        ];
        $weights = [350, 950, 2500, 450, 1600, 350, 800, 900, 1700, 400];

        foreach ([10000000, 20000000, 30000000, 50000000, 75000000, 100000000] as $amount) {
            $scenario = DB::table('budget_scenarios')->where('amount', $amount)->first();
            if ($scenario) {
                continue;
            }
            $scenarioId = (string) Str::uuid();
            DB::table('budget_scenarios')->insert([
                'id' => $scenarioId,
                'amount' => $amount,
                'name' => 'Skenario Rp'.number_format($amount, 0, ',', '.'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $allocations = [];
            foreach ($labels as $index => $label) {
                $allocations[] = (int) (floor(($amount * $weights[$index] / 10000) / 1000) * 1000);
            }

            if ($amount === 10000000) {
                $allocations[3] = 250000;
                $allocations[7] = 0;
                $allocations[8] = 0;
            }
            $allocations[9] += $amount - array_sum($allocations);

            foreach ($labels as $index => $label) {
                DB::table('budget_scenario_items')->insert([
                    'id' => (string) Str::uuid(),
                    'scenario_id' => $scenarioId,
                    'label' => $label,
                    'amount' => $allocations[$index],
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (array_sum($allocations) !== $amount) {
                throw new \LogicException("Budget scenario {$amount} does not match its total.");
            }
        }
    }
}
