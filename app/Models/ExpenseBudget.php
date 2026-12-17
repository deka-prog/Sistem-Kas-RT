<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseBudget extends Model
{
    protected $fillable = [
        'category',
        'monthly_limit',
        'updated_by',
    ];

    protected function casts(): array
    {
        return ['monthly_limit' => 'integer'];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
