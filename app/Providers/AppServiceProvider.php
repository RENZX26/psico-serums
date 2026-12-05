<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // Fechas en español ("sábado 5 de diciembre").
        Carbon::setLocale(config('app.locale'));

        // URLs en español: /admin/preguntas/crear, /admin/preguntas/5/editar
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());
    }
}
