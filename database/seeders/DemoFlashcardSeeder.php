<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\Question;
use App\Models\Source;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Mazo de demostración (elaboración propia) para probar las flashcards.
 * Revísalo antes de abrir la plataforma a estudiantes.
 */
class DemoFlashcardSeeder extends Seeder
{
    public function run(): void
    {
        if (FlashcardDeck::where('slug', 'conceptos-clave-demostracion')->exists()) {
            return;
        }

        $source = Source::where('title', 'Preguntas de demostración — elaboración propia')->first();

        $deck = new FlashcardDeck([
            'title' => 'Conceptos clave (demostración)',
            'description' => 'Tarjetas de prueba de elaboración propia sobre conceptos frecuentes. No es material oficial.',
            'sort_order' => 1,
        ]);
        $deck->slug = 'conceptos-clave-demostracion';
        $deck->save();

        foreach ($this->cards() as $i => [$area, $topic, $front, $back, $difficulty, $tags, $questionStart]) {
            $areaModel = Area::where('slug', Str::slug($area))->first();
            if (! $areaModel) {
                continue;
            }
            $topicModel = Topic::where('area_id', $areaModel->id)->where('slug', Str::slug($topic))->first();
            $question = $questionStart ? Question::where('statement', 'like', $questionStart.'%')->first() : null;

            $card = new Flashcard([
                'area_id' => $areaModel->id,
                'topic_id' => $topicModel?->id,
                'question_id' => $question?->id,
                'source_id' => $source?->id,
                'front' => $front,
                'back' => $back,
                'difficulty' => $difficulty,
                'tags' => $tags,
                'sort_order' => $i + 1,
            ]);
            $card->flashcard_deck_id = $deck->id;
            $card->status = Flashcard::PUBLISHED;
            $card->save();
        }

        $deck->forceFill(['is_published' => true])->save();
    }

    /** [área, tema, frente, reverso, dificultad, etiquetas, inicio del enunciado de la pregunta relacionada] */
    private function cards(): array
    {
        return [
            ['Salud pública', 'Niveles de prevención', '¿Qué busca la prevención primaria?', 'Evitar que aparezca la enfermedad, actuando sobre personas sanas (p. ej., vacunación, promoción de hábitos saludables).', 'basico', ['prevención'], 'La vacunación contra la hepatitis B'],
            ['Salud pública', 'Niveles de prevención', '¿Qué busca la prevención secundaria?', 'Detectar la enfermedad en etapas tempranas para intervenir a tiempo (p. ej., tamizaje).', 'basico', ['prevención'], 'La aplicación de un cuestionario de tamizaje'],
            ['Salud pública', 'Niveles de prevención', '¿Qué busca la prevención terciaria?', 'Reducir complicaciones, secuelas y discapacidad cuando la enfermedad ya está establecida (p. ej., rehabilitación).', 'basico', ['prevención'], null],
            ['Salud pública', 'Niveles de prevención', '¿Qué es la prevención cuaternaria?', 'Evitar intervenciones innecesarias y el daño causado por el propio sistema de salud (iatrogenia).', 'intermedio', ['prevención'], null],
            ['Salud mental', 'Políticas y normativa de salud mental', '¿Qué número tiene la Ley de Salud Mental del Perú (2019)?', 'Ley N.° 30947.', 'basico', ['normativa'], '¿Cuál es la Ley de Salud Mental del Perú'],
            ['Salud mental', 'Modelo de atención comunitaria', '¿Qué es un Centro de Salud Mental Comunitario (CSMC)?', 'Establecimiento especializado del primer nivel de atención que brinda atención ambulatoria en salud mental y articula el trabajo con la comunidad.', 'intermedio', ['modelo comunitario'], 'En el modelo de atención comunitaria'],
            ['Psicología clínica', 'Enfoques psicoterapéuticos', 'Tríada cognitiva de Beck', 'Visión negativa de uno mismo, del mundo y del futuro; característica de la depresión.', 'basico', ['cognitivo-conductual', 'depresión'], 'En el modelo cognitivo de la depresión'],
            ['Psicología del desarrollo', 'Teorías del desarrollo cognitivo', 'Estadios de Piaget (en orden)', 'Sensoriomotor → preoperacional → operaciones concretas → operaciones formales.', 'basico', ['Piaget'], null],
            ['Psicología del desarrollo', 'Teorías del desarrollo cognitivo', '¿En qué estadio de Piaget se consolida la conservación?', 'En el de operaciones concretas (aprox. 7-11 años).', 'basico', ['Piaget'], 'Según Jean Piaget'],
            ['Psicología del desarrollo', 'Desarrollo socioafectivo', 'Crisis psicosocial de la adolescencia según Erikson', 'Identidad frente a confusión de roles.', 'basico', ['Erikson'], 'Según la teoría psicosocial de Erik Erikson'],
            ['Evaluación psicológica', 'Psicometría', '¿Qué estima el método test-retest?', 'La confiabilidad entendida como estabilidad temporal de las puntuaciones.', 'intermedio', ['confiabilidad'], 'Al aplicar el mismo test'],
            ['Evaluación psicológica', 'Psicometría', '¿Qué estima el alfa de Cronbach?', 'La consistencia interna de una escala (homogeneidad de sus ítems).', 'intermedio', ['confiabilidad'], 'El coeficiente alfa de Cronbach'],
            ['Investigación y estadística', 'Estadística descriptiva', '¿Qué medida de tendencia central es más sensible a los valores extremos?', 'La media aritmética. La mediana y la moda son más resistentes.', 'basico', ['tendencia central'], '¿Cuál de las siguientes medidas de tendencia central'],
            ['Investigación y estadística', 'Metodología de la investigación', 'Niveles de medición (de menor a mayor información)', 'Nominal → ordinal → de intervalo → de razón.', 'basico', ['medición'], 'Las respuestas de una escala tipo Likert'],
            ['Gestión de servicios de salud', 'Calidad y mejora continua', '¿Qué significa PHVA?', 'Planificar, Hacer, Verificar y Actuar: el ciclo de mejora continua de Deming.', 'basico', ['calidad'], 'El ciclo de mejora continua de Deming'],
        ];
    }
}
