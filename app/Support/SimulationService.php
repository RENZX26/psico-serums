<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Question;
use App\Models\SimulationAttempt;
use App\Models\SimulationItem;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crea, guarda y califica simulacros. El reloj que manda es el del servidor:
 * el navegador solo muestra la cuenta regresiva.
 */
class SimulationService
{
    /**
     * @param  array{kind: string, areas?: array, difficulty?: ?string, count?: int, minutes?: int, shuffle_questions?: bool, shuffle_alternatives?: bool, exam_id?: ?int}  $config
     */
    public function start(User $user, array $config): SimulationAttempt
    {
        $kind = $config['kind'];
        $exam = null;

        if ($kind === 'examen') {
            $exam = Exam::published()->findOrFail($config['exam_id']);
            $questions = $exam->publishedQuestions()->get();
            if ($config['shuffle_questions'] ?? false) {
                $questions = $questions->shuffle();
            }
            $minutes = $config['minutes'] ?? $exam->suggestedMinutes($questions->count());
            $title = $exam->title;
        } else {
            $questions = Question::published()
                ->when($kind === 'areas' && ! empty($config['areas']), fn ($q) => $q->whereIn('area_id', $config['areas']))
                ->when($config['difficulty'] ?? null, fn ($q, $d) => $q->where('difficulty', $d))
                ->inRandomOrder()
                ->limit($config['count'])
                ->get();
            $minutes = $config['minutes'];
            $title = $kind === 'areas' ? 'Simulacro por áreas' : 'Simulacro general';
        }

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'kind' => 'No hay preguntas publicadas con esa configuración. Prueba con otras áreas o sin filtro de dificultad.',
            ]);
        }

        $questions->load('alternatives', 'area', 'topic', 'subtopic', 'source');
        $shuffleAlternatives = (bool) ($config['shuffle_alternatives'] ?? false);
        $pointsCorrect = (float) config('serums.simulation.points_correct');
        $pointsIncorrect = (float) config('serums.simulation.points_incorrect');

        return DB::transaction(function () use ($user, $exam, $kind, $title, $config, $questions, $minutes, $shuffleAlternatives, $pointsCorrect, $pointsIncorrect) {
            $now = now();
            $attempt = SimulationAttempt::create([
                'user_id' => $user->id,
                'exam_id' => $exam?->id,
                'title' => $title,
                'kind' => $kind,
                'config' => [
                    'areas' => array_values(array_map('intval', $config['areas'] ?? [])),
                    'difficulty' => $config['difficulty'] ?? null,
                    'requested_count' => $config['count'] ?? null,
                    'minutes' => (int) $minutes,
                    'shuffle_questions' => (bool) ($config['shuffle_questions'] ?? false),
                    'shuffle_alternatives' => $shuffleAlternatives,
                ],
                'points_correct' => $pointsCorrect,
                'points_incorrect' => $pointsIncorrect,
                'duration_seconds' => (int) $minutes * 60,
                'started_at' => $now,
                'expires_at' => $now->copy()->addMinutes((int) $minutes),
            ]);
            $attempt->status = SimulationAttempt::IN_PROGRESS;
            $attempt->total = $questions->count();
            $attempt->save();

            foreach ($questions->values() as $i => $question) {
                $ids = $question->alternatives->pluck('id');
                SimulationItem::create([
                    'simulation_attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'position' => $i + 1,
                    'alternative_order' => ($shuffleAlternatives ? $ids->shuffle() : $ids)->values()->all(),
                    'question_version' => $question->version,
                    'question_snapshot' => $question->snapshot(),
                ]);
            }

            return $attempt;
        });
    }

    /** Guarda la alternativa elegida y/o la marca de revisión de una pregunta. */
    public function saveItem(SimulationItem $item, array $data): void
    {
        $attempt = $item->attempt;
        if (! $attempt->acceptsAnswers()) {
            throw ValidationException::withMessages(['time' => 'El tiempo del simulacro terminó.']);
        }

        if (array_key_exists('alternative_id', $data)) {
            $this->select($item, $data['alternative_id']);
        }
        if (array_key_exists('flagged', $data)) {
            $item->flagged = (bool) $data['flagged'];
        }
        $item->save();
    }

    /** Entrega y califica. Es seguro llamarlo dos veces: solo califica una. */
    public function submit(SimulationAttempt $attempt, array $answers = [], bool $auto = false): SimulationAttempt
    {
        return DB::transaction(function () use ($attempt, $answers, $auto) {
            $attempt = SimulationAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->isFinished()) {
                return $attempt;
            }

            $items = $attempt->items()->get();

            // Respuestas enviadas con el formulario (por si alguna no se guardó antes).
            if ($answers && $attempt->acceptsAnswers()) {
                foreach ($items as $item) {
                    if (array_key_exists($item->id, $answers) && $answers[$item->id] !== null && $answers[$item->id] !== '') {
                        $this->select($item, (int) $answers[$item->id]);
                        $item->save();
                    }
                }
            }

            $correct = 0;
            $incorrect = 0;
            foreach ($items as $item) {
                if (! $item->isAnswered()) {
                    $item->is_correct = null;
                } else {
                    $alt = collect($item->question_snapshot['alternatives'])->firstWhere('id', $item->selected_alternative_id);
                    $item->is_correct = (bool) ($alt['is_correct'] ?? false);
                    $item->is_correct ? $correct++ : $incorrect++;
                }
                $item->save();
            }

            $end = now()->min($attempt->expires_at);
            $attempt->status = SimulationAttempt::FINISHED;
            $attempt->submitted_at = now();
            $attempt->auto_submitted = $auto;
            $attempt->correct_count = $correct;
            $attempt->incorrect_count = $incorrect;
            $attempt->unanswered_count = $items->count() - $correct - $incorrect;
            $attempt->score = round($correct * $attempt->points_correct + $incorrect * $attempt->points_incorrect, 2);
            $attempt->max_score = round($items->count() * $attempt->points_correct, 2);
            $attempt->time_used_seconds = max(0, (int) $attempt->started_at->diffInSeconds($end));
            $attempt->save();

            $this->recordAnswers($attempt, $items);

            return $attempt;
        });
    }

    /** Entrega automáticamente si el tiempo (más la tolerancia) ya pasó. */
    public function closeIfExpired(SimulationAttempt $attempt): SimulationAttempt
    {
        if ($attempt->isInProgress() && ! $attempt->acceptsAnswers()) {
            return $this->submit($attempt, [], true);
        }

        return $attempt;
    }

    /** Resultado por área a partir de las copias de las preguntas. */
    public function resultsByArea(SimulationAttempt $attempt): Collection
    {
        return $attempt->items
            ->groupBy(fn (SimulationItem $i) => $i->question_snapshot['area'] ?? 'Sin área')
            ->map(function (Collection $items, string $area) {
                $total = $items->count();
                $correct = $items->where('is_correct', true)->count();
                $unanswered = $items->filter(fn ($i) => ! $i->isAnswered())->count();

                return (object) [
                    'area' => $area,
                    'total' => $total,
                    'correct' => $correct,
                    'incorrect' => $total - $correct - $unanswered,
                    'unanswered' => $unanswered,
                    'percent' => $total ? (int) round($correct * 100 / $total) : 0,
                ];
            })
            ->sortBy('percent')
            ->values();
    }

    private function select(SimulationItem $item, ?int $alternativeId): void
    {
        if ($alternativeId === null) {
            $item->selected_alternative_id = null;
            $item->selected_label = null;
            $item->answered_at = null;

            return;
        }

        if (! in_array($alternativeId, $item->alternative_order, true)) {
            throw ValidationException::withMessages(['alternative_id' => 'La alternativa no pertenece a esta pregunta.']);
        }

        $alt = collect($item->question_snapshot['alternatives'])->firstWhere('id', $alternativeId);
        $item->selected_alternative_id = $alternativeId;
        $item->selected_label = $alt['label'] ?? null;
        $item->answered_at = now();
    }

    /** Las respuestas del simulacro también cuentan en las estadísticas y el historial. */
    private function recordAnswers(SimulationAttempt $attempt, Collection $items): void
    {
        $previous = UserAnswer::query()
            ->where('user_id', $attempt->user_id)
            ->whereIn('question_id', $items->pluck('question_id'))
            ->selectRaw('question_id, COUNT(*) as c')
            ->groupBy('question_id')
            ->pluck('c', 'question_id');

        $timePerItem = $items->count() ? (int) round(($attempt->time_used_seconds ?? 0) / $items->count()) : null;

        foreach ($items->filter->isAnswered() as $item) {
            UserAnswer::create([
                'user_id' => $attempt->user_id,
                'question_id' => $item->question_id,
                'alternative_id' => $item->selected_alternative_id,
                'selected_label' => $item->selected_label,
                'is_correct' => (bool) $item->is_correct,
                'mode' => 'simulacro',
                'time_spent_seconds' => $timePerItem,
                'attempt_number' => ((int) ($previous[$item->question_id] ?? 0)) + 1,
                'question_version' => $item->question_version,
                'question_snapshot' => $item->question_snapshot,
            ]);
        }
    }
}
