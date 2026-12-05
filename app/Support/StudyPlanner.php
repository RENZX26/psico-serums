<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Question;
use App\Models\SimulationAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Plan de estudio basado en reglas claras. Cada recomendación explica por qué
 * se sugiere y, cuando se puede medir, muestra el avance de esta semana.
 */
class StudyPlanner
{
    private CarbonImmutable $weekStart;

    public function __construct(private User $user)
    {
        $this->weekStart = CarbonImmutable::now()->startOfWeek();
    }

    /**
     * Recomendaciones ordenadas por prioridad.
     *
     * @return Collection<int, object{key: string, kind: string, title: string, reason: string, url: string, action: string, target: ?int, done: ?int, priority: int}>
     */
    public function recommendations(): Collection
    {
        $recs = collect();
        $analytics = new ProgressAnalytics($this->user, 'todo');
        $areas = $analytics->byArea();
        $srs = app(SpacedRepetition::class);

        // 1. Áreas débiles (menor porcentaje de aciertos con suficientes respuestas).
        foreach ($areas->where('weak', true)->sortBy('accuracy')->take(2) as $row) {
            $done = $this->answeredThisWeek(fn ($q) => $q->where('questions.area_id', $row->area->id));
            $recs->push($this->rec(
                'area-'.$row->area->id, 'area',
                "Refuerza {$row->area->name}",
                "Tienes {$row->accuracy} % de aciertos en {$row->answered} respuestas de esta área; es de las más bajas y está por debajo del ".ProgressAnalytics::WEAK_THRESHOLD.' %.',
                route('practice.start', ['area' => $row->area->id]), 'Practicar',
                15, $done, 75 + intdiv(ProgressAnalytics::WEAK_THRESHOLD - $row->accuracy, 2),
            ));
        }

        // 2. Temas débiles.
        foreach ($analytics->weakTopics(5)->filter(fn ($t) => $t->accuracy < ProgressAnalytics::WEAK_THRESHOLD)->take(3) as $t) {
            $done = $this->answeredThisWeek(fn ($q) => $q->where('questions.topic_id', $t->topic->id));
            $recs->push($this->rec(
                'topic-'.$t->topic->id, 'topic',
                "Practica el tema «{$t->topic->name}»",
                "Fallaste {$t->errors} de {$t->answered} preguntas de este tema ({$t->accuracy} % de aciertos), en {$t->topic->area->name}.",
                route('practice.start', ['area' => $t->topic->area_id, 'topic' => $t->topic->id]), 'Practicar tema',
                10, $done, 65 + intdiv(ProgressAnalytics::WEAK_THRESHOLD - $t->accuracy, 2),
            ));
        }

        // 3. Cuaderno de errores.
        $pending = $this->user->errorNotebook()->whereNull('reinforced_at')->whereHas('question', fn ($q) => $q->published())->count();
        if ($pending > 0) {
            $reinforcedThisWeek = $this->user->errorNotebook()->where('reinforced_at', '>=', $this->weekStart)->count();
            $recs->push($this->rec(
                'notebook', 'notebook',
                'Repasa tu cuaderno de errores',
                "Tienes {$pending} ".($pending === 1 ? 'pregunta fallada' : 'preguntas falladas').' sin reforzar. Volver a resolver tus errores es de lo que más ayuda a no repetirlos.',
                route('notebook.index'), 'Ir al cuaderno',
                min($pending + $reinforcedThisWeek, 10), $reinforcedThisWeek, 60,
            ));
        }

        // 4. Flashcards pendientes.
        $fc = $srs->counts($this->user);
        if ($fc['due'] > 0) {
            $recs->push($this->rec(
                'flashcards', 'flashcards',
                'Haz tus repasos de flashcards',
                "Tienes {$fc['due']} ".($fc['due'] === 1 ? 'tarjeta programada' : 'tarjetas programadas').' para hoy. Repasarlas a tiempo evita olvidarlas.',
                route('flashcards.study', ['nueva' => 1]), 'Repasar',
                null, null, 55,
            ));
        } elseif ($fc['total'] > 0 && $fc['learning'] + $fc['mastered'] === 0) {
            $recs->push($this->rec(
                'flashcards-start', 'flashcards',
                'Empieza con las flashcards',
                'Aún no has repasado tarjetas. Te ayudan a fijar conceptos clave con pocos minutos al día.',
                route('flashcards.index'), 'Ver mazos', null, null, 25,
            ));
        }

        // 5. Simulacro reciente.
        $totalAnswers = UserAnswer::where('user_id', $this->user->id)->count();
        $lastSim = SimulationAttempt::where('user_id', $this->user->id)->finished()->latest('submitted_at')->first();
        if ($totalAnswers >= 20 && (! $lastSim || $lastSim->submitted_at->lt(now()->subDays(7)))) {
            $recs->push($this->rec(
                'simulation', 'simulation',
                'Haz un simulacro con tiempo',
                $lastSim
                    ? 'Tu último simulacro fue '.$lastSim->submitted_at->diffForHumans().' ('.$lastSim->percent().' %). Uno por semana te permite medir tu avance en condiciones de examen.'
                    : 'Ya practicaste '.$totalAnswers.' preguntas; un simulacro te muestra cómo rindes con tiempo y por área.',
                route('simulations.create'), 'Crear simulacro', null, null, 45,
            ));
        }

        // 6. Áreas sin practicar.
        $untouched = $areas->filter(fn ($r) => $r->answered === 0 && $r->published > 0)->first();
        if ($untouched) {
            $done = $this->answeredThisWeek(fn ($q) => $q->where('questions.area_id', $untouched->area->id));
            $recs->push($this->rec(
                'explore-'.$untouched->area->id, 'explore',
                "Explora {$untouched->area->name}",
                'Todavía no has practicado esta área. Conviene cubrir todo el temario antes de profundizar.',
                route('practice.start', ['area' => $untouched->area->id]), 'Empezar', 5, $done, 35,
            ));
        }

        // 7. Muchos repasos y poca cobertura: practicar preguntas nuevas.
        $summary = $analytics->kpis()['current'];
        $unseen = Question::published()->whereDoesntHave('answers', fn ($q) => $q->where('user_id', $this->user->id))->count();
        if ($summary['answered'] >= 30 && $summary['repeated'] > $summary['new'] && $unseen > 0) {
            $recs->push($this->rec(
                'new-questions', 'explore',
                'Practica preguntas nuevas',
                "La mayoría de tus respuestas son repasos de preguntas ya vistas y quedan {$unseen} sin resolver. Alterna para no memorizar solo las mismas.",
                route('practice.start', ['status' => 'no_resuelta']), 'Preguntas nuevas', null, null, 30,
            ));
        }

        // 8. Ritmo de la meta semanal.
        $pace = $this->weeklyPace();
        if ($pace['behind'] > 0) {
            $recs->push($this->rec(
                'goal', 'goal',
                'Ponte al día con tu meta semanal',
                "Llevas {$pace['count']} de {$pace['goal']} preguntas esta semana; a este punto de la semana deberías ir por {$pace['expected']}. Te faltan {$pace['per_day']} por día para cumplirla.",
                route('practice.start'), 'Practicar', $pace['goal'], $pace['count'], 50,
            ));
        }

        return $recs->sortByDesc('priority')->values();
    }

    /** Avance de la meta semanal respecto del ritmo esperado. */
    public function weeklyPace(): array
    {
        $goal = max(1, (int) $this->user->weekly_goal);
        $count = UserAnswer::where('user_id', $this->user->id)->where('created_at', '>=', $this->weekStart)->count();
        $daysElapsed = (int) $this->weekStart->diffInDays(CarbonImmutable::now()->startOfDay()) + 1; // 1 = lunes
        $daysLeft = 8 - $daysElapsed;
        $expected = (int) floor($goal * $daysElapsed / 7);

        return [
            'goal' => $goal,
            'count' => $count,
            'percent' => min(100, (int) round($count * 100 / $goal)),
            'expected' => $expected,
            'behind' => max(0, $expected - $count),
            'days_left' => $daysLeft,
            'per_day' => $count >= $goal ? 0 : (int) ceil(($goal - $count) / max(1, $daysLeft)),
        ];
    }

    /**
     * Meta semanal sugerida a partir de la actividad real de las últimas 4 semanas.
     *
     * @return array{goal: int, reason: string}
     */
    public function suggestedGoal(): array
    {
        $start = $this->weekStart->subWeeks(4);
        $count = UserAnswer::where('user_id', $this->user->id)->where('created_at', '>=', $start)->where('created_at', '<', $this->weekStart)->count();
        $avg = (int) round($count / 4);

        if ($avg < 10) {
            return ['goal' => 35, 'reason' => 'Aún tienes poca actividad registrada; 35 preguntas por semana (5 por día) es un buen punto de partida.'];
        }

        $goal = (int) (ceil(($avg * 1.1) / 5) * 5);
        $examGoal = $this->examPace()['per_week'] ?? null;
        if ($examGoal && $examGoal > $goal) {
            return ['goal' => min($examGoal, 1000), 'reason' => "Para cubrir el banco antes de tu fecha de examen necesitas unas {$examGoal} preguntas por semana."];
        }

        return ['goal' => $goal, 'reason' => "Respondiste en promedio {$avg} preguntas por semana en el último mes; la meta sugerida es un 10 % más."];
    }

    /** Ritmo necesario para cubrir el banco antes de la fecha de examen. */
    public function examPace(): array
    {
        $date = $this->user->exam_date;
        if (! $date || $date->isPast()) {
            return ['date' => $date, 'days' => null, 'weeks' => null, 'unseen' => null, 'per_week' => null, 'per_day' => null];
        }

        $days = (int) now()->startOfDay()->diffInDays($date);
        $weeks = max(1, (int) ceil($days / 7));
        $unseen = Question::published()->whereDoesntHave('answers', fn ($q) => $q->where('user_id', $this->user->id))->count();
        $studyDays = max(1, min(7, (int) $this->user->study_days));

        return [
            'date' => $date,
            'days' => $days,
            'weeks' => $weeks,
            'unseen' => $unseen,
            'per_week' => (int) ceil($unseen / $weeks),
            'per_day' => (int) ceil($unseen / $weeks / $studyDays),
        ];
    }

    private function answeredThisWeek(\Closure $scope): int
    {
        return $scope(
            UserAnswer::where('user_answers.user_id', $this->user->id)
                ->where('user_answers.created_at', '>=', $this->weekStart)
                ->join('questions', 'questions.id', '=', 'user_answers.question_id')
        )->count();
    }

    private function rec(string $key, string $kind, string $title, string $reason, string $url, string $action, ?int $target, ?int $done, int $priority): object
    {
        return (object) compact('key', 'kind', 'title', 'reason', 'url', 'action', 'target', 'done', 'priority');
    }
}
