<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Services\BudgetCalculator;
use App\Services\SavingsCalculator;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(BudgetCalculator $budgetCalculator, SavingsCalculator $savingsCalculator): JsonResponse
    {
        $wedding = request()->user()->currentWedding();
        abort_unless($wedding, 409);

        $items = BudgetItem::query()->with('payments')->get();
        $budget = $budgetCalculator->summarize($items, (int) $wedding->total_budget);
        $savings = $savingsCalculator->summarize(
            SavingsEntry::query()->get(),
            (int) $wedding->savings_target,
            $wedding->wedding_date,
        );
        $tasks = TimelineTask::query()->where('status', '!=', 'done')->orderBy('end_date')->limit(5)->get();
        $upcomingBills = $items->filter(fn (BudgetItem $item): bool => $item->due_date && $item->due_date->isFuture())
            ->sortBy('due_date')
            ->take(5)
            ->map(fn (BudgetItem $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'due_date' => $item->due_date->toDateString(),
                'remaining' => (int) $item->amount_due - (int) $item->payments->sum('amount'),
            ])
            ->values();

        return response()->json([
            'data' => [
                'wedding' => $wedding,
                'countdown_days' => $wedding->wedding_date
                    ? (int) now()->startOfDay()->diffInDays($wedding->wedding_date, false)
                    : null,
                'timeline' => [
                    'total' => TimelineTask::query()->count(),
                    'done' => TimelineTask::query()->where('status', 'done')->count(),
                ],
                'budget' => $budget,
                'savings' => $savings,
                'gifts' => [
                    'total' => GiftItem::query()->count(),
                    'done' => GiftItem::query()->where('status', 'done')->count(),
                    'estimate' => (int) GiftItem::query()->sum('price'),
                    'purchased' => (int) GiftItem::query()->where('status', 'done')->sum('price'),
                ],
                'documents' => [
                    'total' => AdminDocument::query()->count(),
                    'done' => AdminDocument::query()->where('status', 'done')->count(),
                ],
                'next_tasks' => $tasks,
                'upcoming_bills' => $upcomingBills,
            ],
            'meta' => [],
            'summary' => $budget,
        ]);
    }
}
