<?php

namespace App\Models;

use App\Enums\Rating;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashcardProgress extends Model
{
    protected $table = 'flashcard_progress';

    protected $fillable = ['user_id', 'flashcard_id', 'repetitions', 'ease', 'interval_days', 'lapses', 'last_rating', 'due_at', 'last_reviewed_at'];

    protected function casts(): array
    {
        return [
            'ease' => 'float',
            'repetitions' => 'integer',
            'interval_days' => 'integer',
            'lapses' => 'integer',
            'last_rating' => Rating::class,
            'due_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function flashcard(): BelongsTo
    {
        return $this->belongsTo(Flashcard::class);
    }

    /** Nivel de dominio para mostrar al estudiante. */
    public function mastery(): string
    {
        return match (true) {
            $this->interval_days >= 21 => 'Dominada',
            $this->interval_days >= 4 => 'Repasando',
            default => 'Aprendiendo',
        };
    }
}
