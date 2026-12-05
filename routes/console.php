<?php

use App\Models\SimulationAttempt;
use App\Support\SimulationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Entrega los simulacros cuyo tiempo terminó (por ejemplo, si el estudiante
| cerró el navegador). La plataforma también los cierra al volver a abrirlos;
| este comando solo mantiene las estadísticas al día.
*/
Artisan::command('simulacros:cerrar-vencidos', function (SimulationService $service) {
    $count = 0;
    SimulationAttempt::where('status', SimulationAttempt::IN_PROGRESS)
        ->where('expires_at', '<', now()->subSeconds((int) config('serums.simulation.grace_seconds')))
        ->each(function (SimulationAttempt $attempt) use ($service, &$count) {
            $service->closeIfExpired($attempt);
            $count++;
        });

    $this->info("Simulacros entregados automáticamente: {$count}");
})->purpose('Entrega los simulacros con el tiempo vencido');

Schedule::command('simulacros:cerrar-vencidos')->everyFiveMinutes();

/*
| Aplica la clave oficial del MINSA a un examen cargado con clave propuesta.
| Ejemplos:
|   php artisan serums:clave 2025-I "CBDACD..." --revisar   (solo muestra diferencias)
|   php artisan serums:clave 2025-I "1-C 2-B 3-D ..."
*/
Artisan::command('serums:clave {convocatoria : 2025-I o 2025-II} {claves : Las 100 respuestas, p. ej. "CBDA..." o "1-C 2-B ..."} {--revisar : Muestra las diferencias sin guardar}', function (\App\Support\OfficialKey $officialKey) {
    $call = strtoupper((string) $this->argument('convocatoria'));
    if (! array_key_exists($call, \App\Support\OfficialKey::EXAMS)) {
        $this->error('Convocatoria no reconocida. Usa: '.implode(', ', array_keys(\App\Support\OfficialKey::EXAMS)));

        return 1;
    }

    try {
        $keys = \App\Support\OfficialKey::parseKeys((string) $this->argument('claves'), 100);
        $dry = (bool) $this->option('revisar');
        $result = $officialKey->apply($call, $keys, $dry);
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info(($dry ? 'Revisión (no se guardó nada). ' : 'Clave oficial aplicada. ')
        ."Coinciden: {$result['confirmed']} · Distintas: ".count($result['changed']));
    if ($result['changed']) {
        $this->table(['N.º', 'Propuesta', 'Oficial', 'Alternativa oficial'],
            array_map(fn ($c) => [$c['n'], $c['antes'], $c['oficial'], \Illuminate\Support\Str::limit($c['texto'], 60)], $result['changed']));
        if (! $dry) {
            $this->warn('Esas preguntas quedaron con la respuesta oficial; su explicación debe redactarse de nuevo.');
        }
    }

    return 0;
})->purpose('Aplica la clave oficial del MINSA a un examen SERUMS');
