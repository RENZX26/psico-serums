<?php

namespace App\Enums;

enum Difficulty: string
{
    case Basic = 'basico';
    case Intermediate = 'intermedio';
    case Advanced = 'avanzado';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Básico',
            self::Intermediate => 'Intermedio',
            self::Advanced => 'Avanzado',
        };
    }

    /** Clases de color para la etiqueta en la interfaz. */
    public function badge(): string
    {
        return match ($this) {
            self::Basic => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Intermediate => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Advanced => 'bg-rose-50 text-rose-700 ring-rose-200',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $d) => [$d->value => $d->label()])->all();
    }

    /** Acepta "básico", "Basico", "intermedio", etc. al importar. */
    public static function fromLoose(?string $value): ?self
    {
        $v = str($value ?? '')->trim()->lower()->ascii()->toString();

        return self::tryFrom($v);
    }
}
