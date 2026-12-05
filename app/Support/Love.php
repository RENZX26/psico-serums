<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Datos personales del espacio «Para ti», editables desde el panel.
 */
class Love
{
    public const PHOTO_PATH = 'love/foto';

    /**
     * Nombre o apodo con el que se la saluda. Si hay varios separados por comas
     * («Amor, Gordita, Mi vida»), cambia cada día.
     */
    public static function herName(?User $user = null): string
    {
        $names = array_values(array_filter(array_map('trim', explode(',', (string) Setting::get('her_nickname')))));
        if (! $names) {
            return $user ? $user->firstName() : 'mi amor';
        }

        return $names[now()->dayOfYear % count($names)];
    }

    public static function hisName(): string
    {
        return Setting::get('his_name', 'Tu enamorado');
    }

    /** Firma de las notas, p. ej. «Con todo mi amor, Diego». */
    public static function signature(): string
    {
        return Setting::get('signature') ?? 'Con todo mi amor, '.self::hisName();
    }

    public static function promise(): ?string
    {
        return Setting::get('exam_promise');
    }

    public static function together(): ?\Carbon\Carbon
    {
        $date = Setting::get('together_since');

        return $date ? \Carbon\Carbon::parse($date) : null;
    }

    public static function hasPhoto(): bool
    {
        $path = Setting::get('photo_path');

        return $path && Storage::disk(config('serums.private_disk'))->exists($path);
    }

    /** La cuenta de ella (para el panel «Cómo va»). */
    public static function partner(): ?User
    {
        $id = Setting::get('partner_user_id');
        $user = $id ? User::find($id) : null;

        return $user ?? User::where('role', '!=', Role::Admin->value)->orderBy('id')->first();
    }

    /** Solo las cuentas de estudiante ven el espacio romántico. */
    public static function enabledFor(?User $user): bool
    {
        return $user !== null && ! $user->isAdmin();
    }

    public static function registrationOpen(): bool
    {
        return (bool) Setting::get('registration_open', config('serums.registration_open') ? '1' : '0');
    }
}
