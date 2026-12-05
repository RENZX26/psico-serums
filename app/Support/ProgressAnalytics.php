<?php

namespace App\Support;

use App\Enums\Rating;
use App\Models\Area;
use App\Models\FlashcardReview;
use App\Models\Question;
use App\Models\SimulationAttempt;
use App\Models\Topic;
use App\Models\User;
use App\Models\UserAnswer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Estadísticas del estudiante por período, calculadas a partir de registros
 * consistentes (respuestas, simulacros y repasos). Distingue preguntas nuevas
 * (primer intento) de repasos para no inflar los resultados.
 */
class ProgressAnalytics
{
    public const PERIODS = [
        '7' => 'Últimos 7 días',
        '30' => 'Últimos 30 días',
        '90' => 'Últimos 90 días',
        'todo' => 'Desde el inicio',
    ];

    /** Mínimo de respuestas para evaluar un área o un tema. */
    public const MIN_AREA_ANSWERS = 8;
    public const MIN_TOPIC_ANSWERS = 4;
    /** Porcentaje por debajo del cual un área o tema se considera débil. */
    public const WEAK_THRESHOLD = 60;

    private CarbonImmutable $now;

    public function __construct(private User $user, private string $period = '30')
    {
        if (! array_key_exists($this->period, self::PERIODS)) {
            $this->period = '30';
        }
        $this->now = CarbonImmutable::now();
    }

    public function period(): string
    {
        return $this->period;
    }

    /** Inicio del período (null = desde el inicio). */
    public function from(): ?CarbonImmutable
    {
        return $this->period === 'todo' ? null : $this->now->subDays((int) $this->period - 1)->startOfDay();
    }

    /** Período anterior de igual duración, para comparar. */
    private function previousRange(): ?array
    {
        if ($this->period === 'todo') {
            return null;
        }
        $days = (int) $this->period;
        $from = $this->from();

        return [$from->subDays($days), $from];
    }

    private function answers(?CarbonImmutable $from = null, ?CarbonImmutable $to = null)
    {
        return UserAnswer::query()
            ->where('user_answers.user_id', $this->user->id)
            ->when($from, fn ($q) => $q->where('user_answers.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('user_answers.created_at', '<', $to));
    }

    /** Indicadores principales del período, con la variación respecto del período anterior. */
    public function kpis(): array
    {
        $current = $this->summary($this->from());
        $previous = ($range = $this->previousRange()) ? $this->summary($range[0], $range[1]) : null;

        $simQuery = fn ($from = null, $to = null) => SimulationAttempt::where('user_id', $this->user->id)->finished()
            ->when($from, fn ($q) => $q->where('submitted_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('submitted_at', '<', $to));

        $fcQuery = fn ($from = null, $to = null) => FlashcardReview::where('user_id', $this->user->id)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<', $to));

        $current['simulations'] = $simQuery($this->from())->count();
        $current['flashcards'] = $fcQuery($this->from())->count();
        if ($previous) {
            $previous['simulations'] = $simQuery($range[0], $range[1])->count();
            $previous['flashcards'] = $fcQuery($range[0], $range[1])->count();
        }

        return ['current' => $current, 'previous' => $previous];
    }

    private function summary(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $row = $this->answers($from, $to)
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(CASE WHEN is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->selectRaw('SUM(CASE WHEN attempt_number = 1 THEN 1 ELSE 0 END) as new_answers')
            ->selectRaw('SUM(CASE WHEN attempt_number = 1 AND is_correct = TRUE THEN 1 ELSE 0 END) as new_correct')
            ->selectRaw('COALESCE(SUM(time_spent_seconds), 0) as seconds')
            ->first();

        $answered = (int) $row->answered;
        $correct = (int) $row->correct;
        $new = (int) $row->new_answers;

        return [
            'answered' => $answered,
            'correct' => $correct,
            'incorrect' => $answered - $correct,
            'accuracy' => $answered ? (int) round($correct * 100 / $answered) : null,
            'error_rate' => $answered ? 100 - (int) round($correct * 100 / $answered) : null,
            'new' => $new,
            'repeated' => $answered - $new,
            'new_accuracy' => $new ? (int) round(((int) $row->new_correct) * 100 / $new) : null,
            'minutes' => (int) round(((int) $row->seconds) / 60),
        ];
    }

    /**
     * Evolución en el tiempo: por día (7 y 30 días) o por semana (90 días y desde el inicio).
     *
     * @return Collection<int, object{label: string, tip: string, answered: int, correct: int, incorrect: int, accuracy: ?int}>
     */
    public function timeline(): Collection
    {
        $byWeek = in_array($this->period, ['90', 'todo'], true);
        $first = $this->answers()->min('created_at');
        $from = $this->from() ?? ($first ? CarbonImmutable::parse($first)->startOfWeek() : $this->now->subWeeks(7)->startOfWeek());
        if ($byWeek) {
            $from = $from->startOfWeek();
            // «Desde el inicio» muestra como máximo las últimas 26 semanas.
            $from = $from->max($this->now->subWeeks(25)->startOfWeek());
        }

        $rows = $this->answers($from)->get(['created_at', 'is_correct']);
        $buckets = collect();
        $cursor = $from;
        while ($cursor->lessThanOrEqualTo($this->now)) {
            $key = $cursor->format('Y-m-d');
            $buckets[$key] = (object) [
                'label' => $byWeek ? $cursor->translatedFormat('j M') : ($this->period === '7' ? $cursor->translatedFormat('D j') : $cursor->format('j')),
                'tip' => $byWeek ? 'Semana del '.$cursor->translatedFormat('j \d\e F') : $cursor->translatedFormat('l j \d\e F'),
                'answered' => 0,
                'correct' => 0,
                'incorrect' => 0,
                'accuracy' => null,
            ];
            $cursor = $byWeek ? $cursor->addWeek() : $cursor->addDay();
        }

        foreach ($rows as $r) {
            $d = CarbonImmutable::parse($r->created_at);
            $key = ($byWeek ? $d->startOfWeek() : $d->startOfDay())->format('Y-m-d');
            if (! isset($buckets[$key])) {
                continue;
            }
            $b = $buckets[$key];
            $b->answered++;
            $r->is_correct ? $b->correct++ : $b->incorrect++;
        }

        return $buckets->values()->each(function ($b) {
            $b->accuracy = $b->answered ? (int) round($b->correct * 100 / $b->answered) : null;
        });
    }

    /** Rendimiento por área en el período, con tendencia y cobertura del banco. */
    public function byArea(): Collection
    {
        $stats = fn ($from = null, $to = null) => $this->answers($from, $to)
            ->join('questions', 'questions.id', '=', 'user_answers.question_id')
            ->groupBy('questions.area_id')
            ->select('questions.area_id')
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(CASE WHEN user_answers.is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->selectRaw('SUM(CASE WHEN user_answers.attempt_number = 1 THEN 1 ELSE 0 END) as new_answers')
            ->selectRaw('SUM(CASE WHEN user_answers.attempt_number = 1 AND user_answers.is_correct = TRUE THEN 1 ELSE 0 END) as new_correct')
            ->get()->keyBy('area_id');

        $current = $stats($this->from());
        $previous = ($range = $this->previousRange()) ? $stats($range[0], $range[1]) : collect();

        $coverage = UserAnswer::where('user_answers.user_id', $this->user->id)
            ->join('questions', 'questions.id', '=', 'user_answers.question_id')
            ->where('questions.publication_status', 'publicada')
            ->groupBy('questions.area_id')
            ->selectRaw('questions.area_id, COUNT(DISTINCT user_answers.question_id) as seen')
            ->pluck('seen', 'area_id');

        $published = Question::published()->groupBy('area_id')->selectRaw('area_id, COUNT(*) as total')->pluck('total', 'area_id');

        return Area::active()->ordered()->get()->map(function (Area $area) use ($current, $previous, $coverage, $published) {
            $c = $current->get($area->id);
            $p = $previous->get($area->id);
            $answered = (int) ($c->answered ?? 0);
            $accuracy = $answered ? (int) round($c->correct * 100 / $answered) : null;
            // La tendencia solo se calcula con suficientes respuestas en ambos períodos.
            $prevAccuracy = ($p && $p->answered >= self::MIN_TOPIC_ANSWERS && $answered >= self::MIN_TOPIC_ANSWERS) ? (int) round($p->correct * 100 / $p->answered) : null;
            $new = (int) ($c->new_answers ?? 0);
            $total = (int) ($published[$area->id] ?? 0);
            $seen = (int) ($coverage[$area->id] ?? 0);

            return (object) [
                'area' => $area,
                'answered' => $answered,
                'correct' => (int) ($c->correct ?? 0),
                'accuracy' => $accuracy,
                'new_accuracy' => $new ? (int) round($c->new_correct * 100 / $new) : null,
                'trend' => ($accuracy !== null && $prevAccuracy !== null) ? $accuracy - $prevAccuracy : null,
                'published' => $total,
                'seen' => $seen,
                'coverage' => $total ? (int) round(min($seen, $total) * 100 / $total) : null,
                'weak' => $answered >= self::MIN_AREA_ANSWERS && $accuracy < self::WEAK_THRESHOLD,
            ];
        });
    }

    /** Temas con menor porcentaje de aciertos (y más errores) en el período. */
    public function weakTopics(int $limit = 8): Collection
    {
        $rows = $this->answers($this->from())
            ->join('questions', 'questions.id', '=', 'user_answers.question_id')
            ->groupBy('questions.topic_id')
            ->select('questions.topic_id')
            ->selectRaw('COUNT(*) as answered')
            ->selectRaw('SUM(CASE WHEN user_answers.is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->havingRaw('COUNT(*) >= ?', [self::MIN_TOPIC_ANSWERS])
            ->get();

        $topics = Topic::with('area')->whereIn('id', $rows->pluck('topic_id'))->get()->keyBy('id');

        return $rows->map(function ($r) use ($topics) {
            $accuracy = (int) round($r->correct * 100 / $r->answered);

            return (object) [
                'topic' => $topics->get($r->topic_id),
                'answered' => (int) $r->answered,
                'errors' => (int) $r->answered - (int) $r->correct,
                'accuracy' => $accuracy,
            ];
        })
            ->filter(fn ($t) => $t->topic && $t->accuracy < 100)
            ->sortBy([['accuracy', 'asc'], ['errors', 'desc']])
            ->take($limit)
            ->values();
    }

    /**
     * Cumplimiento de la meta semanal en las últimas semanas (incluye la actual).
     *
     * @return Collection<int, object{label: string, tip: string, count: int, goal: int, met: bool, current: bool}>
     */
    public function weeklyGoals(int $weeks = 8): Collection
    {
        $goal = max(1, (int) $this->user->weekly_goal);
        $start = $this->now->startOfWeek()->subWeeks($weeks - 1);
        $rows = $this->answers($start)->get(['created_at']);

        $result = collect();
        for ($i = 0; $i < $weeks; $i++) {
            $w = $start->addWeeks($i);
            $count = $rows->filter(fn ($r) => CarbonImmutable::parse($r->created_at)->startOfWeek()->equalTo($w))->count();
            $result->push((object) [
                'label' => $w->translatedFormat('j M'),
                'tip' => 'Semana del '.$w->translatedFormat('j \d\e F'),
                'count' => $count,
                'goal' => $goal,
                'met' => $count >= $goal,
                'current' => $i === $weeks - 1,
            ]);
        }

        return $result;
    }

    /** Semanas consecutivas (sin contar la actual si aún no se cumple) con la meta cumplida. */
    public function goalStreak(Collection $weeks): int
    {
        $streak = 0;
        foreach ($weeks->reverse()->values() as $i => $w) {
            if ($w->met) {
                $streak++;
            } elseif (! ($i === 0 && $w->current)) {
                break;
            }
        }

        return $streak;
    }

    /** Repasos de flashcards del período y su retención. */
    public function flashcards(): array
    {
        $rows = FlashcardReview::where('user_id', $this->user->id)
            ->when($this->from(), fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $total = (int) $rows->sum();
        $again = (int) ($rows[Rating::Again->value] ?? 0);

        return [
            'total' => $total,
            'good' => (int) ($rows[Rating::Good->value] ?? 0),
            'hard' => (int) ($rows[Rating::Hard->value] ?? 0),
            'again' => $again,
            // Retención: repasos en los que el estudiante recordó la tarjeta.
            'retention' => $total ? (int) round(($total - $again) * 100 / $total) : null,
        ];
    }

    /** Simulacros terminados del período (los más recientes al final). */
    public function simulations(int $limit = 12): Collection
    {
        return SimulationAttempt::where('user_id', $this->user->id)->finished()
            ->when($this->from(), fn ($q, $from) => $q->where('submitted_at', '>=', $from))
            ->latest('submitted_at')->limit($limit)->get()->reverse()->values();
    }
}
