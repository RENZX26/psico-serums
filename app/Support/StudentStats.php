<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Question;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas del estudiante calculadas a partir de user_answers.
 * Distingue preguntas nuevas (primer intento) de repetidas para no inflar los resultados.
 */
class StudentStats
{
    /** Mínimo de respuestas en un área para considerarla en las recomendaciones. */
    public const MIN_ANSWERS_FOR_RECOMMENDATION = 5;

    public function __construct(private User $user) {}

    public function totals(): array
    {
        $row = UserAnswer::query()
            ->where('user_id', $this->user->id)
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(CASE WHEN is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->selectRaw('COUNT(DISTINCT question_id) as unique_questions')
            ->selectRaw('SUM(CASE WHEN attempt_number = 1 THEN 1 ELSE 0 END) as first_attempts')
            ->selectRaw('SUM(CASE WHEN attempt_number = 1 AND is_correct = TRUE THEN 1 ELSE 0 END) as first_correct')
            ->selectRaw('COALESCE(SUM(time_spent_seconds), 0) as seconds')
            ->first();

        $answered = (int) $row->answered;
        $correct = (int) $row->correct;
        $firstAttempts = (int) $row->first_attempts;

        return [
            'answered' => $answered,
            'correct' => $correct,
            'incorrect' => $answered - $correct,
            'accuracy' => $answered ? round($correct * 100 / $answered) : null,
            'unique_questions' => (int) $row->unique_questions,
            'repeated' => $answered - $firstAttempts,
            'first_attempt_accuracy' => $firstAttempts ? round(((int) $row->first_correct) * 100 / $firstAttempts) : null,
            'minutes' => (int) round(((int) $row->seconds) / 60),
            'published_total' => Question::published()->count(),
        ];
    }

    /** Rendimiento por área (todas las respuestas). */
    public function byArea(): Collection
    {
        $stats = UserAnswer::query()
            ->join('questions', 'questions.id', '=', 'user_answers.question_id')
            ->where('user_answers.user_id', $this->user->id)
            ->groupBy('questions.area_id')
            ->select('questions.area_id')
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(CASE WHEN user_answers.is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->get()
            ->keyBy('area_id');

        return Area::active()->ordered()->get()->map(function (Area $area) use ($stats) {
            $s = $stats->get($area->id);
            $answered = (int) ($s->answered ?? 0);
            $correct = (int) ($s->correct ?? 0);

            return (object) [
                'area' => $area,
                'answered' => $answered,
                'correct' => $correct,
                'accuracy' => $answered ? (int) round($correct * 100 / $answered) : null,
            ];
        });
    }

    public function weekly(): array
    {
        $count = UserAnswer::query()
            ->where('user_id', $this->user->id)
            ->where('created_at', '>=', now()->startOfWeek())
            ->count();

        $goal = max(1, (int) $this->user->weekly_goal);

        return [
            'count' => $count,
            'goal' => $goal,
            'percent' => min(100, (int) round($count * 100 / $goal)),
        ];
    }

    /** Cantidad de preguntas cuyo último intento fue incorrecto. */
    public function pendingWrongCount(): int
    {
        return Question::published()->whereIn('id', Question::idsByLastResult($this->user, false))->count();
    }

    public function recentAnswers(int $limit = 5): Collection
    {
        return $this->user->answers()->latest('id')->limit($limit)->get();
    }

    /**
     * Recomendación basada en reglas, con el motivo explicado.
     *
     * @return array{area: Area, reason: string}|null
     */
    public function recommendation(Collection $byArea): ?array
    {
        $weak = $byArea
            ->filter(fn ($r) => $r->answered >= self::MIN_ANSWERS_FOR_RECOMMENDATION)
            ->sortBy('accuracy')
            ->first();

        if ($weak && $weak->accuracy < 70) {
            return [
                'area' => $weak->area,
                'reason' => "Es tu área con menor porcentaje de aciertos ({$weak->accuracy} % en {$weak->answered} respuestas).",
            ];
        }

        $untouched = $byArea->first(fn ($r) => $r->answered === 0 && $r->area->questions()->published()->exists());
        if ($untouched) {
            return [
                'area' => $untouched->area,
                'reason' => 'Todavía no has practicado esta área.',
            ];
        }

        return null;
    }

    /** Pregunta del día: la misma para todos durante el día, cambia cada día. */
    public static function questionOfTheDay(): ?Question
    {
        $count = Question::published()->count();
        if ($count === 0) {
            return null;
        }

        $offset = crc32(now()->toDateString()) % $count;

        return Question::published()->orderBy('id')->skip($offset)->first();
    }

    /** Días seguidos con al menos una respuesta, terminando hoy o ayer. */
    public function streak(): int
    {
        $days = UserAnswer::query()
            ->where('user_id', $this->user->id)
            ->where('created_at', '>=', now()->subDays(60)->startOfDay())
            ->pluck('created_at')
            ->map(fn ($d) => $d->toDateString())
            ->unique()
            ->flip();

        $streak = 0;
        $day = now()->startOfDay();
        if (! $days->has($day->toDateString())) {
            $day->subDay();
        }
        while ($days->has($day->toDateString())) {
            $streak++;
            $day->subDay();
        }

        return $streak;
    }
}
