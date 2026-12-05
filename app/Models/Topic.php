<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tema de un área. Si tiene parent_id, es un subtema.
 */
class Topic extends Model
{
    use HasFactory;

    protected $fillable = ['area_id', 'parent_id', 'name', 'slug', 'description', 'sort_order'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Topic::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function isSubtopic(): bool
    {
        return $this->parent_id !== null;
    }

    public function fullName(): string
    {
        return $this->parent ? $this->parent->name.' › '.$this->name : $this->name;
    }
}
