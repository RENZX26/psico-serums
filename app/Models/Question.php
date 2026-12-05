<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Question extends Model
{
    use HasFactory;

    public const TYPE_SINGLE = 'opcion_unica';

    /** Campos cuyo cambio crea una nueva versión de la pregunta. */
    public const VERSIONED_FIELDS = ['statement', 'explanation', 'type'];

    protected $fillable = [
        'area_id',
        'topic_id',
        'subtopic_id',
        'source_id',
        'type',
        'statement',
        'explanation',
        'difficulty',
        'provenance',
        'verification_status',
        'editorial_status',
        'publication_status',
    ];

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'editorial_status' => EditorialStatus::class,
            'publication_status' => PublicationStatus::class,
            'verification_status' => VerificationStatus::class,
            'version' => 'integer',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Question $question) {
            $question->uuid ??= (string) Str::uuid();
        });

        static::saving(function (Question $question) {
            $question->content_hash = static::hashStatement($question->statement);
        });
    }

    /* ----------------------------------------------------------------- */
    /* Relaciones                                                        */
    /* ----------------------------------------------------------------- */

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function subtopic(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'subtopic_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function alternatives(): HasMany
    {
        return $this->hasMany(Alternative::class)->orderBy('sort_order')->orderBy('label');
    }

    public function correctAlternative(): HasOne
    {
        return $this->hasOne(Alternative::class)->where('is_correct', true);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(UserAnswer::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function flashcards(): HasMany
    {
        return $this->hasMany(Flashcard::class);
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(Exam::class)->withPivot('position')->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /* ----------------------------------------------------------------- */
    /* Consultas                                                         */
    /* ----------------------------------------------------------------- */

    public function scopePublished(Builder $query): void
    {
        $query->where('publication_status', PublicationStatus::Published->value);
    }

    /**
     * Filtros del banco de preguntas. $status puede ser:
     * no_resuelta, correcta, incorrecta o favorita (según el último intento del usuario).
     */
    public function scopeFilter(Builder $query, array $filters, ?User $user = null): void
    {
        $query
            ->when($filters['area'] ?? null, fn ($q, $v) => $q->where('area_id', $v))
            ->when($filters['topic'] ?? null, fn ($q, $v) => $q->where('topic_id', $v))
            ->when($filters['subtopic'] ?? null, fn ($q, $v) => $q->where('subtopic_id', $v))
            ->when($filters['difficulty'] ?? null, fn ($q, $v) => $q->where('difficulty', $v))
            ->when($filters['source'] ?? null, fn ($q, $v) => $q->where('source_id', $v))
            ->when($filters['exam'] ?? null, fn ($q, $v) => $q->whereHas('exams', fn ($e) => $e->where('exams.id', $v)->where('is_published', true)))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->whereLike('statement', '%'.$v.'%'));

        if ($user && ($status = $filters['status'] ?? null)) {
            match ($status) {
                'no_resuelta' => $query->whereDoesntHave('answers', fn ($a) => $a->where('user_id', $user->id)),
                'favorita' => $query->whereHas('favoritedBy', fn ($f) => $f->where('users.id', $user->id)),
                'correcta' => $query->whereIn('id', static::idsByLastResult($user, true)),
                'incorrecta' => $query->whereIn('id', static::idsByLastResult($user, false)),
                'cuaderno' => $query->whereIn('id', ErrorNotebookEntry::where('user_id', $user->id)->whereNull('reinforced_at')->select('question_id')),
                default => null,
            };
        }
    }

    /**
     * Subconsulta con los ids de preguntas cuyo ÚLTIMO intento del usuario
     * fue correcto (o incorrecto).
     */
    public static function idsByLastResult(User $user, bool $correct): \Illuminate\Database\Query\Builder
    {
        return \Illuminate\Support\Facades\DB::table('user_answers as ua')
            ->select('ua.question_id')
            ->where('ua.user_id', $user->id)
            ->where('ua.is_correct', $correct)
            ->whereRaw('ua.id = (select max(ub.id) from user_answers ub where ub.user_id = ua.user_id and ub.question_id = ua.question_id)');
    }

    /* ----------------------------------------------------------------- */
    /* Reglas del producto                                               */
    /* ----------------------------------------------------------------- */

    public function isPublished(): bool
    {
        return $this->publication_status === PublicationStatus::Published;
    }

    /**
     * Motivos por los que la pregunta todavía no puede publicarse.
     * Lista vacía = se puede publicar.
     *
     * @return list<string>
     */
    public function publicationBlockers(): array
    {
        $alternatives = $this->relationLoaded('alternatives') ? $this->alternatives : $this->alternatives()->get();
        $issues = [];

        if (! $this->area_id || ! $this->topic_id) {
            $issues[] = 'Debe tener un área y un tema.';
        }
        if ($alternatives->count() < 2) {
            $issues[] = 'Debe tener al menos dos alternativas.';
        }
        if ($alternatives->where('is_correct', true)->count() !== 1) {
            $issues[] = 'Debe tener exactamente una respuesta correcta.';
        }
        if (blank($this->explanation)) {
            $issues[] = 'Debe incluir la explicación de la respuesta correcta.';
        }
        if ($this->editorial_status !== EditorialStatus::Approved) {
            $issues[] = 'Debe estar aprobada en la revisión editorial.';
        }
        if ($this->verification_status === VerificationStatus::OfficialVerified && ! $this->source_id) {
            $issues[] = 'Una pregunta marcada como oficial necesita una fuente que lo compruebe.';
        }

        return $issues;
    }

    /** Copia inmutable de la pregunta para guardar con cada respuesta. */
    public function snapshot(): array
    {
        $this->loadMissing(['alternatives', 'area', 'topic', 'subtopic', 'source']);

        return [
            'uuid' => $this->uuid,
            'version' => $this->version,
            'statement' => $this->statement,
            'explanation' => $this->explanation,
            'difficulty' => $this->difficulty?->value,
            'area' => $this->area?->name,
            'topic' => $this->topic?->name,
            'subtopic' => $this->subtopic?->name,
            'source' => $this->source?->citation(),
            'alternatives' => $this->alternatives->map(fn (Alternative $a) => [
                'id' => $a->id,
                'label' => $a->label,
                'text' => $a->text,
                'is_correct' => $a->is_correct,
                'justification' => $a->justification,
            ])->values()->all(),
        ];
    }

    /** Normaliza el enunciado (minúsculas, sin tildes ni signos) y calcula su huella. */
    public static function hashStatement(?string $statement): string
    {
        $normalized = Str::of($statement ?? '')
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9 ]+/', ' ')
            ->squish()
            ->toString();

        return hash('sha256', $normalized);
    }

    /** Preguntas existentes con el mismo enunciado normalizado. */
    public function possibleDuplicates(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->where('content_hash', static::hashStatement($this->statement))
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->get(['id', 'uuid', 'statement', 'publication_status']);
    }

    public function shortStatement(int $limit = 110): string
    {
        return Str::limit(strip_tags($this->statement), $limit);
    }
}
