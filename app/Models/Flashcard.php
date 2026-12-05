<?php

namespace App\Models;

use App\Enums\Difficulty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Flashcard extends Model
{
    public const UNPUBLISHED = 'no_publicada';
    public const PUBLISHED = 'publicada';
    public const ARCHIVED = 'archivada';

    public const STATUSES = [
        self::UNPUBLISHED => 'No publicada',
        self::PUBLISHED => 'Publicada',
        self::ARCHIVED => 'Archivada',
    ];

    protected $fillable = [
        'flashcard_deck_id', 'area_id', 'topic_id', 'question_id', 'source_id',
        'front', 'back', 'difficulty', 'tags', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'tags' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(FlashcardDeck::class, 'flashcard_deck_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(FlashcardProgress::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(FlashcardReview::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::PUBLISHED)
            ->whereHas('deck', fn ($d) => $d->where('is_published', true));
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            self::PUBLISHED => 'bg-teal-50 text-teal-700 ring-teal-200',
            self::ARCHIVED => 'bg-zinc-200 text-zinc-600 ring-zinc-300',
            default => 'bg-slate-100 text-slate-700 ring-slate-200',
        };
    }

    public function shortFront(int $limit = 100): string
    {
        return Str::limit($this->front, $limit);
    }
}
