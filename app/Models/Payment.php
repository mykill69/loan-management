<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'receipt_no', 'loan_id', 'borrower_id', 'payment_date', 'amount', 'method', 'reference_no', 'remarks',
        'recorded_by', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected $casts = ['payment_date' => 'date', 'voided_at' => 'datetime'];

    public const METHODS = ['cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'other' => 'Other'];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function borrower()
    {
        return $this->belongsTo(Borrower::class);
    }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->whereNull('voided_at');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }
}
