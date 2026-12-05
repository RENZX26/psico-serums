<?php

namespace App\Enums;

/**
 * Roles de cuenta. El "visitante" no se guarda: es cualquier persona sin sesión.
 */
enum Role: string
{
    case Student = 'student';
    case Premium = 'premium';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Estudiante gratuito',
            self::Premium => 'Estudiante premium',
            self::Admin => 'Administrador',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
