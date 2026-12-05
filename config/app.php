<?php

/*
| Solo se definen aquí los valores que cambian respecto de los valores por
| defecto de Laravel; el resto de la configuración se toma del framework.
*/

return [
    'name' => env('APP_NAME', 'PSICO SERUMS'),

    'timezone' => env('APP_TIMEZONE', 'America/Lima'),

    'locale' => env('APP_LOCALE', 'es'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'es_PE'),
];
