<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Due extends Model
{
    public const TYPES = [
        'monthly' => 'Bulanan',
        'one_time' => 'Sekali bayar',
    ];

    protected $fillable = ['name', 'amount', 'type', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }

    public function residentBills(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ResidentBill::class);
    }
}
