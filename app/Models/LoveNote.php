<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoveNote extends Model
{
    public const TRIGGERS = [
        'bienvenida' => ['Al entrar cada día', 'Aparece la primera vez que entra en el día.'],
        'animo' => ['Cuando se equivoca', 'Tras varias respuestas incorrectas seguidas o un simulacro difícil.'],
        'logro' => ['Cuando logra algo', 'Al cumplir la meta semanal, un logro o un buen simulacro.'],
        'noche' => ['Si estudia de madrugada', 'Si practica entre las 11 p. m. y las 5 a. m.'],
        'fecha' => ['En una fecha especial', 'El día y mes que elijas (aniversario, cumpleaños…), cada año.'],
        'general' => ['En cualquier momento', 'Notas sueltas que pueden aparecer en su inicio.'],
    ];

    protected $fillable = ['trigger', 'message', 'day', 'month', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'day' => 'integer', 'month' => 'integer'];
    }

    public function views(): HasMany
    {
        return $this->hasMany(LoveNoteView::class);
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true);
    }

    public function triggerLabel(): string
    {
        return self::TRIGGERS[$this->trigger][0] ?? $this->trigger;
    }
}
