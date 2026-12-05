<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pregunta que el estudiante respondió mal al menos una vez.
 * Se actualiza sola con cada respuesta (práctica o simulacro).
 */
class ErrorNotebookEntry extends Model
{
    protected $fillable = ['user_id', 'question_id', 'times_wrong', 'first_wrong_at', 'last_wrong_at', 'last_correct_at', 'last_attempt_correct', 'reinforced_at'];

    protected function casts(): array
    {
        return [
            'times_wrong' => 'integer',
            'first_wrong_at' => 'datetime',
            'last_wrong_at' => 'datetime',
            'last_correct_at' => 'datetime',
            'reinforced_at' => 'datetime',
            'last_attempt_correct' => 'boolean',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReinforced(): bool
    {
        return $this->reinforced_at !== null;
    }

    /** El último intento fue correcto (después del último error). */
    public function lastAttemptCorrect(): bool
    {
        return $this->last_attempt_correct;
    }

    /** Registra una respuesta en el cuaderno. Llamado al crear cada UserAnswer. */
    public static function track(UserAnswer $answer): void
    {
        $at = $answer->created_at ?? now();
        $entry = static::firstWhere(['user_id' => $answer->user_id, 'question_id' => $answer->question_id]);

        if (! $answer->is_correct) {
            if ($entry) {
                $entry->times_wrong++;
                $entry->last_wrong_at = $at;
                $entry->last_attempt_correct = false;
                // Si vuelve a fallar una pregunta reforzada, regresa a pendientes.
                $entry->reinforced_at = null;
                $entry->save();
            } else {
                static::create([
                    'user_id' => $answer->user_id,
                    'question_id' => $answer->question_id,
                    'times_wrong' => 1,
                    'first_wrong_at' => $at,
                    'last_wrong_at' => $at,
                ]);
            }
        } elseif ($entry) {
            $entry->update(['last_correct_at' => $at, 'last_attempt_correct' => true]);
        }
    }
}
