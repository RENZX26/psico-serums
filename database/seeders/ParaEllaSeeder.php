<?php

namespace Database\Seeders;

use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\Reward;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Carga el contenido real del espacio «Para ti» que escribió Renzo
 * (database/data/para-ella/contenido.json y sus imágenes) y retira los
 * ejemplos de LoveSeeder.
 *
 * Se aplica una sola vez: deja la marca `contenido_para_ella` en settings, así
 * que volver a ejecutarlo no pisa lo que se edite después desde el panel.
 * Si se cambia contenido.json y se quiere volver a cargar, sube VERSION.
 */
class ParaEllaSeeder extends Seeder
{
    public const MARK = 'contenido_para_ella';

    public const VERSION = '2026-12-05';

    public const DIR = 'data/para-ella';

    public function run(): void
    {
        if (Setting::get(self::MARK) === self::VERSION) {
            $this->command?->info('El contenido «Para ella» ya estaba cargado; no se cambió nada.');

            return;
        }

        $data = json_decode((string) file_get_contents(database_path(self::DIR.'/contenido.json')), true)
            ?? throw new RuntimeException('No se pudo leer database/data/para-ella/contenido.json.');

        DB::transaction(function () use ($data) {
            $this->removeExamples();

            Setting::put($data['ajustes']);
            $this->setMainPhoto($data['foto_principal']);

            foreach ($data['notas'] as $trigger => $messages) {
                foreach ($messages as $message) {
                    // Las de fecha especial esperan su día y mes: quedan inactivas hasta configurarlos en el panel.
                    LoveNote::firstOrCreate(
                        ['trigger' => $trigger, 'message' => $message],
                        ['is_active' => $trigger !== 'fecha']
                    );
                }
            }

            $order = (int) Letter::max('sort_order');
            foreach ($data['cartas'] as $item) {
                $letter = Letter::firstOrCreate(['title' => $item['titulo']], [
                    'body' => $item['texto'],
                    'color' => $item['color'],
                    'unlock_milestone' => $item['logro'],
                    'sort_order' => ++$order,
                    'is_active' => true,
                ]);
                if ($item['imagen'] && ! $letter->hasImage()) {
                    $path = $this->copyImage($item['imagen'], 'love/cartas/carta-'.$letter->id.'-'.pathinfo($item['imagen'], PATHINFO_FILENAME));
                    $letter->forceFill(['image_path' => $path])->save();
                }
            }

            foreach ($data['vales'] as $i => $item) {
                Reward::updateOrCreate(['unlock_milestone' => $item['logro'], 'title' => $item['titulo']], [
                    'emoji' => $item['emoji'],
                    'description' => $item['descripcion'],
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]);
            }

            Setting::put([self::MARK => self::VERSION]);
        });

        $this->command?->info('Contenido «Para ella» cargado: '
            .LoveNote::count().' notas, '.Letter::count().' cartas, '.Reward::count().' vales.');
    }

    /** Quita las notas, cartas y vales de ejemplo de LoveSeeder (y lo que dependa de ellos). */
    private function removeExamples(): void
    {
        $examples = new \ReflectionClass(LoveSeeder::class);
        $seeder = $examples->newInstance();
        $call = fn (string $method) => $examples->getMethod($method)->invoke($seeder);

        LoveNote::whereIn('message', collect($call('notes'))->flatten()->all())->delete();

        foreach (Letter::whereIn('title', collect($call('letters'))->pluck(0)->all())->get() as $letter) {
            if ($letter->image_path) {
                Storage::disk(config('serums.private_disk'))->delete($letter->image_path);
            }
            $letter->delete();
        }

        Reward::whereIn('title', collect($call('rewards'))->pluck(1)->all())->delete();
    }

    private function setMainPhoto(string $file): void
    {
        if ($old = Setting::get('photo_path')) {
            Storage::disk(config('serums.private_disk'))->delete($old);
        }
        Setting::put(['photo_path' => $this->copyImage($file, 'love/foto-portada')]);
    }

    private function copyImage(string $file, string $target): string
    {
        $source = database_path(self::DIR.'/'.$file);
        if (! is_file($source)) {
            throw new RuntimeException("Falta la imagen {$file} en database/data/para-ella.");
        }
        $path = $target.'.'.pathinfo($file, PATHINFO_EXTENSION);
        Storage::disk(config('serums.private_disk'))->put($path, file_get_contents($source));

        return $path;
    }
}
