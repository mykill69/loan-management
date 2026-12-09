<?php

namespace App\Models;

use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    protected $fillable = [
        'reference', 'borrower_id', 'principal', 'interest_rate', 'rate_period', 'term_months', 'start_date',
        'first_due_date', 'monthly_amortization', 'total_interest', 'total_payable', 'total_paid', 'status',
        'notes', 'created_by',
    ];

    protected $casts = ['start_date' => 'date', 'first_due_date' => 'date'];

    public const STATUSES = ['active' => 'Active', 'overdue' => 'Overdue', 'fully_paid' => 'Fully Paid', 'cancelled' => 'Cancelled'];

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function installments()
    {
        return $this->hasMany(Installment::class)->orderBy('number');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function logs()
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')->where('subject_type', 'loan')->latest('id');
    }

    /** Active loans with at least one unpaid installment past its due date. */
    public function scopeOverdue(Builder $q): Builder
    {
        return $q->where('status', 'active')->whereHas('installments', fn ($i) => $i->pastDueUnpaid());
    }

    public function scopeFilterStatus(Builder $q, ?string $status): Builder
    {
        return match ($status) {
            'overdue' => $q->overdue(),
            'active' => $q->where('status', 'active')->whereDoesntHave('installments', fn ($i) => $i->pastDueUnpaid()),
            'fully_paid', 'cancelled' => $q->where('status', $status),
            default => $q,
        };
    }

    public function getOutstandingAttribute(): string
    {
        return $this->status === 'cancelled' ? '0.00' : Money::dec(Money::cents($this->total_payable) - Money::cents($this->total_paid));
    }

    /** Display status: overdue is derived from the schedule, never stored. */
    public function getDisplayStatusAttribute(): string
    {
        if ($this->status !== 'active') {
            return $this->status;
        }
        $overdue = $this->relationLoaded('installments')
            ? $this->installments->contains(fn ($i) => $i->status === 'overdue')
            : $this->installments()->pastDueUnpaid()->exists();

        return $overdue ? 'overdue' : 'active';
    }

    public function getNextDueAttribute(): ?Installment
    {
        $list = $this->relationLoaded('installments') ? $this->installments : $this->installments()->get();

        return $list->first(fn ($i) => Money::cents($i->amount_paid) < Money::cents($i->amount_due));
    }

    /** Last scheduled due date. Earlier than the original term when principal was prepaid. */
    public function getLastDueDateAttribute()
    {
        $last = $this->relationLoaded('installments') ? $this->installments->max('due_date') : $this->installments()->max('due_date');

        return $last ? Carbon::parse($last) : $this->first_due_date->copy()->addMonthsNoOverflow($this->term_months - 1);
    }

    /**
     * Amounts for a payment made on $date (default today), matching LoanService::rebuild():
     * due = arrears + the current installment; payoff = due + principal remaining after it.
     *
     * @return array{due: string, payoff: string, current: ?Installment}
     */
    public function paymentFigures($date = null): array
    {
        $date = Carbon::parse($date ?? today())->toDateString();
        $list = $this->relationLoaded('installments') ? $this->installments : $this->installments()->get();
        $due = 0;
        $current = null;
        foreach ($list->sortBy('number') as $i) {
            $owed = Money::cents($i->amount_due) - Money::cents($i->amount_paid);
            if ($owed <= 0) {
                continue;
            }
            $due += $owed;
            if ($i->due_date->toDateString() > $date) {
                $current = $i;
                break;
            }
        }

        return [
            'due' => Money::dec($due),
            'payoff' => Money::dec($due + ($current ? Money::cents($current->ending_balance) : 0)),
            'current' => $current,
        ];
    }

    public function getRateLabelAttribute(): string
    {
        return rtrim(rtrim(number_format((float) $this->interest_rate, 4), '0'), '.') . '% / ' . ($this->rate_period === 'annual' ? 'yr' : 'mo');
    }

    public function hasActivePayments(): bool
    {
        return $this->payments()->whereNull('voided_at')->exists();
    }
}
