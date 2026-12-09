<?php

namespace Tests\Unit;

use App\Services\LoanCalculator;
use PHPUnit\Framework\TestCase;

class LoanCalculatorTest extends TestCase
{
    public function test_monthly_rate_amortization_matches_standard_formula()
    {
        $s = LoanCalculator::schedule(10000, 1, 'monthly', 12, '2025-01-31');
        $this->assertSame('888.49', $s['amortization']);
        $this->assertSame('100.00', $s['rows'][0]['interest_due']);
        $this->assertSame('0.00', end($s['rows'])['ending_balance']);
        $this->assertSame('2025-02-28', $s['rows'][1]['due_date']); // no month overflow
        $this->assertSame('2025-03-31', $s['rows'][2]['due_date']); // keeps original day
    }

    public function test_annual_rate_is_divided_by_twelve()
    {
        $annual = LoanCalculator::schedule(100000, 12, 'annual', 24, '2025-01-01');
        $monthly = LoanCalculator::schedule(100000, 1, 'monthly', 24, '2025-01-01');
        $this->assertSame($monthly['amortization'], $annual['amortization']);
        $this->assertSame('4707.35', $annual['amortization']);
    }

    public function test_zero_rate_divides_evenly_and_balances_to_zero()
    {
        $s = LoanCalculator::schedule(1000, 0, 'monthly', 3, '2025-01-01');
        $this->assertSame('333.33', $s['amortization']);
        $this->assertSame('333.34', $s['rows'][2]['amount_due']);
        $this->assertSame('1000.00', $s['total_payable']);
    }

    public function test_schedule_sums_are_consistent()
    {
        $s = LoanCalculator::schedule(37500.55, 2.75, 'monthly', 17, '2025-05-15');
        $principal = array_sum(array_map(fn ($r) => (int) round($r['principal_due'] * 100), $s['rows']));
        $due = array_sum(array_map(fn ($r) => (int) round($r['amount_due'] * 100), $s['rows']));
        $this->assertSame(3750055, $principal);
        $this->assertSame((int) round($s['total_payable'] * 100), $due);
    }
}
