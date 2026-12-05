<?php

namespace App\Enums;

enum SourceType: string
{
    case Own = 'elaboracion_propia';
    case Bibliography = 'bibliografia';
    case Regulation = 'normativa';
    case OfficialExam = 'examen_oficial';
    case Compiled = 'recopilada';
    case Other = 'otra';

    public function label(): string
    {
        return match ($this) {
            self::Own => 'Elaboración propia',
            self::Bibliography => 'Bibliografía',
            self::Regulation => 'Normativa / documento oficial',
            self::OfficialExam => 'Examen oficial',
            self::Compiled => 'Recopilada',
            self::Other => 'Otra',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
