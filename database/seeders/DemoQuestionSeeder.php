<?php

namespace Database\Seeders;

use App\Enums\EditorialStatus;
use App\Enums\ExamDocumentType;
use App\Enums\PublicationStatus;
use App\Enums\SourceType;
use App\Enums\VerificationStatus;
use App\Models\Area;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Source;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Preguntas de demostración de elaboración propia, para probar la plataforma.
 * No son preguntas oficiales del SERUMS. Revísalas (o elimínalas) antes de
 * abrir la plataforma a estudiantes.
 */
class DemoQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $source = Source::firstOrCreate(
            ['title' => 'Preguntas de demostración — elaboración propia'],
            [
                'type' => SourceType::Own,
                'author' => 'Equipo PSICO SERUMS',
                'year' => 2026,
                'usage_rights' => 'Contenido propio para pruebas. Requiere revisión académica antes de uso en producción.',
            ]
        );

        foreach ($this->questions() as $q) {
            $area = Area::where('slug', Str::slug($q['area']))->firstOrFail();
            $topic = Topic::where('area_id', $area->id)->where('slug', Str::slug($q['topic']))->firstOrFail();

            if (Question::where('content_hash', Question::hashStatement($q['statement']))->exists()) {
                continue;
            }

            $question = new Question([
                'area_id' => $area->id,
                'topic_id' => $topic->id,
                'source_id' => $source->id,
                'type' => Question::TYPE_SINGLE,
                'statement' => $q['statement'],
                'explanation' => $q['explanation'],
                'difficulty' => $q['difficulty'],
                'verification_status' => VerificationStatus::Own,
                'editorial_status' => EditorialStatus::Approved,
                'publication_status' => PublicationStatus::Published,
            ]);
            $question->published_at = now();
            $question->reviewed_at = now();
            $question->save();

            $i = 0;
            foreach ($q['alternatives'] as $label => $text) {
                $question->alternatives()->create([
                    'label' => $label,
                    'text' => $text,
                    'is_correct' => $label === $q['correct'],
                    'justification' => $q['justifications'][$label] ?? null,
                    'sort_order' => $i++,
                ]);
            }
        }

        $this->seedDemoExam($source);
    }

    /** Evaluación de demostración (simulacro propio, no oficial) con las preguntas anteriores. */
    private function seedDemoExam(Source $source): void
    {
        $exam = Exam::firstOrCreate(
            ['slug' => 'simulacro-de-demostracion'],
            [
                'title' => 'Simulacro de demostración',
                'year' => 2026,
                'career' => 'Psicología',
                'document_type' => ExamDocumentType::OwnMock,
                'verification_status' => VerificationStatus::Own,
                'source_id' => $source->id,
                'description' => 'Evaluación de prueba con preguntas de elaboración propia. No es un examen oficial del SERUMS.',
                'duration_minutes' => 20,
            ]
        );

        if ($exam->questions()->exists()) {
            return;
        }

        $ids = Question::where('source_id', $source->id)->orderBy('id')->pluck('id');
        foreach ($ids as $i => $id) {
            $exam->questions()->attach($id, ['position' => $i + 1]);
        }
        $exam->forceFill(['is_published' => true])->save();
    }

    private function questions(): array
    {
        return [
            [
                'area' => 'Salud pública', 'topic' => 'Niveles de prevención', 'difficulty' => 'basico',
                'statement' => 'La vacunación contra la hepatitis B en recién nacidos es un ejemplo de:',
                'alternatives' => ['A' => 'Prevención primaria', 'B' => 'Prevención secundaria', 'C' => 'Prevención terciaria', 'D' => 'Prevención cuaternaria'],
                'correct' => 'A',
                'explanation' => 'La prevención primaria actúa antes de que aparezca la enfermedad, reduciendo su incidencia. La vacunación protege a personas sanas frente a una infección futura.',
                'justifications' => [
                    'B' => 'La prevención secundaria busca detectar la enfermedad en etapas tempranas (por ejemplo, el tamizaje).',
                    'C' => 'La prevención terciaria reduce complicaciones y secuelas cuando la enfermedad ya está establecida (rehabilitación).',
                    'D' => 'La prevención cuaternaria evita intervenciones innecesarias y el daño iatrogénico.',
                ],
            ],
            [
                'area' => 'Salud pública', 'topic' => 'Niveles de prevención', 'difficulty' => 'intermedio',
                'statement' => 'La aplicación de un cuestionario de tamizaje de depresión a usuarios de un centro de salud, para identificar casos en etapa temprana, corresponde a:',
                'alternatives' => ['A' => 'Promoción de la salud', 'B' => 'Prevención primaria', 'C' => 'Prevención secundaria', 'D' => 'Prevención terciaria'],
                'correct' => 'C',
                'explanation' => 'El tamizaje busca detectar precozmente una condición ya presente, aunque no haya sido diagnosticada, para intervenir a tiempo. Eso define a la prevención secundaria.',
                'justifications' => [],
            ],
            [
                'area' => 'Salud mental', 'topic' => 'Políticas y normativa de salud mental', 'difficulty' => 'basico',
                'statement' => '¿Cuál es la Ley de Salud Mental del Perú, promulgada en 2019?',
                'alternatives' => ['A' => 'Ley N.° 26842', 'B' => 'Ley N.° 30947', 'C' => 'Ley N.° 29414', 'D' => 'Ley N.° 30364'],
                'correct' => 'B',
                'explanation' => 'La Ley N.° 30947, Ley de Salud Mental, establece el marco legal para garantizar el acceso a servicios de salud mental con enfoque comunitario.',
                'justifications' => [
                    'A' => 'La Ley N.° 26842 es la Ley General de Salud.',
                    'C' => 'La Ley N.° 29414 establece los derechos de las personas usuarias de los servicios de salud.',
                    'D' => 'La Ley N.° 30364 trata sobre la prevención, sanción y erradicación de la violencia contra las mujeres y los integrantes del grupo familiar.',
                ],
            ],
            [
                'area' => 'Salud mental', 'topic' => 'Modelo de atención comunitaria', 'difficulty' => 'intermedio',
                'statement' => 'En el modelo de atención comunitaria de salud mental del Perú, el establecimiento especializado del primer nivel de atención que brinda atención ambulatoria a personas con problemas de salud mental es:',
                'alternatives' => ['A' => 'El hospital psiquiátrico', 'B' => 'El Centro de Salud Mental Comunitario', 'C' => 'La unidad de hospitalización de salud mental del hospital general', 'D' => 'El hogar protegido'],
                'correct' => 'B',
                'explanation' => 'Los Centros de Salud Mental Comunitarios (CSMC) son establecimientos especializados del primer nivel que brindan atención ambulatoria y articulan el trabajo con la comunidad y la red de servicios.',
                'justifications' => [
                    'D' => 'El hogar protegido es un servicio residencial de apoyo para personas con trastornos mentales graves que carecen de soporte familiar, no un establecimiento de atención ambulatoria.',
                ],
            ],
            [
                'area' => 'Psicología clínica', 'topic' => 'Enfoques psicoterapéuticos', 'difficulty' => 'basico',
                'statement' => 'En el modelo cognitivo de la depresión de Aaron Beck, la «tríada cognitiva» se refiere a una visión negativa de:',
                'alternatives' => ['A' => 'El pasado, el presente y el futuro', 'B' => 'Uno mismo, el mundo y el futuro', 'C' => 'La familia, la pareja y el trabajo', 'D' => 'El cuerpo, las emociones y las conductas'],
                'correct' => 'B',
                'explanation' => 'Beck describió la tríada cognitiva como el patrón de pensamiento negativo sobre uno mismo, sobre el mundo (experiencias) y sobre el futuro, característico de la depresión.',
                'justifications' => [],
            ],
            [
                'area' => 'Psicología del desarrollo', 'topic' => 'Teorías del desarrollo cognitivo', 'difficulty' => 'basico',
                'statement' => 'Según Jean Piaget, ¿en qué estadio se consolida la noción de conservación de la materia?',
                'alternatives' => ['A' => 'Sensoriomotor', 'B' => 'Preoperacional', 'C' => 'Operaciones concretas', 'D' => 'Operaciones formales'],
                'correct' => 'C',
                'explanation' => 'La conservación se adquiere en el estadio de operaciones concretas (aproximadamente entre los 7 y 11 años), cuando el niño comprende la reversibilidad de las transformaciones.',
                'justifications' => [
                    'B' => 'En el estadio preoperacional el pensamiento es centrado e irreversible, por lo que el niño aún no conserva.',
                ],
            ],
            [
                'area' => 'Psicología del desarrollo', 'topic' => 'Desarrollo socioafectivo', 'difficulty' => 'basico',
                'statement' => 'Según la teoría psicosocial de Erik Erikson, la crisis característica de la adolescencia es:',
                'alternatives' => ['A' => 'Confianza frente a desconfianza', 'B' => 'Laboriosidad frente a inferioridad', 'C' => 'Identidad frente a confusión de roles', 'D' => 'Intimidad frente a aislamiento'],
                'correct' => 'C',
                'explanation' => 'En la adolescencia la tarea central es construir una identidad coherente; si no se logra, aparece la confusión de roles.',
                'justifications' => [
                    'B' => 'Laboriosidad frente a inferioridad corresponde a la etapa escolar.',
                    'D' => 'Intimidad frente a aislamiento corresponde a la adultez temprana.',
                ],
            ],
            [
                'area' => 'Evaluación psicológica', 'topic' => 'Psicometría', 'difficulty' => 'intermedio',
                'statement' => 'Al aplicar el mismo test a un grupo en dos momentos distintos y correlacionar los puntajes, se estima principalmente:',
                'alternatives' => ['A' => 'La validez de contenido', 'B' => 'La confiabilidad como estabilidad temporal', 'C' => 'La consistencia interna', 'D' => 'La validez predictiva'],
                'correct' => 'B',
                'explanation' => 'El método test-retest estima la confiabilidad entendida como estabilidad de las puntuaciones a lo largo del tiempo.',
                'justifications' => [
                    'C' => 'La consistencia interna se estima con una sola aplicación (por ejemplo, con el alfa de Cronbach).',
                ],
            ],
            [
                'area' => 'Evaluación psicológica', 'topic' => 'Psicometría', 'difficulty' => 'intermedio',
                'statement' => 'El coeficiente alfa de Cronbach se utiliza para estimar:',
                'alternatives' => ['A' => 'La consistencia interna de una escala', 'B' => 'La validez de constructo', 'C' => 'La concordancia entre dos evaluadores', 'D' => 'La estabilidad temporal de las puntuaciones'],
                'correct' => 'A',
                'explanation' => 'El alfa de Cronbach estima el grado en que los ítems de una escala miden de manera homogénea un mismo atributo, es decir, su consistencia interna.',
                'justifications' => [
                    'C' => 'La concordancia entre evaluadores suele estimarse con el coeficiente kappa u otros índices de acuerdo.',
                ],
            ],
            [
                'area' => 'Ética y ejercicio profesional', 'topic' => 'Confidencialidad y consentimiento informado', 'difficulty' => 'intermedio',
                'statement' => '¿En cuál de las siguientes situaciones se justifica que el psicólogo limite la confidencialidad de la información de un consultante?',
                'alternatives' => ['A' => 'Cuando un familiar del consultante solicita información', 'B' => 'Cuando existe un riesgo grave e inminente para la vida del consultante o de terceros', 'C' => 'Cuando el psicólogo necesita un ejemplo para una charla pública', 'D' => 'Cuando el consultante deja de asistir a las sesiones'],
                'correct' => 'B',
                'explanation' => 'La confidencialidad es un deber central, pero admite excepciones cuando existe un riesgo grave para la vida o integridad del consultante o de otras personas, o por mandato legal. En esos casos se comparte solo la información necesaria.',
                'justifications' => [],
            ],
            [
                'area' => 'Investigación y estadística', 'topic' => 'Estadística descriptiva', 'difficulty' => 'basico',
                'statement' => '¿Cuál de las siguientes medidas de tendencia central es la más afectada por valores extremos?',
                'alternatives' => ['A' => 'La media aritmética', 'B' => 'La mediana', 'C' => 'La moda', 'D' => 'El rango intercuartílico'],
                'correct' => 'A',
                'explanation' => 'La media utiliza el valor de todas las observaciones, por lo que un valor extremo la desplaza. La mediana y la moda son más resistentes.',
                'justifications' => [
                    'D' => 'El rango intercuartílico es una medida de dispersión, no de tendencia central.',
                ],
            ],
            [
                'area' => 'Investigación y estadística', 'topic' => 'Metodología de la investigación', 'difficulty' => 'basico',
                'statement' => 'Las respuestas de una escala tipo Likert («totalmente en desacuerdo» a «totalmente de acuerdo»), tomadas ítem por ítem, corresponden a un nivel de medición:',
                'alternatives' => ['A' => 'Nominal', 'B' => 'Ordinal', 'C' => 'De intervalo', 'D' => 'De razón'],
                'correct' => 'B',
                'explanation' => 'Las opciones tienen un orden, pero no se puede asegurar que las distancias entre ellas sean iguales; por eso cada ítem Likert es ordinal.',
                'justifications' => [],
            ],
            [
                'area' => 'Gestión de servicios de salud', 'topic' => 'Calidad y mejora continua', 'difficulty' => 'basico',
                'statement' => 'El ciclo de mejora continua de Deming (PHVA) comprende las fases de:',
                'alternatives' => ['A' => 'Planificar, hacer, verificar y actuar', 'B' => 'Programar, habilitar, validar y aprobar', 'C' => 'Prevenir, hallar, vigilar y atender', 'D' => 'Proponer, hacer, valorar y archivar'],
                'correct' => 'A',
                'explanation' => 'PHVA significa Planificar, Hacer, Verificar y Actuar; es un ciclo iterativo para mejorar procesos y servicios.',
                'justifications' => [],
            ],
            [
                'area' => 'Interculturalidad y atención integral', 'topic' => 'Enfoque intercultural en salud', 'difficulty' => 'intermedio',
                'statement' => 'Aplicar el enfoque intercultural en un servicio de salud implica principalmente:',
                'alternatives' => ['A' => 'Que el usuario adopte las prácticas del sistema biomédico', 'B' => 'Reconocer, respetar y dialogar con las concepciones de salud y enfermedad de cada cultura', 'C' => 'Atender a las comunidades originarias en servicios separados', 'D' => 'Traducir los documentos sin modificar la forma de atención'],
                'correct' => 'B',
                'explanation' => 'El enfoque intercultural promueve una relación de respeto y diálogo entre los saberes de la población y el sistema de salud, adaptando la atención sin imponer una sola visión.',
                'justifications' => [
                    'D' => 'Traducir es útil, pero por sí solo no adapta la atención a las concepciones culturales del usuario.',
                ],
            ],
            [
                'area' => 'Psicología comunitaria', 'topic' => 'Participación y empoderamiento', 'difficulty' => 'intermedio',
                'statement' => 'Desde la psicología comunitaria, la comunidad se concibe principalmente como:',
                'alternatives' => ['A' => 'Receptora pasiva de los programas diseñados por especialistas', 'B' => 'Agente activo de su propia transformación', 'C' => 'Una muestra para estudios epidemiológicos', 'D' => 'Un grupo que debe ser tratado individualmente'],
                'correct' => 'B',
                'explanation' => 'La psicología comunitaria enfatiza la participación y el fortalecimiento de la comunidad para que sea protagonista de los cambios que la afectan; el profesional actúa como facilitador.',
                'justifications' => [],
            ],
        ];
    }
}
