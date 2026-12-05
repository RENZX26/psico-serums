<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimulationAttempt extends Model
{
    public const IN_PROGRESS = 'en_curso';
    public const FINISHED = 'finalizado';

    protected $fillable = [
        'user_id', 'exam_id', 'title', 'kind', 'config', 'points_correct', 'points_incorrect',
        'duration_seconds', 'started_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'points_correct' => 'float',
            'points_incorrect' => 'float',
            'score' => 'float',
            'max_score' => 'float',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'auto_submitted' => 'boolean',
            'duration_seconds' => 'integer',
            'time_used_seconds' => 'integer',
            'total' => 'integer',
            'correct_count' => 'integer',
            'incorrect_count' => 'integer',
            'unanswered_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SimulationItem::class)->orderBy('position');
    }

    public function scopeFinished(Builder $query): void
    {
        $query->where('status', self::FINISHED);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::IN_PROGRESS;
    }

    public function isFinished(): bool
    {
        return $this->status === self::FINISHED;
    }

    /** El tiempo terminó según el reloj del servidor. */
    public function hasExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->expires_at);
    }

    /** Aún se aceptan respuestas (incluye una tolerancia por latencia de red). */
    public function acceptsAnswers(): bool
    {
        return $this->isInProgress()
            && now()->lessThanOrEqualTo($this->expires_at->copy()->addSeconds((int) config('serums.simulation.grace_seconds')));
    }

    public function remainingSeconds(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    /** Puntaje como porcentaje del máximo posible. */
    public function percent(): ?int
    {
        if ($this->score === null || ! $this->max_score) {
            return null;
        }

        return (int) round(max(0, $this->score) * 100 / $this->max_score);
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h ? sprintf('%d h %02d min', $h, $m) : sprintf('%d min %02d s', $m, $s);
    }
}
