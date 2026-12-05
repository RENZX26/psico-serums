<?php

namespace App\Support;

use App\Models\ErrorNotebookEntry;
use App\Models\FlashcardReview;
use App\Models\SimulationAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use App\Models\UserMilestone;
use Illuminate\Support\Collection;

/**
 * Logros de estudio. Desbloquean cartas y vales, y disparan celebraciones.
 */
class Milestones
{
    /** clave => [nombre, descripción, meta] */
    public const ALL = [
        'primera_pregunta' => ['El primer paso', 'Responder tu primera pregunta', 1],
        'preguntas_50' => ['50 preguntas', 'Responder 50 preguntas', 50],
        'preguntas_100' => ['100 preguntas', 'Responder 100 preguntas', 100],
        'preguntas_250' => ['250 preguntas', 'Responder 250 preguntas', 250],
        'preguntas_500' => ['500 preguntas', 'Responder 500 preguntas', 500],
        'racha_3' => ['3 días seguidos', 'Estudiar 3 días seguidos', 3],
        'racha_7' => ['Una semana seguida', 'Estudiar 7 días seguidos', 7],
        'meta_semanal' => ['Meta cumplida', 'Cumplir tu meta semanal', 1],
        'primer_simulacro' => ['Primer simulacro', 'Terminar tu primer simulacro', 1],
        'simulacro_70' => ['Simulacro brillante', 'Sacar 70 % o más en un simulacro', 70],
        'reforzadas_10' => ['Errores vencidos', 'Reforzar 10 preguntas de tu cuaderno', 10],
        'flashcards_100' => ['100 repasos', 'Hacer 100 repasos de flashcards', 100],
        'area_80' => ['Área dominada', 'Tener 80 % de aciertos en un área (mínimo 20 respuestas)', 80],
        'dia_examen' => ['El gran día', 'Llegar al día de tu examen', 1],
    ];

    public static function options(): array
    {
        return collect(self::ALL)->mapWithKeys(fn ($m, $k) => [$k => $m[0].' — '.$m[1]])->all();
    }

    public static function label(?string $key): ?string
    {
        return $key ? (self::ALL[$key][0] ?? $key) : null;
    }

    public function __construct(private User $user) {}

    /** Valor actual de cada logro (para barras de progreso). */
    public function progress(): array
    {
        $answers = UserAnswer::where('user_id', $this->user->id)->count();
        $streak = (new StudentStats($this->user))->streak();
        $weekly = (new StudentStats($this->user))->weekly();
        $sims = SimulationAttempt::where('user_id', $this->user->id)->finished()->get();
        $bestSim = (int) ($sims->map->percent()->max() ?? 0);
        $bestArea = (new ProgressAnalytics($this->user, 'todo'))->byArea()
            ->filter(fn ($r) => $r->answered >= 20)->max('accuracy') ?? 0;
        $examDate = $this->user->exam_date;

        return [
            'primera_pregunta' => $answers,
            'preguntas_50' => $answers,
            'preguntas_100' => $answers,
            'preguntas_250' => $answers,
            'preguntas_500' => $answers,
            'racha_3' => $streak,
            'racha_7' => $streak,
            'meta_semanal' => $weekly['count'] >= $weekly['goal'] ? 1 : 0,
            'primer_simulacro' => $sims->count(),
            'simulacro_70' => $bestSim,
            'reforzadas_10' => ErrorNotebookEntry::where('user_id', $this->user->id)->whereNotNull('reinforced_at')->count(),
            'flashcards_100' => FlashcardReview::where('user_id', $this->user->id)->count(),
            'area_80' => (int) $bestArea,
            'dia_examen' => ($examDate && ! $examDate->isFuture()) ? 1 : 0,
        ];
    }

    /** Logros ya conseguidos: clave => fecha. */
    public function achieved(): Collection
    {
        return UserMilestone::where('user_id', $this->user->id)->pluck('achieved_at', 'milestone');
    }

    /**
     * Registra los logros recién conseguidos y devuelve sus claves.
     * Los logros nunca se pierden, aunque luego baje una racha o un porcentaje.
     */
    public function check(): array
    {
        $achieved = $this->achieved();
        $new = [];

        foreach ($this->progress() as $key => $value) {
            if ($achieved->has($key)) {
                continue;
            }
            if ($value >= self::ALL[$key][2]) {
                UserMilestone::create(['user_id' => $this->user->id, 'milestone' => $key, 'achieved_at' => now()]);
                $new[] = $key;
            }
        }

        return $new;
    }

    public function has(?string $key): bool
    {
        return $key === null || UserMilestone::where('user_id', $this->user->id)->where('milestone', $key)->exists();
    }
}
