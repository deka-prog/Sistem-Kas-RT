<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BillPayment extends Model
{
    protected $fillable = [
        'resident_bill_id',
        'resident_id',
        'user_id',
        'resident_name',
        'status',
        'payment_method',
        'proof_path',
        'paid_at',
        'gateway_transaction_id',
        'payment_type',
        'cash_transaction_id',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(ResidentBill::class, 'resident_bill_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cashTransaction(): BelongsTo
    {
        return $this->belongsTo(CashTransaction::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(BillPaymentAttempt::class);
    }

    public function latestAttempt(): HasOne
    {
        return $this->hasOne(BillPaymentAttempt::class)->latestOfMany();
    }
}
