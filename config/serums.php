<?php

/*
| Reglas de los simulacros. Son configurables porque deben contrastarse con
| las reglas oficiales vigentes del SERUMS; la plataforma no afirma que el
| simulacro reproduce exactamente el examen oficial.
|
| Cada intento guarda las reglas con las que se calificó, así que cambiar
| estos valores no altera los resultados anteriores.
*/

return [

    /*
    | Disco donde se guardan los archivos privados (foto, imágenes de cartas,
    | PDF de exámenes). En local basta con "local". En un hosting cuyo disco se
    | borra en cada despliegue (Laravel Cloud, por ejemplo), usa un bucket: pon
    | aquí el nombre del disco de ese bucket (normalmente "s3").
    */
    'private_disk' => env('PRIVATE_DISK', 'local'),

    // Registro público. Déjalo abierto hasta que ella cree su cuenta y luego ciérralo
    // desde el panel (Para ella → Personalizar) o con REGISTRO_ABIERTO=false.
    'registration_open' => (bool) env('REGISTRO_ABIERTO', true),

    'simulation' => [
        // Puntos por respuesta correcta e incorrecta (usa un valor negativo para descontar).
        'points_correct' => (float) env('SIMULACRO_PUNTOS_CORRECTA', 1),
        'points_incorrect' => (float) env('SIMULACRO_PUNTOS_INCORRECTA', 0),

        // Valores por defecto y límites del formulario de configuración.
        'default_questions' => (int) env('SIMULACRO_PREGUNTAS', 20),
        'min_questions' => 5,
        'max_questions' => (int) env('SIMULACRO_MAX_PREGUNTAS', 100),
        // Minutos por pregunta para sugerir la duración.
        'minutes_per_question' => (float) env('SIMULACRO_MINUTOS_POR_PREGUNTA', 1.5),
        'max_minutes' => 240,

        // Segundos de tolerancia tras el fin del tiempo (latencia de red al entregar).
        'grace_seconds' => 20,

        // Porcentaje por debajo del cual se recomienda repasar un área.
        'review_threshold' => 60,
    ],

    'flashcards' => [
        // Tarjetas nuevas que se presentan como máximo por día a cada estudiante.
        'new_per_day' => (int) env('FLASHCARDS_NUEVAS_POR_DIA', 20),
        // Minutos tras «No lo sé» para volver a mostrar la tarjeta.
        'relearn_minutes' => 10,
        'min_ease' => 1.3,
        'max_ease' => 3.0,
        'max_interval_days' => 365,
    ],
];
