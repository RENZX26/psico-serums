<?php

namespace App\Enums;

/** Valoración del estudiante al repasar una flashcard. */
enum Rating: string
{
    case Again = 'no_lo_se';
    case Hard = 'me_costo';
    case Good = 'lo_se';

    public function label(): string
    {
        return match ($this) {
            self::Again => 'No lo sé',
            self::Hard => 'Me costó',
            self::Good => 'Lo sé',
        };
    }

    /** Tecla de atajo en la sesión de estudio. */
    public function key(): string
    {
        return match ($this) {
            self::Again => '1',
            self::Hard => '2',
            self::Good => '3',
        };
    }

    public function buttonClass(): string
    {
        return match ($this) {
            self::Again => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100',
            self::Hard => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200 hover:bg-amber-100',
            self::Good => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100',
        };
    }
}
