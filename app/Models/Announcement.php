<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    public const TYPES = [
        'info' => 'Pengumuman',
        'agenda' => 'Agenda',
    ];

    protected $fillable = [
        'type',
        'title',
        'body',
        'photo_path',
        'event_date',
        'is_pinned',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
