<?php

namespace App\Support;

use App\Enums\Difficulty;
use App\Enums\SourceType;
use App\Models\Area;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\Source;
use App\Models\Topic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa flashcards desde CSV. Valida todo antes de guardar; las tarjetas
 * entran como «No publicada» para revisarlas antes de mostrarlas.
 */
class FlashcardImporter
{
    public const COLUMNS = ['mazo', 'area', 'tema', 'frente', 'reverso', 'dificultad', 'etiquetas', 'fuente'];

    public const REQUIRED = ['mazo', 'area', 'frente', 'reverso'];

    public const MAX_ROWS = 2000;

    public function parse(string $path): array
    {
        $content = file_get_contents($path) ?: '';
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $result = ['rows' => [], 'errors' => [], 'warnings' => [], 'new_decks' => [], 'new_topics' => []];
        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        if (! $header) {
            $result['errors'][0] = ['El archivo está vacío.'];

            return $result;
        }
        $header = array_map(fn ($h) => Str::of((string) $h)->trim()->lower()->ascii()->replace([' ', '-'], '_')->toString(), $header);
        if ($missing = array_diff(self::REQUIRED, $header)) {
            $result['errors'][0] = ['Faltan columnas obligatorias: '.implode(', ', $missing).'. Descarga la plantilla para ver el formato.'];

            return $result;
        }

        $areas = Area::all();
        $findArea = fn (string $v) => $areas->first(fn ($a) => $this->key($a->name) === $this->key($v) || $a->slug === Str::slug($v));
        $decks = FlashcardDeck::pluck('title')->map(fn ($t) => $this->key($t))->flip();
        $existing = Flashcard::pluck('front')->map(fn ($f) => $this->key($f))->flip();
        $seen = [];
        $line = 1;

        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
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
            $area = $row['area'] !== '' ? $findArea($row['area']) : null;
            if ($row['area'] !== '' && ! $area) {
                $errors[] = "El área «{$row['area']}» no existe.";
            }
            $difficulty = ($row['dificultad'] ?? '') === '' ? Difficulty::Intermediate : Difficulty::fromLoose($row['dificultad']);
            if (! $difficulty) {
                $errors[] = 'Dificultad no válida: usa básico, intermedio o avanzado.';
            }
            if (mb_strlen($row['frente']) > 2000 || mb_strlen($row['reverso']) > 4000) {
                $errors[] = 'El texto es demasiado largo (frente máx. 2000, reverso máx. 4000 caracteres).';
            }

            $k = $this->key($row['frente']);
            if ($k !== '' && $existing->has($k)) {
                $warnings[] = 'Posible duplicado: ya existe una tarjeta con el mismo frente.';
            }
            if ($k !== '' && isset($seen[$k])) {
                $warnings[] = "Posible duplicado de la fila {$seen[$k]}.";
            }
            $seen[$k] ??= $line;

            if ($row['mazo'] !== '' && ! $decks->has($this->key($row['mazo']))) {
                $result['new_decks'][$row['mazo']] = true;
            }
            if ($area && ($row['tema'] ?? '') !== '' && ! $this->findTopic($area, $row['tema'])) {
                $result['new_topics'][$area->name.' › '.$row['tema']] = true;
            }

            if ($errors) {
                $result['errors'][$line] = $errors;
            }
            if ($warnings) {
                $result['warnings'][$line] = $warnings;
            }

            $result['rows'][] = [
                'line' => $line,
                'mazo' => $row['mazo'],
                'area_id' => $area?->id,
                'tema' => $row['tema'] ?? '',
                'front' => $row['frente'],
                'back' => $row['reverso'],
                'difficulty' => $difficulty?->value,
                'tags' => collect(explode(',', $row['etiquetas'] ?? ''))->map(fn ($t) => trim($t))->filter()->values()->all(),
                'fuente' => $row['fuente'] ?? '',
            ];
        }
        fclose($handle);

        if (! $result['rows'] && ! $result['errors']) {
            $result['errors'][0] = ['El archivo no tiene filas con tarjetas.'];
        }
        $result['new_decks'] = array_keys($result['new_decks']);
        $result['new_topics'] = array_keys($result['new_topics']);

        return $result;
    }

    public function import(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $count = 0;
            foreach ($rows as $row) {
                $area = Area::findOrFail($row['area_id']);
                $deck = FlashcardDeck::whereRaw('LOWER(title) = ?', [mb_strtolower($row['mazo'])])->first();
                if (! $deck) {
                    $deck = new FlashcardDeck(['title' => $row['mazo'], 'area_id' => $area->id]);
                    $deck->created_by = auth()->id();
                    $deck->save();
                }
                $topic = null;
                if ($row['tema'] !== '') {
                    $topic = $this->findTopic($area, $row['tema']) ?? Topic::create([
                        'area_id' => $area->id,
                        'name' => $row['tema'],
                        'slug' => $this->uniqueTopicSlug($area, $row['tema']),
                    ]);
                }
                $source = null;
                if ($row['fuente'] !== '') {
                    $source = Source::whereRaw('LOWER(title) = ?', [mb_strtolower($row['fuente'])])->first()
                        ?? Source::create(['title' => $row['fuente'], 'type' => SourceType::Other]);
                }

                $card = new Flashcard([
                    'area_id' => $area->id,
                    'topic_id' => $topic?->id,
                    'source_id' => $source?->id,
                    'front' => $row['front'],
                    'back' => $row['back'],
                    'difficulty' => $row['difficulty'],
                    'tags' => $row['tags'] ?: null,
                ]);
                $card->flashcard_deck_id = $deck->id;
                $card->status = Flashcard::UNPUBLISHED;
                $card->sort_order = (int) $deck->cards()->max('sort_order') + 1;
                $card->created_by = auth()->id();
                $card->save();
                $count++;
            }

            Audit::record('flashcards.importar', null, "Importó {$count} flashcards desde CSV.");

            return $count;
        });
    }

    public static function template(): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::COLUMNS, ';', '"', '');
        fputcsv($out, [
            'Psicometría básica', 'Evaluación psicológica', 'Psicometría',
            '¿Qué estima el método test-retest?', 'La confiabilidad como estabilidad temporal de las puntuaciones.',
            'básico', 'confiabilidad, psicometría', 'Elaboración propia',
        ], ';', '"', '');
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    private function key(string $v): string
    {
        return Str::of($v)->lower()->ascii()->squish()->toString();
    }

    private function findTopic(Area $area, string $name): ?Topic
    {
        return Topic::where('area_id', $area->id)
            ->where(fn ($q) => $q->where('slug', Str::slug($name))->orWhereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))]))
            ->first();
    }

    private function uniqueTopicSlug(Area $area, string $name): string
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
