<?php

namespace App\Support;

use App\Enums\Rating;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\FlashcardProgress;
use App\Models\FlashcardReview;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Repetición espaciada (variante simplificada de SM-2) con tres valoraciones:
 *
 * - «No lo sé»: la tarjeta vuelve en unos minutos y se reinicia su serie; baja la facilidad.
 * - «Me costó»: el intervalo crece poco (×1,2) y baja un poco la facilidad.
 * - «Lo sé»: el intervalo crece según la facilidad (2 días, 5 días, luego ×facilidad).
 */
class SpacedRepetition
{
    public const MODES = [
        'pendientes' => 'Pendientes de hoy',
        'dificiles' => 'Tarjetas difíciles',
        'libre' => 'Repaso libre',
    ];

    /**
     * Calcula el nuevo estado sin guardarlo.
     *
     * @return array{repetitions: int, ease: float, interval_days: int, lapses: int, due_at: CarbonInterface}
     */
    public function schedule(?FlashcardProgress $progress, Rating $rating, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $cfg = config('serums.flashcards');
        $reps = $progress?->repetitions ?? 0;
        $ease = $progress?->ease ?? 2.5;
        $interval = $progress?->interval_days ?? 0;
        $lapses = $progress?->lapses ?? 0;

        switch ($rating) {
            case Rating::Again:
                if ($reps > 0) {
                    $lapses++;
                }
                $reps = 0;
                $interval = 0;
                $ease = max($cfg['min_ease'], $ease - 0.2);
                $due = $now->copy()->addMinutes($cfg['relearn_minutes']);
                break;

            case Rating::Hard:
                $reps++;
                $interval = $reps === 1 ? 1 : max($interval + 1, (int) round($interval * 1.2));
                $ease = max($cfg['min_ease'], $ease - 0.15);
                break;

            case Rating::Good:
                $reps++;
                $interval = match (true) {
                    $reps === 1 => 2,
                    $reps === 2 => max(5, $interval + 2),
                    default => max($interval + 1, (int) round($interval * $ease)),
                };
                $ease = min($cfg['max_ease'], $ease + 0.1);
                break;
        }

        $interval = min($interval, $cfg['max_interval_days']);
        // Los repasos por días vencen al comenzar ese día, para poder hacerlos en cualquier momento.
        $due ??= $now->copy()->startOfDay()->addDays($interval);

        return [
            'repetitions' => $reps,
            'ease' => round($ease, 2),
            'interval_days' => $interval,
            'lapses' => $lapses,
            'due_at' => $due,
        ];
    }

    /** Texto del próximo repaso para cada botón («10 min», «2 días»…). */
    public function preview(?FlashcardProgress $progress): array
    {
        $labels = [];
        foreach (Rating::cases() as $rating) {
            $s = $this->schedule($progress, $rating);
            $labels[$rating->value] = $s['interval_days'] === 0
                ? config('serums.flashcards.relearn_minutes').' min'
                : ($s['interval_days'] === 1 ? '1 día' : $s['interval_days'].' días');
        }

        return $labels;
    }

    /** Guarda la valoración del estudiante y programa el próximo repaso. */
    public function review(User $user, Flashcard $card, Rating $rating): FlashcardProgress
    {
        return DB::transaction(function () use ($user, $card, $rating) {
            $progress = FlashcardProgress::where('user_id', $user->id)->where('flashcard_id', $card->id)->lockForUpdate()->first();
            $before = $progress?->interval_days ?? 0;
            $s = $this->schedule($progress, $rating);

            $progress ??= new FlashcardProgress(['user_id' => $user->id, 'flashcard_id' => $card->id]);
            $progress->fill($s + ['last_rating' => $rating, 'last_reviewed_at' => now()])->save();

            FlashcardReview::create([
                'user_id' => $user->id,
                'flashcard_id' => $card->id,
                'rating' => $rating,
                'interval_before' => $before,
                'interval_after' => $s['interval_days'],
                'ease_after' => $s['ease'],
                'due_at' => $s['due_at'],
            ]);

            return $progress;
        });
    }

    /** Siguiente tarjeta según el modo de estudio. */
    public function next(User $user, string $mode, ?FlashcardDeck $deck = null, array $exclude = []): ?Flashcard
    {
        $cards = fn () => Flashcard::published()
            ->when($deck, fn ($q) => $q->where('flashcard_deck_id', $deck->id))
            ->when($exclude, fn ($q) => $q->whereNotIn('flashcards.id', $exclude));

        if ($mode === 'dificiles') {
            return $cards()
                ->whereHas('progress', fn ($p) => $this->difficult($p->where('user_id', $user->id)))
                ->first();
        }

        if ($mode === 'libre') {
            return $cards()->orderBy('flashcard_deck_id')->orderBy('sort_order')->orderBy('id')->first();
        }

        // Pendientes: primero los repasos vencidos; después tarjetas nuevas dentro del límite diario.
        $due = $cards()
            ->join('flashcard_progress as fp', fn ($j) => $j->on('fp.flashcard_id', '=', 'flashcards.id')->where('fp.user_id', $user->id))
            ->where('fp.due_at', '<=', now())
            ->orderBy('fp.due_at')
            ->select('flashcards.*')
            ->first();

        if ($due) {
            return $due;
        }

        if ($this->newRemainingToday($user) <= 0) {
            return null;
        }

        return $cards()
            ->whereDoesntHave('progress', fn ($p) => $p->where('user_id', $user->id))
            ->orderBy('flashcard_deck_id')->orderBy('sort_order')->orderBy('id')
            ->first();
    }

    /** Cuántas tarjetas nuevas puede empezar hoy el estudiante. */
    public function newRemainingToday(User $user): int
    {
        $startedToday = FlashcardProgress::where('user_id', $user->id)->where('created_at', '>=', today())->count();

        return max(0, (int) config('serums.flashcards.new_per_day') - $startedToday);
    }

    /**
     * Resumen por usuario (y opcionalmente por mazo).
     *
     * @return array{due: int, new: int, new_today: int, learning: int, mastered: int, difficult: int, total: int}
     */
    public function counts(User $user, ?FlashcardDeck $deck = null): array
    {
        $cards = fn () => Flashcard::published()->when($deck, fn ($q) => $q->where('flashcard_deck_id', $deck->id));
        $progress = fn () => FlashcardProgress::where('user_id', $user->id)->whereIn('flashcard_id', $cards()->select('flashcards.id'));

        $total = $cards()->count();
        $seen = $progress()->count();
        $new = $total - $seen;

        return [
            'total' => $total,
            'due' => $progress()->where('due_at', '<=', now())->count(),
            'new' => $new,
            'new_today' => min($new, $this->newRemainingToday($user)),
            'learning' => $progress()->where('interval_days', '<', 21)->count(),
            'mastered' => $progress()->where('interval_days', '>=', 21)->count(),
            'difficult' => $this->difficult($progress())->count(),
        ];
    }

    /** Criterio de «tarjeta difícil». */
    private function difficult(Builder $progress): Builder
    {
        return $progress->where(fn ($w) => $w
            ->where('lapses', '>=', 1)
            ->orWhere('ease', '<', 2.2)
            ->orWhereIn('last_rating', [Rating::Again->value, Rating::Hard->value]));
    }
}
