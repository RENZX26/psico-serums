<?php

namespace App\Support;

use App\Enums\Difficulty;
use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Enums\SourceType;
use App\Enums\VerificationStatus;
use App\Models\Area;
use App\Models\Question;
use App\Models\Source;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa preguntas desde un CSV (Excel → "Guardar como CSV").
 * Primero valida todo el archivo; solo si no hay errores se puede importar.
 * Las preguntas importadas entran como "En revisión" y "No publicada".
 */
class QuestionImporter
{
    public const LABELS = ['A', 'B', 'C', 'D', 'E'];

    public const COLUMNS = [
        'area', 'tema', 'subtema', 'dificultad', 'enunciado',
        'a', 'b', 'c', 'd', 'e', 'correcta', 'explicacion',
        'fuente', 'procedencia',
    ];

    public const REQUIRED = ['area', 'tema', 'dificultad', 'enunciado', 'a', 'b', 'correcta', 'explicacion'];

    public const MAX_ROWS = 1000;

    /**
     * @return array{rows: list<array>, errors: array<int, list<string>>, warnings: array<int, list<string>>, new_topics: list<string>, new_sources: list<string>}
     */
    public function parse(string $path): array
    {
        $content = file_get_contents($path) ?: '';
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // BOM
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\n|\r/', $content);
        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        $result = ['rows' => [], 'errors' => [], 'warnings' => [], 'new_topics' => [], 'new_sources' => []];

        if (! $header) {
            $result['errors'][0] = ['El archivo está vacío.'];

            return $result;
        }

        $header = array_map(fn ($h) => Str::of((string) $h)->trim()->lower()->ascii()->replace([' ', '-'], '_')->toString(), $header);
        $missing = array_diff(self::REQUIRED, $header);
        if ($missing) {
            $result['errors'][0] = ['Faltan columnas obligatorias: '.implode(', ', $missing).'. Descarga la plantilla para ver el formato.'];

            return $result;
        }

        $areas = Area::all()->keyBy(fn (Area $a) => $this->key($a->name));
        $areasBySlug = Area::all()->keyBy('slug');
        $existingHashes = Question::pluck('content_hash')->flip();
        $seenHashes = [];
        $newTopics = [];
        $newSources = [];
        $sources = Source::all()->keyBy(fn (Source $s) => $this->key($s->title));

        $line = 1;
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($data === [null] || count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // fila vacía
            }
            if (count($result['rows']) >= self::MAX_ROWS) {
                $result['errors'][$line] = ['Se alcanzó el máximo de '.self::MAX_ROWS.' filas por archivo.'];
                break;
            }

            $row = [];
            foreach ($header as $i => $col) {
                $row[$col] = trim((string) ($data[$i] ?? ''));
            }

            $errors = [];
            $warnings = [];

            foreach (self::REQUIRED as $col) {
                if ($row[$col] === '') {
                    $errors[] = "La columna «{$col}» está vacía.";
                }
            }

            $area = $areas->get($this->key($row['area'])) ?? $areasBySlug->get(Str::slug($row['area']));
            if ($row['area'] !== '' && ! $area) {
                $errors[] = "El área «{$row['area']}» no existe. Créala primero en Áreas y temas.";
            }

            $difficulty = Difficulty::fromLoose($row['dificultad']);
            if ($row['dificultad'] !== '' && ! $difficulty) {
                $errors[] = 'Dificultad no válida: usa básico, intermedio o avanzado.';
            }

            $alternatives = [];
            foreach (self::LABELS as $label) {
                $text = $row[strtolower($label)] ?? '';
                if ($text !== '') {
                    $alternatives[$label] = $text;
                }
            }
            $correct = strtoupper($row['correcta']);
            if ($row['correcta'] !== '' && ! isset($alternatives[$correct])) {
                $errors[] = "La respuesta correcta «{$row['correcta']}» no coincide con ninguna alternativa con texto.";
            }
            $labelsWithText = array_keys($alternatives);
            $expected = array_slice(self::LABELS, 0, count($labelsWithText));
            if ($labelsWithText !== $expected) {
                $errors[] = 'Las alternativas deben llenarse en orden, sin dejar huecos (A, B, C…).';
            }

            $hash = Question::hashStatement($row['enunciado']);
            if ($row['enunciado'] !== '') {
                if ($existingHashes->has($hash)) {
                    $warnings[] = 'Posible duplicado: ya existe una pregunta con el mismo enunciado.';
                }
                if (isset($seenHashes[$hash])) {
                    $warnings[] = "Posible duplicado de la fila {$seenHashes[$hash]} de este archivo.";
                }
                $seenHashes[$hash] ??= $line;
            }

            if ($area && $row['tema'] !== '') {
                $topicKey = $area->name.' › '.$row['tema'];
                if (! $this->findTopic($area, $row['tema'])) {
                    $newTopics[$topicKey] = true;
                }
                if (($row['subtema'] ?? '') !== '' && ! $this->findTopic($area, $row['subtema'], $row['tema'])) {
                    $newTopics[$topicKey.' › '.$row['subtema']] = true;
                }
            }
            if (($row['fuente'] ?? '') !== '' && ! $sources->has($this->key($row['fuente']))) {
                $newSources[$row['fuente']] = true;
            }

            if ($errors) {
                $result['errors'][$line] = $errors;
            }
            if ($warnings) {
                $result['warnings'][$line] = $warnings;
            }

            $result['rows'][] = [
                'line' => $line,
                'area_id' => $area?->id,
                'tema' => $row['tema'],
                'subtema' => $row['subtema'] ?? '',
                'difficulty' => $difficulty?->value,
                'statement' => $row['enunciado'],
                'alternatives' => $alternatives,
                'correct' => $correct,
                'explanation' => $row['explicacion'],
                'fuente' => $row['fuente'] ?? '',
                'provenance' => $row['procedencia'] ?? '',
            ];
        }
        fclose($handle);

        if (! $result['rows'] && ! $result['errors']) {
            $result['errors'][0] = ['El archivo no tiene filas con preguntas.'];
        }

        $result['new_topics'] = array_keys($newTopics);
        $result['new_sources'] = array_keys($newSources);

        return $result;
    }

    /** Crea las preguntas validadas. Todo o nada. */
    public function import(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $count = 0;
            foreach ($rows as $row) {
                $area = Area::findOrFail($row['area_id']);
                $topic = $this->findTopic($area, $row['tema']) ?? $this->createTopic($area, $row['tema']);
                $subtopic = null;
                if ($row['subtema'] !== '') {
                    $subtopic = $this->findTopic($area, $row['subtema'], $row['tema'])
                        ?? $this->createTopic($area, $row['subtema'], $topic);
                }
                $source = null;
                if ($row['fuente'] !== '') {
                    $source = Source::whereRaw('LOWER(title) = ?', [mb_strtolower($row['fuente'])])->first()
                        ?? Source::create(['title' => $row['fuente'], 'type' => SourceType::Other]);
                }

                $question = new Question([
                    'area_id' => $area->id,
                    'topic_id' => $topic->id,
                    'subtopic_id' => $subtopic?->id,
                    'source_id' => $source?->id,
                    'type' => Question::TYPE_SINGLE,
                    'statement' => $row['statement'],
                    'explanation' => $row['explanation'],
                    'difficulty' => $row['difficulty'],
                    'provenance' => $row['provenance'] ?: null,
                    'verification_status' => VerificationStatus::Unverified,
                    'editorial_status' => EditorialStatus::InReview,
                    'publication_status' => PublicationStatus::Unpublished,
                ]);
                $question->created_by = auth()->id();
                $question->updated_by = auth()->id();
                $question->save();

                $i = 0;
                foreach ($row['alternatives'] as $label => $text) {
                    $question->alternatives()->create([
                        'label' => $label,
                        'text' => $text,
                        'is_correct' => $label === $row['correct'],
                        'sort_order' => $i++,
                    ]);
                }
                $count++;
            }

            Audit::record('preguntas.importar', null, "Importó {$count} preguntas desde CSV.");

            return $count;
        });
    }

    /** Contenido de la plantilla CSV con una fila de ejemplo. */
    public static function template(): string
    {
        $example = [
            'Psicología del desarrollo', 'Teorías del desarrollo cognitivo', 'Piaget', 'básico',
            'Según Piaget, ¿en qué estadio se consolida la noción de conservación de la materia?',
            'Sensoriomotor', 'Preoperacional', 'Operaciones concretas', 'Operaciones formales', '',
            'C', 'La conservación se consolida en el estadio de operaciones concretas (aprox. 7-11 años).',
            'Elaboración propia', '',
        ];

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::COLUMNS, ';', '"', '');
        fputcsv($out, $example, ';', '"', '');
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    private function key(string $value): string
    {
        return Str::of($value)->lower()->ascii()->squish()->toString();
    }

    private function findTopic(Area $area, string $name, ?string $parentName = null): ?Topic
    {
        if ($parentName === null) {
            return Topic::where('area_id', $area->id)->whereNull('parent_id')->where('slug', Str::slug($name))->first()
                ?? Topic::where('area_id', $area->id)->whereNull('parent_id')->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])->first();
        }

        $parent = $this->findTopic($area, $parentName);
        if (! $parent) {
            return null;
        }

        return Topic::where('parent_id', $parent->id)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])->first();
    }

    private function createTopic(Area $area, string $name, ?Topic $parent = null): Topic
    {
        return Topic::create([
            'area_id' => $area->id,
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => $this->uniqueSlug($area, $name),
        ]);
    }

    private function uniqueSlug(Area $area, string $name): string
    {
        $base = Str::slug($name) ?: 'tema';
        $slug = $base;
        $i = 2;
        while (Topic::where('area_id', $area->id)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
