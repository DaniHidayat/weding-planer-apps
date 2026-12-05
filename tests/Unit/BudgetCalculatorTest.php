<?php

namespace Tests\Unit;

use App\Models\BudgetItem;
use App\Models\Payment;
use App\Services\BudgetCalculator;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class BudgetCalculatorTest extends TestCase
{
    public function test_it_sums_any_number_of_payment_installments_and_event_totals(): void
    {
        $lamaran = new BudgetItem(['event' => 'lamaran', 'amount_due' => 7_150_000]);
        $lamaran->setRelation('payments', new Collection([
            new Payment(['amount' => 3_250_000]),
            new Payment(['amount' => 1_000_000]),
            new Payment(['amount' => 500_000]),
        ]));
        $akad = new BudgetItem(['event' => 'akad', 'amount_due' => 600_000]);
        $akad->setRelation('payments', new Collection([new Payment(['amount' => 600_000])]));
        $resepsi = new BudgetItem(['event' => 'resepsi', 'amount_due' => 66_400_000]);
        $resepsi->setRelation('payments', new Collection([
            new Payment(['amount' => 16_200_000]),
            new Payment(['amount' => 11_000_000]),
            new Payment(['amount' => 1_000_000]),
        ]));

        $summary = app(BudgetCalculator::class)->summarize(
            collect([$lamaran, $akad, $resepsi]),
            75_000_000,
        );

        $this->assertSame(74_150_000, $summary['amount_due']);
        $this->assertSame(33_550_000, $summary['total_paid']);
        $this->assertSame(40_600_000, $summary['remaining']);
        $this->assertSame(7_150_000, $summary['by_event']['lamaran']['amount_due']);
        $this->assertSame(66_400_000, $summary['by_event']['resepsi']['amount_due']);
        $this->assertSame(0, $summary['overpaid']);
    }

    public function test_it_reports_overpayment_and_target_overrun_without_negative_overpaid_total(): void
    {
        $item = new BudgetItem(['event' => 'akad', 'amount_due' => 1_000]);
        $item->setRelation('payments', new Collection([new Payment(['amount' => 1_500])]));

        $summary = app(BudgetCalculator::class)->summarize(collect([$item]), 500);

        $this->assertSame(-500, $summary['remaining']);
        $this->assertSame(500, $summary['overpaid']);
        $this->assertSame(500, $summary['over_target']);
    }
}
