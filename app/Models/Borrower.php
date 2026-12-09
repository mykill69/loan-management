<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Borrower extends Model
{
    protected $fillable = ['full_name', 'contact_number', 'address', 'email', 'registered_at', 'status', 'notes'];

    protected $casts = ['registered_at' => 'date'];

    public function loans()
    {
        return $this->hasMany(Loan::class)->latest('start_date')->latest('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest('payment_date')->latest('id');
    }
}
