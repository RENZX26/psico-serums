<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Carta «Ábrela cuando…». */
class Letter extends Model
{
    public const COLORS = [
        'rosa' => ['Rosa', 'from-rose-100 to-pink-200 text-rose-900 ring-rose-200'],
        'turquesa' => ['Turquesa', 'from-turq-100 to-turq-200 text-turq-900 ring-turq-200'],
        'lila' => ['Lila', 'from-violet-100 to-fuchsia-200 text-violet-900 ring-violet-200'],
        'durazno' => ['Durazno', 'from-orange-100 to-amber-200 text-amber-900 ring-amber-200'],
        'azul' => ['Azul', 'from-sky-100 to-navy-100 text-navy-900 ring-sky-200'],
    ];

    protected $fillable = ['title', 'body', 'unlock_milestone', 'color', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function isFree(): bool
    {
        return blank($this->unlock_milestone);
    }

    public function colorClasses(): string
    {
        return self::COLORS[$this->color][1] ?? self::COLORS['rosa'][1];
    }

    public function hasImage(): bool
    {
        return filled($this->image_path) && \Illuminate\Support\Facades\Storage::disk(config('serums.private_disk'))->exists($this->image_path);
    }
}
