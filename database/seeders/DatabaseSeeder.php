<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@psicoserums.test')]);
        if (! $admin->exists) {
            $admin->fill([
                'name' => env('ADMIN_NAME', 'Administrador'),
                'password' => env('ADMIN_PASSWORD', 'cambiar-esta-clave'),
            ]);
            $admin->role = Role::Admin;
            $admin->email_verified_at = now();
            $admin->save();
            $this->command?->info("Administrador creado: {$admin->email} (cambia la contraseña al ingresar).");
        }

        $this->call(array_values(array_filter([
            CatalogSeeder::class,
            // Las 15 preguntas de demostración solo sirven para probar en local.
            app()->environment('production') ? null : DemoQuestionSeeder::class,
            DemoFlashcardSeeder::class,
            ParaEllaSeeder::class,
            MaterialSerumsSeeder::class,
        ])));
    }
}
