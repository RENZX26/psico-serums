<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\FlashcardProgress;
use App\Models\FlashcardReview;
use App\Support\SpacedRepetition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function __construct(private SpacedRepetition $srs) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $decks = FlashcardDeck::visible()
            ->with('area')
            ->orderBy('sort_order')->orderBy('title')
            ->get()
            ->map(fn (FlashcardDeck $deck) => (object) ['deck' => $deck, 'counts' => $this->srs->counts($user, $deck)]);

        return view('flashcards.index', [
            'decks' => $decks,
            'totals' => $this->srs->counts($user),
            'reviewedToday' => FlashcardReview::where('user_id', $user->id)->where('created_at', '>=', today())->count(),
            'nextDue' => FlashcardProgress::where('user_id', $user->id)->where('due_at', '>', now())
                ->whereHas('flashcard', fn ($c) => $c->published())->min('due_at'),
        ]);
    }

    /** Muestra la siguiente tarjeta de la sesión. */
    public function study(Request $request): View|RedirectResponse
    {
        [$mode, $deck] = $this->context($request);
        $key = $this->sessionKey($mode, $deck);

        // Al entrar desde el listado empieza una sesión nueva.
        if ($request->boolean('nueva')) {
            $request->session()->put($key, ['seen' => [], 'reviewed' => 0]);

            return redirect()->route('flashcards.study', array_filter(['modo' => $mode, 'mazo' => $deck?->slug]));
        }

        $state = $request->session()->get($key, ['seen' => [], 'reviewed' => 0]);

        // En «pendientes» la programación decide; en los otros modos no se repite una tarjeta en la sesión.
        $exclude = $mode === 'pendientes' ? [] : $state['seen'];
        $card = $this->srs->next($request->user(), $mode, $deck, $exclude);

        if (! $card) {
            return view('flashcards.done', [
                'mode' => $mode,
                'deck' => $deck,
                'reviewed' => $state['reviewed'],
                'counts' => $this->srs->counts($request->user(), $deck),
                'nextDue' => FlashcardProgress::where('user_id', $request->user()->id)->where('due_at', '>', now())
                    ->whereHas('flashcard', fn ($c) => $c->published()->when($deck, fn ($q) => $q->where('flashcard_deck_id', $deck->id)))
                    ->min('due_at'),
            ]);
        }

        $card->load(['deck', 'area', 'topic', 'source', 'question']);
        $progress = FlashcardProgress::where('user_id', $request->user()->id)->where('flashcard_id', $card->id)->first();

        return view('flashcards.study', [
            'card' => $card,
            'progress' => $progress,
            'preview' => $this->srs->preview($progress),
            'mode' => $mode,
            'deck' => $deck,
            'reviewed' => $state['reviewed'],
            'counts' => $this->srs->counts($request->user(), $deck),
        ]);
    }

    public function review(Request $request, Flashcard $flashcard): RedirectResponse
    {
        abort_unless($flashcard->isPublished() && $flashcard->deck->is_published, 404);
        [$mode, $deck] = $this->context($request);

        $data = $request->validate(['rating' => ['required', Rule::enum(Rating::class)]]);
        $this->srs->review($request->user(), $flashcard, Rating::from($data['rating']));
        \App\Support\Companion::for($request->user())?->afterActivity();

        $key = $this->sessionKey($mode, $deck);
        $state = $request->session()->get($key, ['seen' => [], 'reviewed' => 0]);
        $state['seen'][] = $flashcard->id;
        $state['seen'] = array_values(array_unique($state['seen']));
        $state['reviewed']++;
        $request->session()->put($key, $state);

        return redirect()->route('flashcards.study', array_filter(['modo' => $mode, 'mazo' => $deck?->slug]));
    }

    /** @return array{0: string, 1: ?FlashcardDeck} */
    private function context(Request $request): array
    {
        $mode = $request->input('modo', 'pendientes');
        if (! array_key_exists($mode, SpacedRepetition::MODES)) {
            $mode = 'pendientes';
        }

        $deck = null;
        if ($slug = $request->input('mazo')) {
            $deck = FlashcardDeck::where('slug', $slug)->where('is_published', true)->firstOrFail();
        }

        return [$mode, $deck];
    }

    private function sessionKey(string $mode, ?FlashcardDeck $deck): string
    {
        return 'flashcards.'.$mode.'.'.($deck?->id ?? 'todos');
    }
}
