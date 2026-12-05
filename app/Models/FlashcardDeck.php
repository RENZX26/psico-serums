<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FlashcardDeck extends Model
{
    protected $fillable = ['title', 'area_id', 'topic_id', 'description', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (FlashcardDeck $deck) {
            if (blank($deck->slug)) {
                $base = Str::slug($deck->title) ?: 'mazo';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $deck->slug = $slug;
            }
        });
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Flashcard::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publishedCards(): HasMany
    {
        return $this->cards()->where('status', Flashcard::PUBLISHED);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** Publicado y con al menos una tarjeta publicada. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)->whereHas('cards', fn ($c) => $c->where('status', Flashcard::PUBLISHED));
    }
}
