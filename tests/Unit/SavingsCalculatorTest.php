<?php

namespace Tests\Unit;

use App\Services\SavingsCalculator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SavingsCalculatorTest extends TestCase
{
    public function test_progress_is_capped_and_excess_is_reported_separately(): void
    {
        $summary = app(SavingsCalculator::class)->summarize(
            collect([['amount' => 12_500], ['amount' => 2_500]]),
            10_000,
            now()->addMonths(2),
        );

        $this->assertSame(15_000, $summary['saved']);
        $this->assertSame(100, $summary['progress_percent']);
        $this->assertSame(5_000, $summary['excess']);
        $this->assertSame(0, $summary['remaining']);
    }

    public function test_it_rounds_monthly_savings_requirement_up_to_a_thousand_rupiah(): void
    {
        $summary = app(SavingsCalculator::class)->summarize(
            collect([['amount' => 10_000]]),
            100_000,
            Carbon::now()->addMonths(3),
        );

        $this->assertSame(30_000, $summary['monthly_required']);
    }
}
