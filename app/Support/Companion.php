<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LoveNote;
use App\Models\LoveNoteView;
use App\Models\Reward;
use App\Models\SimulationAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use App\Models\UserMilestone;
use Illuminate\Support\Facades\Cache;

/**
 * «Te acompaño aunque no esté»: elige la nota de amor adecuada para cada
 * momento y prepara las celebraciones cuando ella logra algo.
 *
 * Las notas se muestran con session()->flash('love_note') y las celebraciones
 * con session()->flash('celebration'); el layout las presenta.
 */
class Companion
{
    /** En peticiones GET se muestra en la misma página (no en la siguiente). */
    private bool $immediate = false;

    public function __construct(private User $user) {}

    public function immediate(): self
    {
        $this->immediate = true;

        return $this;
    }

    private function flash(string $key, mixed $value): void
    {
        $this->immediate ? session()->now($key, $value) : session()->flash($key, $value);
    }

    public static function for(?User $user): ?self
    {
        return Love::enabledFor($user) ? new self($user) : null;
    }

    /** Llamar después de responder una pregunta en práctica. */
    public function afterAnswer(UserAnswer $answer): void
    {
        $this->celebrateMilestones();

        if (! $answer->is_correct) {
            // Tres errores seguidos: una nota de ánimo (como máximo una cada 2 horas).
            $lastThree = UserAnswer::where('user_id', $this->user->id)->latest('id')->limit(3)->pluck('is_correct');
            if ($lastThree->count() === 3 && $lastThree->every(fn ($c) => ! $c)) {
                $this->noteOnce('animo', 'animo-'.now()->format('Y-m-d-H'), 120);
            }
        }
        $this->nightNote();
    }

    /** Llamar al terminar un simulacro. */
    public function afterSimulation(SimulationAttempt $attempt): void
    {
        $this->celebrateMilestones();
        $pct = $attempt->percent() ?? 0;
        if ($pct >= 70) {
            $this->noteOnce('logro', 'sim-'.$attempt->id, 0);
        } elseif ($pct < 50) {
            $this->noteOnce('animo', 'sim-'.$attempt->id, 0);
        }
    }

    /** Llamar tras repasar flashcards o reforzar errores. */
    public function afterActivity(): void
    {
        $this->celebrateMilestones();
        $this->nightNote();
    }

    /**
     * Nota del día para su inicio: la de una fecha especial si hoy corresponde;
     * si no, una de bienvenida. Es la misma durante todo el día.
     */
    public function noteOfTheDay(): ?LoveNote
    {
        $key = 'love.today.'.$this->user->id.'.'.now()->toDateString();
        $id = Cache::get($key);
        if ($id && ($note = LoveNote::active()->find($id))) {
            return $note;
        }

        $note = LoveNote::active()->where('trigger', 'fecha')->where('day', now()->day)->where('month', now()->month)->inRandomOrder()->first()
            ?? $this->pick(['bienvenida', 'general']);

        if ($note) {
            Cache::put($key, $note->id, now()->endOfDay());
            LoveNoteView::firstOrCreate(
                ['user_id' => $this->user->id, 'love_note_id' => $note->id, 'context' => 'dia-'.now()->toDateString()],
            );
        }

        return $note;
    }

    /** Muestra las celebraciones de los logros nuevos (y lo que desbloquean). */
    public function celebrateMilestones(): array
    {
        $new = (new Milestones($this->user))->check();
        $pending = UserMilestone::where('user_id', $this->user->id)->whereNull('celebrated_at')->pluck('milestone')->all();
        if (! $pending) {
            return [];
        }

        $letters = Letter::active()->whereIn('unlock_milestone', $pending)->pluck('title')->all();
        $rewards = Reward::active()->whereIn('unlock_milestone', $pending)->get(['title', 'emoji'])
            ->map(fn ($r) => $r->emoji.' '.$r->title)->all();

        $this->flash('celebration', [
            'milestones' => array_map(fn ($k) => Milestones::ALL[$k][0] ?? $k, $pending),
            'letters' => $letters,
            'rewards' => $rewards,
        ]);
        UserMilestone::where('user_id', $this->user->id)->whereIn('milestone', $pending)->update(['celebrated_at' => now()]);

        if ($new) {
            $this->noteOnce('logro', 'hito-'.implode('-', $new), 0);
        }

        return $pending;
    }

    /** Si estudia de madrugada, una nota para que descanse (una por noche). */
    private function nightNote(): void
    {
        $h = now()->hour;
        if ($h >= 23 || $h < 5) {
            $night = ($h >= 23 ? now() : now()->subDay())->toDateString();
            $this->noteOnce('noche', 'noche-'.$night, 0);
        }
    }

    /** Muestra una nota del tipo indicado si no se mostró ya con esa clave. */
    private function noteOnce(string $trigger, string $key, int $cooldownMinutes): void
    {
        $cacheKey = 'love.once.'.$this->user->id.'.'.$key;
        if (Cache::has($cacheKey)) {
            return;
        }
        if ($cooldownMinutes > 0 && Cache::has('love.cooldown.'.$this->user->id.'.'.$trigger)) {
            return;
        }

        $note = $this->pick([$trigger]);
        if (! $note) {
            return;
        }

        Cache::put($cacheKey, true, now()->addDays(2));
        if ($cooldownMinutes > 0) {
            Cache::put('love.cooldown.'.$this->user->id.'.'.$trigger, true, now()->addMinutes($cooldownMinutes));
        }
        LoveNoteView::create(['user_id' => $this->user->id, 'love_note_id' => $note->id, 'context' => $trigger]);

        $this->flash('love_note', [
            'message' => $note->message,
            'trigger' => $trigger,
        ]);
    }

    /** Elige una nota activa, priorizando las que menos ha visto. */
    private function pick(array $triggers): ?LoveNote
    {
        $notes = LoveNote::active()->whereIn('trigger', $triggers)
            ->withCount(['views' => fn ($q) => $q->where('user_id', $this->user->id)])
            ->get();

        if ($notes->isEmpty()) {
            return null;
        }
        $min = $notes->min('views_count');

        return $notes->where('views_count', $min)->random();
    }
}
