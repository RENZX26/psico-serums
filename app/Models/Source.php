<?php

namespace App\Models;

use App\Enums\SourceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'type', 'author', 'year', 'reference', 'url', 'usage_rights'];

    protected function casts(): array
    {
        return [
            'type' => SourceType::class,
            'year' => 'integer',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /** Texto corto para mostrar como cita. */
    public function citation(): string
    {
        return collect([$this->author, $this->year ? "({$this->year})" : null, $this->title])
            ->filter()
            ->implode(' ');
    }
}
