<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveNoteView extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'love_note_id', 'context'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(LoveNote::class, 'love_note_id');
    }
}
