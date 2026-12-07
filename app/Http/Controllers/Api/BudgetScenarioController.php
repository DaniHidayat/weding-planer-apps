<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\GiftItemTemplate;
use App\Models\Wedding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BudgetScenarioController extends Controller
{
    public function index(): JsonResponse
    {
        $scenarios = DB::table('budget_scenarios')->orderBy('amount')->get();
        $scenarioItems = DB::table('budget_scenario_items')
            ->whereIn('scenario_id', $scenarios->pluck('id'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('scenario_id');
        $scenarios = $scenarios
            ->map(function (object $scenario) use ($scenarioItems): array {
                return [
                    'id' => $scenario->id,
                    'amount' => (int) $scenario->amount,
                    'name' => $scenario->name,
                    'items' => $scenarioItems->get($scenario->id, collect())
                        ->map(fn (object $item): array => [
                            'id' => $item->id,
                            'label' => $item->label,
                            'amount' => (int) $item->amount,
                            'sort_order' => (int) $item->sort_order,
                        ]),
                ];
            });

        return response()->json([
            'data' => $scenarios,
            'meta' => ['total' => $scenarios->count()],
            'summary' => null,
        ]);
    }

    public function show(string $scenario): JsonResponse
    {
        $record = DB::table('budget_scenarios')->where('id', $scenario)->first();
        abort_if(! $record, 404);

        return response()->json([
            'data' => [
                'id' => $record->id,
                'amount' => (int) $record->amount,
                'name' => $record->name,
                'items' => DB::table('budget_scenario_items')->where('scenario_id', $scenario)->orderBy('sort_order')->get(),
            ],
        ]);
    }

    public function apply(Request $request, string $scenario): JsonResponse|RedirectResponse
    {
        $record = DB::table('budget_scenarios')->where('id', $scenario)->first();
        abort_if(! $record, 404);
        $wedding = $request->user()->currentWedding();
        abort_unless($wedding instanceof Wedding, 409);

        $items = DB::table('budget_scenario_items')
            ->where('scenario_id', $scenario)
            ->orderBy('sort_order')
            ->get();

        if ((int) $items->sum('amount') !== (int) $record->amount) {
            return response()->json(['message' => 'Total template skenario tidak valid.'], 409);
        }

        $weddingId = $wedding->id;
        $result = DB::transaction(function () use ($items, $record, $weddingId): array {
            $wedding = Wedding::query()->lockForUpdate()->findOrFail($weddingId);
            BudgetItem::query()->delete();

            $budgetItems = $items->map(function (object $item): BudgetItem {
                $isMahar = str_contains(mb_strtolower($item->label), 'mahar');

                return BudgetItem::create([
                    'event' => $isMahar ? 'akad' : 'resepsi',
                    'category' => $item->label,
                    'name' => $item->label,
                    'amount_due' => $item->amount,
                ]);
            })->all();

            $giftsSeeded = false;
            if (! $wedding->gift_template_applied_at) {
                $templates = GiftItemTemplate::query()->orderBy('sort_order')->get();
                abort_if($templates->isEmpty(), 503, 'Master data template seserahan belum tersedia. Jalankan seeder template seserahan.');

                $now = now();
                GiftItem::insert($templates->map(fn (object $template): array => [
                    'id' => (string) Str::uuid(),
                    'wedding_id' => $wedding->id,
                    'name' => $template->name,
                    'purchase_url' => $template->purchaseLinks()[0] ?? null,
                    'purchase_urls' => json_encode($template->purchaseLinks(), JSON_THROW_ON_ERROR),
                    'price' => (int) $template->price,
                    'category' => $template->category,
                    'status' => 'todo',
                    'note' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());

                $wedding->update(['gift_template_applied_at' => $now]);
                $giftsSeeded = true;
            }

            $wedding->update(['total_budget' => $record->amount]);

            return ['budget_items' => $budgetItems, 'gifts_seeded' => $giftsSeeded];
        });
        $created = $result['budget_items'];

        if (! $request->expectsJson()) {
            $message = 'Skenario '.$record->name.' berhasil diterapkan.';
            if ($result['gifts_seeded']) {
                $message .= ' Template seserahan ditambahkan ke daftar.';
            }

            return redirect()->route('planner.budget')->with('status', $message);
        }

        return response()->json([
            'data' => $created,
            'summary' => ['amount_due' => (int) $record->amount, 'total_paid' => 0, 'remaining' => (int) $record->amount],
        ], 201);
    }
}
