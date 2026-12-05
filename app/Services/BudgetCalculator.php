<?php

namespace App\Services;

use App\Models\BudgetItem;
use Illuminate\Support\Collection;

class BudgetCalculator
{
    public function summarize(Collection $items, int $targetBudget = 0): array
    {
        $amountDue = (int) $items->sum('amount_due');
        $totalPaid = (int) $items->sum(
            fn (BudgetItem $item): int => (int) $item->payments->sum('amount'),
        );
        $remaining = $amountDue - $totalPaid;

        return [
            'amount_due' => $amountDue,
            'total_paid' => $totalPaid,
            'remaining' => $remaining,
            'overpaid' => max(0, -$remaining),
            'over_target' => max(0, $amountDue - $targetBudget),
            'by_event' => $items->groupBy('event')->map(function (Collection $eventItems): array {
                $due = (int) $eventItems->sum('amount_due');
                $paid = (int) $eventItems->sum(
                    fn (BudgetItem $item): int => (int) $item->payments->sum('amount'),
                );

                return [
                    'amount_due' => $due,
                    'total_paid' => $paid,
                    'remaining' => $due - $paid,
                ];
            }),
        ];
    }
}
