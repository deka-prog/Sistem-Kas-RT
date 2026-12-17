<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillPaymentAttempt extends Model
{
    protected $fillable = [
        'bill_payment_id',
        'order_id',
        'amount',
        'status',
        'snap_token',
        'redirect_url',
        'gateway_transaction_id',
        'payment_type',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BillPayment::class, 'bill_payment_id');
    }
}
