<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAllocation extends Model
{
    protected $fillable = ['payment_id', 'installment_id', 'principal', 'interest'];

    public function installment()
    {
        return $this->belongsTo(Installment::class);
    }
}
