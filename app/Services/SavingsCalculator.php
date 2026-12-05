<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SavingsCalculator
{
    public function summarize(Collection $entries, int $target, ?Carbon $weddingDate): array
    {
        $saved = (int) $entries->sum('amount');
        $remaining = max(0, $target - $saved);
        $months = $weddingDate && $weddingDate->isFuture()
            ? max(1, (int) ceil(now()->diffInDays($weddingDate) / 30))
            : 0;

        return [
            'target' => $target,
            'saved' => $saved,
            'remaining' => $remaining,
            'progress_percent' => $target > 0 ? min(100, (int) floor($saved / $target * 100)) : 0,
            'excess' => max(0, $saved - $target),
            'months_remaining' => $months,
            'monthly_required' => $months > 0 ? (int) ceil($remaining / $months / 1000) * 1000 : $remaining,
        ];
    }
}
