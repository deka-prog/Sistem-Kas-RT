<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Due extends Model
{
    public const TYPES = [
        'monthly' => 'Bulanan',
        'one_time' => 'Sekali bayar',
    ];

    public const ONE_TIME_CATEGORIES = [
        'Kegiatan RT',
        'Sumbangan/Donasi',
        'Perbaikan',
    ];

    protected $fillable = ['name', 'category', 'description', 'amount', 'type', 'created_by'];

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

    public function isOneTimeCategory(): bool
    {
        return in_array($this->category, self::ONE_TIME_CATEGORIES, true);
    }
}
