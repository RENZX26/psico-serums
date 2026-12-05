<?php

namespace App\Models;

use App\Enums\Rating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashcardReview extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'flashcard_id', 'rating', 'interval_before', 'interval_after', 'ease_after', 'due_at'];

    protected function casts(): array
    {
        return [
            'rating' => Rating::class,
            'ease_after' => 'float',
            'due_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function flashcard(): BelongsTo
    {
        return $this->belongsTo(Flashcard::class);
    }
}
