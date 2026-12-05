<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlashcardDeckController extends Controller
{
    public function index(): View
    {
        return view('admin.flashcards.decks', [
            'decks' => FlashcardDeck::with('area')
                ->withCount(['cards', 'cards as published_cards_count' => fn ($q) => $q->where('status', Flashcard::PUBLISHED)])
                ->orderBy('sort_order')->orderBy('title')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.flashcards.deck-form', $this->formData(new FlashcardDeck(['sort_order' => (int) FlashcardDeck::max('sort_order') + 1])));
    }

    public function store(Request $request): RedirectResponse
    {
        $deck = new FlashcardDeck($this->validated($request));
        $deck->created_by = $request->user()->id;
        $deck->save();
        Audit::record('mazo.crear', $deck, $deck->title);

        return redirect()->route('admin.decks.show', $deck)->with('success', 'Mazo creado. Agrega sus tarjetas.');
    }

    public function show(Request $request, FlashcardDeck $deck): View
    {
        $status = $request->query('estado');

        return view('admin.flashcards.deck-show', [
            'deck' => $deck->load('area', 'topic'),
            'cards' => $deck->cards()
                ->with(['topic', 'question:id,uuid'])
                ->withCount('reviews')
                ->when(array_key_exists((string) $status, Flashcard::STATUSES), fn ($q) => $q->where('status', $status))
                ->paginate(30)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function edit(FlashcardDeck $deck): View
    {
        return view('admin.flashcards.deck-form', $this->formData($deck));
    }

    public function update(Request $request, FlashcardDeck $deck): RedirectResponse
    {
        $deck->fill($this->validated($request));
        $changes = Audit::diff($deck);
        $deck->save();
        Audit::record('mazo.editar', $deck, $deck->title, $changes);

        return redirect()->route('admin.decks.show', $deck)->with('success', 'Mazo actualizado.');
    }

    public function destroy(FlashcardDeck $deck): RedirectResponse
    {
        if ($deck->cards()->exists()) {
            return back()->with('error', 'Solo se pueden eliminar mazos vacíos. Despublícalo o archiva sus tarjetas.');
        }

        Audit::record('mazo.eliminar', $deck, $deck->title);
        $deck->delete();

        return redirect()->route('admin.decks.index')->with('success', 'Mazo eliminado.');
    }

    public function publish(FlashcardDeck $deck): RedirectResponse
    {
        if (! $deck->publishedCards()->exists()) {
            return back()->with('error', 'Publica al menos una tarjeta antes de publicar el mazo.');
        }
        $deck->forceFill(['is_published' => true])->save();
        Audit::record('mazo.publicar', $deck, $deck->title);

        return back()->with('success', 'Mazo publicado.');
    }

    /** Publica de una vez las tarjetas no publicadas del mazo (p. ej. tras importar y revisar). */
    public function publishCards(FlashcardDeck $deck): RedirectResponse
    {
        $count = $deck->cards()->where('status', Flashcard::UNPUBLISHED)->update(['status' => Flashcard::PUBLISHED]);
        Audit::record('mazo.publicar_tarjetas', $deck, "{$count} tarjetas publicadas");

        return back()->with('success', "{$count} tarjetas publicadas.");
    }

    public function unpublish(FlashcardDeck $deck): RedirectResponse
    {
        $deck->forceFill(['is_published' => false])->save();
        Audit::record('mazo.despublicar', $deck, $deck->title);

        return back()->with('success', 'El mazo ya no es visible para los estudiantes.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'topic_id' => ['nullable', Rule::exists('topics', 'id')->where('area_id', $request->input('area_id'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['topic_id.exists' => 'El tema debe pertenecer al área elegida.'], ['title' => 'título', 'area_id' => 'área', 'topic_id' => 'tema']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function formData(FlashcardDeck $deck): array
    {
        return ['deck' => $deck, 'areas' => Area::ordered()->with('rootTopics')->get()];
    }
}
