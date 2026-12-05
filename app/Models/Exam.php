<?php

namespace App\Models;

use App\Enums\ExamDocumentType;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Evaluación del archivo: examen oficial, reconstruido, recopilado o simulacro propio.
 */
class Exam extends Model
{
    protected $fillable = [
        'title', 'year', 'call', 'career', 'document_type', 'source_id',
        'verification_status', 'description', 'duration_minutes', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => ExamDocumentType::class,
            'verification_status' => VerificationStatus::class,
            'is_published' => 'boolean',
            'year' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Exam $exam) {
            if (blank($exam->slug)) {
                $base = \Illuminate\Support\Str::slug($exam->title) ?: 'examen';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $exam->slug = $slug;
            }
        });
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class)
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /** Solo las preguntas publicadas: las que puede ver un estudiante. */
    public function publishedQuestions(): BelongsToMany
    {
        return $this->questions()->published();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SimulationAttempt::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function isOfficial(): bool
    {
        return $this->verification_status === VerificationStatus::OfficialVerified;
    }

    /** Duración sugerida para resolverlo completo. */
    public function suggestedMinutes(int $questionCount): int
    {
        if ($this->duration_minutes) {
            return $this->duration_minutes;
        }

        $perQuestion = (float) config('serums.simulation.minutes_per_question');

        return (int) max(5, ceil($questionCount * $perQuestion));
    }

    /**
     * Motivos por los que el examen no puede publicarse.
     *
     * @return list<string>
     */
    public function publicationBlockers(): array
    {
        $issues = [];
        if ($this->isOfficial() && ! $this->source_id) {
            $issues[] = 'Un examen marcado como oficial verificado necesita una fuente que lo compruebe.';
        }
        if ($this->publishedQuestions()->count() === 0) {
            $issues[] = 'Debe tener al menos una pregunta publicada.';
        }

        return $issues;
    }
}
