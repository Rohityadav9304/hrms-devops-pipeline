<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'content',
        'type',
        'visibility',
        'created_by',
        'is_active',
        'is_pinned',
        'expiry_date',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'is_pinned'   => 'boolean',
        'expiry_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
