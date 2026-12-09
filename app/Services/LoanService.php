<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Installment;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every write that touches balances goes through here, inside a DB transaction with the loan row locked.
 * Installments are always the result of rebuild(): the schedule regenerated from the loan terms with
 * every non-voided payment replayed in date order (see rebuild() for the allocation rules).
 */
class LoanService
{
    public const TERM_FIELDS = ['principal', 'interest_rate', 'rate_period', 'term_months', 'first_due_date'];

    public function create(array $data): Loan
    {
        return DB::transaction(function () use ($data) {
            $calc = $this->calc($data);
            $loan = Loan::create($data + [
                'reference' => 'TMP-' . uniqid(),
                'monthly_amortization' => $calc['amortization'],
                'total_interest' => $calc['total_interest'],
                'total_payable' => $calc['total_payable'],
                'total_paid' => 0,
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);
            $loan->update(['reference' => 'LN-' . $loan->start_date->format('Y') . '-' . str_pad($loan->id, 5, '0', STR_PAD_LEFT)]);
            $loan->installments()->createMany($calc['rows']);

            ActivityLog::record('loan.created', $loan, "Loan {$loan->reference} created for {$loan->borrower->full_name}", [
                'principal' => $loan->principal, 'rate' => $loan->rate_label, 'term_months' => $loan->term_months,
            ]);

            return $loan;
        });
    }

    /**
     * Update a loan. If repayment terms change the schedule is regenerated and existing payments are
     * re-applied to it (payment records themselves are never altered). Caller must have obtained
     * confirmation when payments exist.
     */
    public function update(Loan $loan, array $data): Loan
    {
        return DB::transaction(function () use ($loan, $data) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $old = $loan->only(array_merge(self::TERM_FIELDS, ['notes', 'start_date', 'status', 'total_payable', 'monthly_amortization']));

            $termsChanged = $this->termsChanged($loan, $data);

            $loan->fill($data);

            if ($termsChanged) {
                $calc = $this->calc($data);
                if (Money::cents($calc['total_payable']) < Money::cents($loan->total_paid)) {
                    throw ValidationException::withMessages([
                        'principal' => 'New total payable (' . Money::fmt($calc['total_payable']) . ') would be less than the amount already paid (' . Money::fmt($loan->total_paid) . ').',
                    ]);
                }
                $loan->fill([
                    'monthly_amortization' => $calc['amortization'],
                    'total_interest' => $calc['total_interest'],
                    'total_payable' => $calc['total_payable'],
                ]);
                $loan->save();
                $this->rebuild($loan);
            } else {
                $this->saveTotals($loan, $loan->installments()->get()); // saves loan, normalises status
            }

            $new = $loan->fresh()->only(array_keys($old));
            $diff = collect($old)->map(fn ($v, $k) => ['from' => $this->str($v), 'to' => $this->str($new[$k])])
                ->filter(fn ($c) => $c['from'] !== $c['to'])->all();

            if ($diff) {
                ActivityLog::record($termsChanged ? 'loan.terms_changed' : 'loan.updated', $loan,
                    $termsChanged ? "Loan terms changed; schedule regenerated and payments re-applied" : 'Loan details updated', $diff);
            }

            return $loan;
        });
    }

    public function recordPayment(Loan $loan, array $data): Payment
    {
        return DB::transaction(function () use ($loan, $data) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages(['loan_id' => 'Payments can only be recorded on active loans.']);
            }

            $payment = Payment::create($data + [
                'receipt_no' => 'TMP-' . uniqid(),
                'loan_id' => $loan->id,
                'borrower_id' => $loan->borrower_id,
                'recorded_by' => auth()->id(),
            ]);
            $payment->update(['receipt_no' => 'OR-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT)]);

            // Rebuild throws (and the transaction rolls back) if the amount exceeds the payoff amount.
            $this->rebuild($loan);

            ActivityLog::record('payment.recorded', $loan,
                "Payment {$payment->receipt_no} of " . Money::fmt($payment->amount) . ' recorded', ['receipt_no' => $payment->receipt_no]);

            return $payment;
        });
    }

    public function voidPayment(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason) {
            $loan = Loan::lockForUpdate()->findOrFail($payment->loan_id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->voided_at) {
                throw ValidationException::withMessages(['reason' => 'This payment is already voided.']);
            }
            $payment->update(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $reason]);
            $this->rebuild($loan);

            ActivityLog::record('payment.voided', $loan,
                "Payment {$payment->receipt_no} of " . Money::fmt($payment->amount) . " voided: {$reason}", ['receipt_no' => $payment->receipt_no]);
        });
    }

    /**
     * Rebuild the schedule from the loan terms and replay every valid payment in date order.
     *
     * Each payment pays, oldest first and interest before principal:
     *   1. every unpaid installment already due on the payment date (arrears), then
     *   2. the current installment (the first one not yet due).
     * Anything left is a principal prepayment: it lowers the balance, and the remaining installments
     * are recomputed at the same monthly amortization, so the loan ends sooner (shorter term).
     * A payment smaller than what is due leaves the shortfall on the installment (partial / overdue).
     */
    public function rebuild(Loan $loan): void
    {
        $base = $this->calc([
            'principal' => $loan->principal, 'interest_rate' => $loan->interest_rate, 'rate_period' => $loan->rate_period,
            'term_months' => $loan->term_months, 'first_due_date' => $loan->first_due_date->toDateString(),
        ]);
        $r = $base['monthly_rate'];
        $amort = Money::cents($base['amortization']);
        $n = (int) $loan->term_months;
        $first = $loan->first_due_date->copy()->startOfDay();

        $rows = array_map(fn ($row) => [
            'number' => $row['number'], 'due' => $row['due_date'],
            'begin' => Money::cents($row['beginning_balance']), 'prin' => Money::cents($row['principal_due']),
            'extra' => 0, 'int' => Money::cents($row['interest_due']), 'end' => Money::cents($row['ending_balance']),
            'ip' => 0, 'pp' => 0, 'paid_at' => null,
        ], $base['rows']);
        $allocs = []; // [payment_id, installment number, interest, principal]

        $payments = $loan->payments()->valid()->orderBy('payment_date')->orderBy('id')->get();
        foreach ($payments as $p) {
            $left = Money::cents($p->amount);
            $date = $p->payment_date->toDateString();
            $last = null;
            $currentTaken = false;

            for ($k = 0; $k < count($rows) && $left > 0; $k++) {
                $row = &$rows[$k];
                if ($row['ip'] + $row['pp'] >= $row['int'] + $row['prin']) {
                    unset($row);
                    continue;
                }
                if ($row['due'] > $date) { // not yet due: only the current installment is paid ahead
                    if ($currentTaken) {
                        unset($row);
                        break;
                    }
                    $currentTaken = true;
                }
                $i = min($left, $row['int'] - $row['ip']);
                $left -= $i;
                $pr = min($left, $row['prin'] - $row['pp']);
                $left -= $pr;
                $row['ip'] += $i;
                $row['pp'] += $pr;
                if ($row['ip'] + $row['pp'] >= $row['int'] + $row['prin']) {
                    $row['paid_at'] = $date;
                }
                $allocs[] = [$p->id, $row['number'], $i, $pr];
                $last = $k;
                unset($row);
            }

            if ($left > 0) {
                $remaining = $last === null ? 0 : $rows[$last]['end'];
                if ($left > $remaining) {
                    $payoff = Money::cents($p->amount) - $left + $remaining;
                    throw ValidationException::withMessages([
                        'amount' => 'The amount (' . Money::fmt($p->amount) . ') is more than the payoff amount of ' . Money::fmt(Money::dec($payoff)) . ' on ' . $p->payment_date->format('M j, Y') . '.',
                    ]);
                }
                // Principal prepayment, recorded on the installment it was paid with.
                $rows[$last]['prin'] += $left;
                $rows[$last]['extra'] += $left;
                $rows[$last]['pp'] += $left;
                $rows[$last]['end'] -= $left;
                $allocs[] = [$p->id, $rows[$last]['number'], 0, $left];

                // Re-amortize what is left at the same monthly amount: the term shortens.
                $rows = array_slice($rows, 0, $last + 1);
                $bal = $rows[$last]['end'];
                for ($num = $rows[$last]['number'] + 1; $bal > 0; $num++) {
                    $int = (int) round($bal * $r);
                    $pr = $amort - $int;
                    if ($num >= $n || $pr > $bal) {
                        $pr = $bal;
                    }
                    $rows[] = [
                        'number' => $num, 'due' => $first->copy()->addMonthsNoOverflow($num - 1)->toDateString(),
                        'begin' => $bal, 'prin' => $pr, 'extra' => 0, 'int' => $int, 'end' => $bal - $pr,
                        'ip' => 0, 'pp' => 0, 'paid_at' => null,
                    ];
                    $bal -= $pr;
                }
            }
        }

        // Persist: replace installments and allocations with the replayed result.
        PaymentAllocation::whereIn('payment_id', $loan->payments()->pluck('id'))->delete();
        $loan->installments()->delete();
        $ids = [];
        foreach ($rows as $row) {
            $ids[$row['number']] = $loan->installments()->create([
                'number' => $row['number'], 'due_date' => $row['due'],
                'beginning_balance' => Money::dec($row['begin']), 'principal_due' => Money::dec($row['prin']),
                'extra_principal' => Money::dec($row['extra']), 'interest_due' => Money::dec($row['int']),
                'amount_due' => Money::dec($row['int'] + $row['prin']), 'ending_balance' => Money::dec($row['end']),
                'interest_paid' => Money::dec($row['ip']), 'principal_paid' => Money::dec($row['pp']),
                'amount_paid' => Money::dec($row['ip'] + $row['pp']), 'paid_at' => $row['paid_at'],
            ])->id;
        }
        $now = now();
        $merged = [];
        foreach ($allocs as [$pid, $num, $i, $pr]) {
            $key = $pid . ':' . $num;
            $merged[$key] ??= ['payment_id' => $pid, 'installment_id' => $ids[$num], 'interest' => 0, 'principal' => 0, 'created_at' => $now, 'updated_at' => $now];
            $merged[$key]['interest'] += $i;
            $merged[$key]['principal'] += $pr;
        }
        PaymentAllocation::insert(array_map(fn ($a) => ['interest' => Money::dec($a['interest']), 'principal' => Money::dec($a['principal'])] + $a, array_values($merged)));

        $interest = array_sum(array_column($rows, 'int'));
        $payable = $interest + array_sum(array_column($rows, 'prin'));
        $paid = array_sum(array_column($rows, 'ip')) + array_sum(array_column($rows, 'pp'));
        $loan->total_interest = Money::dec($interest);
        $loan->total_payable = Money::dec($payable);
        $loan->total_paid = Money::dec($paid);
        if ($loan->status !== 'cancelled') {
            $loan->status = $paid >= $payable ? 'fully_paid' : 'active';
        }
        $loan->save();
    }

    private function saveTotals(Loan $loan, Collection $installments): void
    {
        $paid = $installments->sum(fn ($i) => Money::cents($i->amount_paid));
        $loan->total_paid = Money::dec($paid);
        if ($loan->status !== 'cancelled') {
            $loan->status = $paid >= Money::cents($loan->total_payable) ? 'fully_paid' : 'active';
        }
        $loan->save();
    }

    private function calc(array $d): array
    {
        return LoanCalculator::schedule($d['principal'], (float) $d['interest_rate'], $d['rate_period'], (int) $d['term_months'], $d['first_due_date']);
    }

    public function termsChanged(Loan $loan, array $data): bool
    {
        return collect(self::TERM_FIELDS)->contains(fn ($f) => $this->differs($loan, $f, $data[$f]));
    }

    private function differs(Loan $loan, string $field, $value): bool
    {
        $current = $loan->$field;
        return match ($field) {
            'principal' => Money::cents($current) !== Money::cents($value),
            'interest_rate' => abs((float) $current - (float) $value) > 0.00001,
            'term_months' => (int) $current !== (int) $value,
            'first_due_date' => $current->toDateString() !== \Carbon\Carbon::parse($value)->toDateString(),
            default => (string) $current !== (string) $value,
        };
    }

    private function str($v): string
    {
        return $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (string) $v;
    }
}
