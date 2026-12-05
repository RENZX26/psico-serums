<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Organización temática inicial de trabajo (sección 5 del documento de inicio).
 * Es una propuesta del producto: debe contrastarse con el temario oficial vigente
 * del SERUMS para Psicología antes de cargar contenido definitivo.
 */
class CatalogSeeder extends Seeder
{
    public const CATALOG = [
        'Salud pública' => ['Determinantes sociales de la salud', 'Niveles de prevención', 'Epidemiología básica', 'Promoción de la salud'],
        'Salud mental' => ['Políticas y normativa de salud mental', 'Modelo de atención comunitaria', 'Trastornos mentales prevalentes', 'Intervención en crisis'],
        'Psicología clínica' => ['Psicopatología', 'Enfoques psicoterapéuticos', 'Entrevista clínica'],
        'Psicología comunitaria' => ['Fundamentos de la psicología comunitaria', 'Participación y empoderamiento', 'Redes de apoyo social'],
        'Psicología del desarrollo' => ['Teorías del desarrollo cognitivo', 'Desarrollo socioafectivo', 'Ciclo vital'],
        'Evaluación psicológica' => ['Psicometría', 'Pruebas e instrumentos', 'Informe psicológico'],
        'Ética y ejercicio profesional' => ['Código de ética profesional', 'Confidencialidad y consentimiento informado'],
        'Gestión de servicios de salud' => ['Organización del sistema de salud', 'Calidad y mejora continua', 'Planificación en salud'],
        'Investigación y estadística' => ['Metodología de la investigación', 'Estadística descriptiva', 'Estadística inferencial'],
        'Interculturalidad y atención integral' => ['Enfoque intercultural en salud', 'Atención integral por curso de vida'],
    ];

    public function run(): void
    {
        $order = 1;
        foreach (self::CATALOG as $areaName => $topics) {
            $area = Area::firstOrCreate(
                ['slug' => Str::slug($areaName)],
                ['name' => $areaName, 'sort_order' => $order, 'is_active' => true]
            );
            $order++;

            foreach ($topics as $i => $topicName) {
                Topic::firstOrCreate(
                    ['area_id' => $area->id, 'slug' => Str::slug($topicName)],
                    ['name' => $topicName, 'sort_order' => $i + 1]
                );
            }
        }
    }
}
