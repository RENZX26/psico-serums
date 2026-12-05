<?php

namespace App\Enums;

/** Estado de revisión académica de una pregunta. */
enum EditorialStatus: string
{
    case Draft = 'borrador';
    case InReview = 'en_revision';
    case Approved = 'aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::InReview => 'En revisión',
            self::Approved => 'Aprobada',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::InReview => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Approved => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
