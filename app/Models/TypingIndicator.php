<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TypingIndicator extends Model
{
    public $timestamps = false;
    public $incrementing = false;

    protected $primaryKey = ['conversation_id', 'user_id'];

    protected $fillable = ['conversation_id', 'user_id', 'updated_at'];

    protected $casts = [
        'updated_at' => 'datetime',
    ];

    /**
     * Composite primary keys require overriding this method.
     */
    protected function setKeysForSaveQuery($query)
    {
        return $query
            ->where('conversation_id', $this->getAttribute('conversation_id'))
            ->where('user_id', $this->getAttribute('user_id'));
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
