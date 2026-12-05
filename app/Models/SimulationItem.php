<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulationItem extends Model
{
    protected $fillable = [
        'simulation_attempt_id', 'question_id', 'position', 'alternative_order',
        'question_version', 'question_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'alternative_order' => 'array',
            'question_snapshot' => 'array',
            'flagged' => 'boolean',
            'is_correct' => 'boolean',
            'answered_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(SimulationAttempt::class, 'simulation_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Alternativas en el orden en que se mostraron al estudiante, desde la copia
     * guardada al iniciar. Cada una incluye su id real y la letra que se mostró.
     *
     * @return list<array{id: int, label: string, shown_label: string, text: string, is_correct: bool, justification: ?string}>
     */
    public function orderedAlternatives(): array
    {
        $byId = collect($this->question_snapshot['alternatives'] ?? [])->keyBy('id');
        $letters = range('A', 'E');

        return collect($this->alternative_order)
            ->map(fn ($id) => $byId->get($id))
            ->filter()
            ->values()
            ->map(fn ($alt, $i) => $alt + ['shown_label' => $letters[$i]])
            ->all();
    }

    public function isAnswered(): bool
    {
        return $this->selected_alternative_id !== null;
    }
}
