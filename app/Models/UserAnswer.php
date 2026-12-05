<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAnswer extends Model
{
    protected $fillable = [
        'user_id',
        'question_id',
        'alternative_id',
        'selected_label',
        'is_correct',
        'mode',
        'time_spent_seconds',
        'attempt_number',
        'question_version',
        'question_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'question_snapshot' => 'array',
            'time_spent_seconds' => 'integer',
            'attempt_number' => 'integer',
            'question_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Cada respuesta actualiza el cuaderno de errores del estudiante.
        static::created(fn (UserAnswer $answer) => ErrorNotebookEntry::track($answer));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function isFirstAttempt(): bool
    {
        return $this->attempt_number === 1;
    }
}
