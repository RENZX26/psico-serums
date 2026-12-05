<?php

namespace Database\Seeders;

use App\Enums\Difficulty;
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
use App\Support\OfficialKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Carga el material real de estudio (database/data/serums):
 *
 *  - Exámenes SERUMS Psicología 2025-I y 2025-II publicados por el MINSA, con
 *    enunciados, alternativas y clave oficiales (campo `clave_oficial` del JSON).
 *    Si un examen no trae `clave_oficial`, se carga la `clave_propuesta` con un
 *    aviso, y la oficial se aplica después con `php artisan serums:clave`.
 *    Si las preguntas ya estaban instaladas con la clave propuesta, se actualizan
 *    a la oficial (respuesta, explicación y verificación).
 *  - Balotario de 200 preguntas generado con IA (ChatGPT) según el temario.
 *    El administrador lo dio por verificado (estado «Verificada», no oficial).
 *
 * Se puede ejecutar varias veces: no duplica preguntas (compara el enunciado).
 *   php artisan db:seed --class=MaterialSerumsSeeder
 */
class MaterialSerumsSeeder extends Seeder
{
    public const DATA_DIR = 'data/serums';

    public function run(): void
    {
        DB::transaction(function () {
            foreach (OfficialKey::EXAMS as $call => $info) {
                $this->seedMinsaExam($call, $info);
            }
            $this->seedAiBank();
        });
    }

    private function seedMinsaExam(string $call, array $info): void
    {
        $source = Source::firstOrCreate(
            ['title' => $info['source']],
            [
                'type' => SourceType::OfficialExam,
                'author' => 'Ministerio de Salud del Perú (MINSA)',
                'year' => 2025,
                'reference' => "Evaluación para el SERUMS {$call}, Psicología, aplicada el {$info['date']}.",
                'url' => 'https://www.gob.pe/institucion/minsa/informes-publicaciones',
                'usage_rights' => 'Documento público difundido por el MINSA.',
            ]
        );

        $exam = Exam::firstOrCreate(
            ['call' => $call, 'document_type' => ExamDocumentType::Official->value, 'career' => 'Psicología'],
            [
                'title' => "SERUMS {$call} · Psicología (MINSA)",
                'year' => 2025,
                'source_id' => $source->id,
                'verification_status' => VerificationStatus::Unverified,
                'description' => "Examen real de la Evaluación para el SERUMS {$call} (Psicología), aplicado por el MINSA el {$info['date']}. "
                    .'Enunciados y alternativas oficiales. Mientras no se cargue la clave oficial del MINSA, '
                    .'las respuestas correctas son una propuesta y pueden contener errores.',
            ]
        );

        $items = $this->load($info['file']);
        $hasOfficialKey = collect($items)->every(fn ($item) => ! empty($item['clave_oficial']));
        $position = 0;
        $upgraded = 0;
        foreach ($items as $item) {
            $position++;
            $question = $this->findExisting($item['enunciado']);
            if ($question && $hasOfficialKey && $this->upgradeToOfficial($question, $item)) {
                $upgraded++;
            }
            $question ??= $this->createQuestion($item, $hasOfficialKey ? [
                'source_id' => $source->id,
                'provenance' => "SERUMS {$call} · MINSA · pregunta {$item['n']}",
                'explanation' => $item['explicacion'],
                'correct' => $item['clave_oficial'],
                'verification' => VerificationStatus::OfficialVerified,
            ] : [
                'source_id' => $source->id,
                'provenance' => "SERUMS {$call} · MINSA · pregunta {$item['n']}",
                'explanation' => OfficialKey::proposedExplanation($item['explicacion'], $item['certeza'] === 'baja'),
                'correct' => $item['clave_propuesta'],
            ]);

            if (! $exam->questions()->whereKey($question->id)->exists()) {
                $exam->questions()->attach($question->id, ['position' => $position]);
            }
        }

        $exam->forceFill(['is_published' => true] + ($hasOfficialKey
            ? ['verification_status' => VerificationStatus::OfficialVerified, 'description' => $this->officialDescription($call, $info)]
            : []))->save();
        $this->command?->info("{$exam->title}: {$exam->questions()->count()} preguntas"
            .($hasOfficialKey ? ', clave oficial' : ', clave propuesta')
            .($upgraded ? " ({$upgraded} actualizadas a la clave oficial)" : '').'.');
    }

    private function officialDescription(string $call, array $info): string
    {
        return "Examen real de la Evaluación para el SERUMS {$call} (Psicología), aplicado por el MINSA el {$info['date']}. "
            .'Enunciados, alternativas y respuestas correctas según la clave oficial publicada por el MINSA.';
    }

    /**
     * Pasa a la clave oficial una pregunta instalada con la clave propuesta.
     * No toca preguntas ya verificadas (pudieron editarse a mano en el panel).
     */
    private function upgradeToOfficial(Question $question, array $item): bool
    {
        if ($question->verification_status === VerificationStatus::OfficialVerified) {
            return false;
        }

        $question->load('alternatives');
        $target = $question->alternatives->firstWhere('label', $item['clave_oficial']);
        if (! $target) {
            return false;
        }
        if (! $target->is_correct) {
            $question->alternatives()->update(['is_correct' => false]);
            $target->forceFill(['is_correct' => true])->save();
        }

        $question->explanation = $item['explicacion'];
        $question->verification_status = VerificationStatus::OfficialVerified;
        $question->version = $question->version + 1;
        $question->save();

        return true;
    }

    private function seedAiBank(): void
    {
        $source = Source::firstOrCreate(
            ['title' => 'Balotario SERUMS Psicología generado con IA (ChatGPT)'],
            [
                'type' => SourceType::Other,
                'reference' => 'Banco de 200 preguntas generado con ChatGPT a partir del temario SERUMS y el formato de los exámenes del MINSA. Revisado y aprobado por el administrador.',
            ]
        );

        $created = 0;
        $verified = 0;
        foreach ($this->load('balotario_ia.json') as $item) {
            if ($existing = $this->findExisting($item['enunciado'])) {
                // Instalaciones anteriores lo cargaron «Sin verificar».
                if ($existing->source_id === $source->id && $existing->verification_status === VerificationStatus::Unverified) {
                    $existing->forceFill(['verification_status' => VerificationStatus::Verified])->save();
                    $verified++;
                }

                continue;
            }
            $this->createQuestion($item, [
                'source_id' => $source->id,
                'provenance' => "Balotario IA · {$item['bloque_original']} · n.º {$item['n']}",
                'explanation' => $item['explicacion'],
                'correct' => $item['clave'],
                'verification' => VerificationStatus::Verified,
            ]);
            $created++;
        }
        $this->command?->info("Balotario IA: {$created} preguntas nuevas".($verified ? ", {$verified} marcadas como verificadas" : '').'.');
    }

    private function createQuestion(array $item, array $extra): Question
    {
        $area = Area::where('name', $item['area'])->first()
            ?? throw new RuntimeException("Falta el área «{$item['area']}». Ejecuta primero CatalogSeeder.");
        $topic = Topic::firstOrCreate(
            ['area_id' => $area->id, 'parent_id' => null, 'slug' => Str::slug($item['tema'])],
            ['name' => $item['tema'], 'sort_order' => 50]
        );

        $question = new Question([
            'area_id' => $area->id,
            'topic_id' => $topic->id,
            'source_id' => $extra['source_id'],
            'type' => Question::TYPE_SINGLE,
            'statement' => $item['enunciado'],
            'explanation' => $extra['explanation'],
            'difficulty' => Difficulty::fromLoose($item['dificultad']) ?? Difficulty::Intermediate,
            'provenance' => $extra['provenance'],
            'verification_status' => $extra['verification'] ?? VerificationStatus::Unverified,
            'editorial_status' => EditorialStatus::Approved,
            'publication_status' => PublicationStatus::Published,
        ]);
        $question->reviewed_at = now();
        $question->published_at = now();
        $question->save();

        $order = 0;
        foreach ($item['alternativas'] as $label => $text) {
            $question->alternatives()->create([
                'label' => $label,
                'text' => $text,
                'is_correct' => $label === $extra['correct'],
                'sort_order' => $order++,
            ]);
        }

        return $question;
    }

    private function findExisting(string $statement): ?Question
    {
        return Question::where('content_hash', Question::hashStatement($statement))->first();
    }

    private function load(string $file): array
    {
        $path = database_path(self::DATA_DIR.'/'.$file);
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            throw new RuntimeException("No se pudo leer {$path}.");
        }

        return $data;
    }
}
