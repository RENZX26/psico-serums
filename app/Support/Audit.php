<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de operaciones administrativas sensibles.
 */
class Audit
{
    public static function record(string $action, ?Model $model = null, ?string $description = null, array $changes = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $model ? $model->getMorphClass() : null,
            'auditable_id' => $model?->getKey(),
            'description' => $description ? str($description)->limit(250)->toString() : null,
            'changes' => $changes ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    /**
     * Diferencias entre los valores originales y los nuevos de un modelo.
     * Llamar ANTES de save(), mientras los cambios siguen pendientes.
     */
    public static function diff(Model $model): array
    {
        $changes = [];
        foreach (array_keys($model->getDirty()) as $key) {
            if (in_array($key, ['updated_at', 'content_hash', 'password', 'remember_token'], true)) {
                continue;
            }
            $changes[$key] = [
                'antes' => static::plain($model->getOriginal($key)),
                'despues' => static::plain($model->getAttribute($key)),
            ];
        }

        return $changes;
    }

    private static function plain(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_string($value) => str($value)->limit(300)->toString(),
            default => $value,
        };
    }
}
