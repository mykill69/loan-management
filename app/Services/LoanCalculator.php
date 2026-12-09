<?php

namespace App\Services;

use App\Support\Money;
use Carbon\Carbon;

/**
 * Reducing-balance amortization. Pure: no database access.
 * The same formula is mirrored in resources/views/loans/_calc-js.blade.php for the live preview.
 */
class LoanCalculator
{
    public static function monthlyRate(float $rate, string $period): float
    {
        return $period === 'annual' ? $rate / 12 / 100 : $rate / 100;
    }

    /**
     * @return array{monthly_rate: float, amortization: string, total_interest: string, total_payable: string,
     *               first_due: string, last_due: string, rows: array<int, array>}
     */
    public static function schedule($principal, float $rate, string $period, int $months, $firstDue): array
    {
        $p = Money::cents($principal);
        $r = self::monthlyRate($rate, $period);
        $n = max(1, $months);

        $amort = $r > 0
            ? (int) round($p * $r * (1 + $r) ** $n / ((1 + $r) ** $n - 1))
            : (int) round($p / $n);

        $first = Carbon::parse($firstDue)->startOfDay();
        $balance = $p;
        $rows = [];
        $totalInterest = 0;

        for ($i = 1; $i <= $n; $i++) {
            $interest = (int) round($balance * $r);
            $principalPart = $amort - $interest;
            // Final installment absorbs rounding so the balance ends at exactly zero.
            if ($i === $n || $principalPart > $balance) {
                $principalPart = $balance;
            }
            $payment = $principalPart + $interest;
            $rows[] = [
                'number' => $i,
                'due_date' => $first->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                'beginning_balance' => Money::dec($balance),
                'principal_due' => Money::dec($principalPart),
                'interest_due' => Money::dec($interest),
                'amount_due' => Money::dec($payment),
                'ending_balance' => Money::dec($balance - $principalPart),
            ];
            $totalInterest += $interest;
            $balance -= $principalPart;
        }

        return [
            'monthly_rate' => $r,
            'amortization' => Money::dec($amort),
            'total_interest' => Money::dec($totalInterest),
            'total_payable' => Money::dec($p + $totalInterest),
            'first_due' => $rows[0]['due_date'],
            'last_due' => end($rows)['due_date'],
            'rows' => $rows,
        ];
    }
}
