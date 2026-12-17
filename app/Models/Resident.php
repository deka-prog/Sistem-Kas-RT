<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Resident extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'nik', 'address', 'phone', 'status'];

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function latestBillPayment(): HasOne
    {
        return $this->hasOne(BillPayment::class)->latestOfMany();
    }

    public function billPayments(): HasMany
    {
        return $this->hasMany(BillPayment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }
}
