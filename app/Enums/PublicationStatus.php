<?php

namespace App\Enums;

/** Visibilidad de una pregunta para los estudiantes. */
enum PublicationStatus: string
{
    case Unpublished = 'no_publicada';
    case Published = 'publicada';
    case Archived = 'archivada';

    public function label(): string
    {
        return match ($this) {
            self::Unpublished => 'No publicada',
            self::Published => 'Publicada',
            self::Archived => 'Archivada',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Unpublished => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::Published => 'bg-teal-50 text-teal-700 ring-teal-200',
            self::Archived => 'bg-zinc-200 text-zinc-600 ring-zinc-300',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
