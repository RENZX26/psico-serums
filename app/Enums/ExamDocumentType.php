<?php

namespace App\Enums;

enum ExamDocumentType: string
{
    case Official = 'examen_oficial';
    case Reconstructed = 'reconstruido';
    case Compiled = 'recopilado';
    case OwnMock = 'simulacro_propio';

    public function label(): string
    {
        return match ($this) {
            self::Official => 'Examen oficial',
            self::Reconstructed => 'Examen reconstruido',
            self::Compiled => 'Preguntas recopiladas',
            self::OwnMock => 'Simulacro propio',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
