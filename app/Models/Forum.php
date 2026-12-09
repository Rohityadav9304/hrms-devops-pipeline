<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Forum extends Model
{
    protected $fillable = ['title', 'description'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
