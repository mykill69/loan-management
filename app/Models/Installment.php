<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Installment extends Model
{
    protected $fillable = [
        'loan_id', 'number', 'due_date', 'beginning_balance', 'principal_due', 'extra_principal', 'interest_due', 'amount_due',
        'ending_balance', 'principal_paid', 'interest_paid', 'amount_paid', 'paid_at',
    ];

    protected $casts = ['due_date' => 'date', 'paid_at' => 'date'];

    public const STATUSES = ['unpaid' => 'Unpaid', 'partial' => 'Partially Paid', 'paid' => 'Paid', 'overdue' => 'Overdue'];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function scopeUnpaid(Builder $q): Builder
    {
        return $q->whereColumn('amount_paid', '<', 'amount_due');
    }

    public function scopePastDueUnpaid(Builder $q): Builder
    {
        return $q->unpaid()->where('due_date', '<', today()->toDateString());
    }

    /** Only installments of loans that are still collectable. */
    public function scopeOnActiveLoans(Builder $q): Builder
    {
        return $q->whereHas('loan', fn ($l) => $l->where('status', 'active'));
    }

    public function getStatusAttribute(): string
    {
        $paid = Money::cents($this->amount_paid);
        if ($paid >= Money::cents($this->amount_due)) {
            return 'paid';
        }
        if ($this->due_date->lt(today())) {
            return 'overdue';
        }

        return $paid > 0 ? 'partial' : 'unpaid';
    }

    public function getBalanceAttribute(): string
    {
        return Money::dec(Money::cents($this->amount_due) - Money::cents($this->amount_paid));
    }
}
