<?php

namespace App\Support;

use App\Enums\VerificationStatus;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Aplica la clave de respuestas oficial del MINSA a un examen cargado con una
 * clave propuesta. Corrige la alternativa correcta donde no coincide, marca las
 * preguntas como «oficial verificada» y quita el aviso de clave propuesta.
 */
class OfficialKey
{
    public const EXAMS = [
        '2025-I' => ['file' => 'minsa_2025_I.json', 'date' => '06/04/2025', 'source' => 'Examen SERUMS 2025-I Psicología (MINSA)'],
        '2025-II' => ['file' => 'minsa_2025_II.json', 'date' => '24/08/2025', 'source' => 'Examen SERUMS 2025-II Psicología (MINSA)'],
    ];

    public const PROPOSED_NOTE = 'Clave propuesta, aún no contrastada con la clave oficial del MINSA.';

    public const LOW_CONFIDENCE_NOTE = 'Certeza baja: conviene revisarla con prioridad.';

    public const REWRITE_NOTE = 'La explicación anterior defendía otra alternativa y está pendiente de redactarse de nuevo.';

    public static function proposedExplanation(string $explanation, bool $lowConfidence): string
    {
        $note = self::PROPOSED_NOTE.($lowConfidence ? ' '.self::LOW_CONFIDENCE_NOTE : '');

        return "⚠️ {$note}\n\n{$explanation}";
    }

    /** Normaliza la clave: acepta "ABCD…", "A B C…", "1A,2B…" o "1-A 2-B…". */
    public static function parseKeys(string $raw, int $expected): array
    {
        $raw = strtoupper($raw);
        if (preg_match_all('/(\d{1,3})\s*[-.):]?\s*([A-E])/', $raw, $m, PREG_SET_ORDER) && count($m) >= $expected) {
            $keys = [];
            foreach ($m as [, $n, $letter]) {
                $keys[(int) $n] = $letter;
            }
            ksort($keys);
        } else {
            $letters = preg_replace('/[^A-E]/', '', $raw);
            $keys = [];
            foreach (str_split($letters) as $i => $letter) {
                $keys[$i + 1] = $letter;
            }
        }

        if (array_keys($keys) !== range(1, $expected)) {
            throw new InvalidArgumentException('Se esperaban '.$expected.' respuestas (1 a '.$expected.') y se recibieron '.count($keys).'.');
        }

        return $keys;
    }

    /**
     * @return array{changed: list<array>, confirmed: int}
     */
    public function apply(string $call, array $keys, bool $dryRun = false): array
    {
        $exam = Exam::where('call', $call)->where('document_type', 'examen_oficial')->firstOrFail();
        $questions = $exam->questions()->with('alternatives')->get();
        if ($questions->count() !== count($keys)) {
            throw new InvalidArgumentException("El examen {$call} tiene {$questions->count()} preguntas y la clave trae ".count($keys).'.');
        }

        $result = ['changed' => [], 'confirmed' => 0];

        $run = function () use ($questions, $keys, $exam, $dryRun, &$result) {
            foreach ($questions as $question) {
                $n = (int) $question->pivot->position;
                $official = $keys[$n];
                $correct = $question->alternatives->firstWhere('is_correct', true);
                $target = $question->alternatives->firstWhere('label', $official)
                    ?? throw new InvalidArgumentException("La pregunta {$n} no tiene alternativa {$official}.");

                $matches = $correct?->id === $target->id;
                if ($matches) {
                    $result['confirmed']++;
                } else {
                    $result['changed'][] = [
                        'n' => $n, 'id' => $question->id,
                        'antes' => $correct?->label, 'oficial' => $official,
                        'texto' => $target->text,
                    ];
                }

                if ($dryRun) {
                    continue;
                }

                if (! $matches) {
                    $question->alternatives()->update(['is_correct' => false]);
                    $target->forceFill(['is_correct' => true])->save();
                }
                $question->explanation = $this->officialExplanation((string) $question->explanation, $matches, $official, $target->text);
                $question->verification_status = VerificationStatus::OfficialVerified;
                if ($question->isDirty('explanation') || ! $matches) {
                    $question->version = $question->version + 1;
                }
                $question->save();
            }

            if (! $dryRun) {
                $exam->forceFill(['verification_status' => VerificationStatus::OfficialVerified])->save();
                Audit::record('examen.clave_oficial', $exam,
                    "Clave oficial aplicada: {$result['confirmed']} confirmadas, ".count($result['changed']).' corregidas.');
            }
        };

        $dryRun ? $run() : DB::transaction($run);

        return $result;
    }

    private function officialExplanation(string $current, bool $matches, string $label, string $text): string
    {
        $body = trim(preg_replace('/^⚠️[^\n]*\n*/u', '', $current));

        if ($matches) {
            return "✅ Respuesta confirmada con la clave oficial del MINSA.\n\n{$body}";
        }

        return "✅ Respuesta según la clave oficial del MINSA: {$label}) {$text}.\n\n".self::REWRITE_NOTE;
    }
}
