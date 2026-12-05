<?php

namespace App\Enums;

/**
 * Procedencia comprobada de una pregunta. Solo "oficial_verificada" puede
 * presentarse como pregunta oficial, y exige una fuente que lo respalde.
 * "verificada" es contenido no oficial que el administrador revisó y avala
 * (por ejemplo, el balotario generado con IA).
 */
enum VerificationStatus: string
{
    case Own = 'propia';
    case OfficialVerified = 'oficial_verificada';
    case Verified = 'verificada';
    case Reconstructed = 'reconstruida';
    case Unverified = 'no_verificada';

    public function label(): string
    {
        return match ($this) {
            self::Own => 'Elaboración propia',
            self::OfficialVerified => 'Oficial verificada',
            self::Verified => 'Verificada',
            self::Reconstructed => 'Reconstruida / recopilada',
            self::Unverified => 'Sin verificar',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Own => 'bg-navy-50 text-navy-700 ring-navy-200',
            self::OfficialVerified => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            self::Verified => 'bg-teal-50 text-teal-700 ring-teal-200',
            self::Reconstructed => 'bg-amber-50 text-amber-700 ring-amber-200',
            self::Unverified => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
