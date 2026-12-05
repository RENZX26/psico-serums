<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Difficulty;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Flashcard;
use App\Models\FlashcardDeck;
use App\Models\Question;
use App\Models\Source;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function create(Request $request, FlashcardDeck $deck): View
    {
        $card = new Flashcard([
            'area_id' => $deck->area_id,
            'topic_id' => $deck->topic_id,
            'difficulty' => Difficulty::Intermediate,
        ]);

        // Crear una tarjeta a partir de una pregunta (p. ej. desde su detalle).
        if (\Illuminate\Support\Str::isUuid((string) $request->query('pregunta')) && ($q = Question::where('uuid', $request->query('pregunta'))->first())) {
            $card->fill(['area_id' => $q->area_id, 'topic_id' => $q->topic_id, 'question_id' => $q->id, 'source_id' => $q->source_id]);
        }

        return view('admin.flashcards.card-form', $this->formData($deck, $card));
    }

    public function store(Request $request, FlashcardDeck $deck): RedirectResponse
    {
        $card = new Flashcard($this->validated($request));
        $card->flashcard_deck_id = $deck->id;
        $card->status = $request->boolean('publish') ? Flashcard::PUBLISHED : Flashcard::UNPUBLISHED;
        $card->sort_order = (int) $deck->cards()->max('sort_order') + 1;
        $card->created_by = $request->user()->id;
        $card->save();
        Audit::record('flashcard.crear', $card, $card->shortFront());

        $redirect = $request->input('after') === 'new'
            ? redirect()->route('admin.decks.cards.create', $deck)
            : redirect()->route('admin.decks.show', $deck);

        return $redirect->with('success', 'Tarjeta creada'.($card->isPublished() ? ' y publicada.' : '.'));
    }

    public function edit(FlashcardDeck $deck, Flashcard $card): View
    {
        abort_unless($card->flashcard_deck_id === $deck->id, 404);

        return view('admin.flashcards.card-form', $this->formData($deck, $card));
    }

    public function update(Request $request, FlashcardDeck $deck, Flashcard $card): RedirectResponse
    {
        abort_unless($card->flashcard_deck_id === $deck->id, 404);

        $card->fill($this->validated($request));
        if ($request->filled('flashcard_deck_id')) {
            $card->flashcard_deck_id = (int) $request->validate(['flashcard_deck_id' => ['exists:flashcard_decks,id']])['flashcard_deck_id'];
        }
        $changes = Audit::diff($card);
        $card->save();
        Audit::record('flashcard.editar', $card, $card->shortFront(), $changes);

        return redirect()->route('admin.decks.show', $card->flashcard_deck_id)->with('success', 'Tarjeta actualizada.');
    }

    public function status(Request $request, FlashcardDeck $deck, Flashcard $card): RedirectResponse
    {
        abort_unless($card->flashcard_deck_id === $deck->id, 404);
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(Flashcard::STATUSES))]])['status'];

        $card->forceFill(['status' => $status])->save();
        Audit::record('flashcard.estado', $card, Flashcard::STATUSES[$status]);

        return back()->with('success', 'Tarjeta: '.mb_strtolower(Flashcard::STATUSES[$status]).'.');
    }

    public function destroy(FlashcardDeck $deck, Flashcard $card): RedirectResponse
    {
        abort_unless($card->flashcard_deck_id === $deck->id, 404);

        if ($card->reviews()->exists()) {
            $card->forceFill(['status' => Flashcard::ARCHIVED])->save();
            Audit::record('flashcard.archivar', $card, 'Archivada al intentar eliminarla (tiene repasos).');

            return back()->with('warning', 'La tarjeta tiene repasos de estudiantes, así que se archivó en lugar de eliminarse.');
        }

        Audit::record('flashcard.eliminar', $card, $card->shortFront());
        $card->delete();

        return back()->with('success', 'Tarjeta eliminada.');
    }

    private function validated(Request $request): array
    {
        $validator = validator($request->all(), [
            'front' => ['required', 'string', 'max:2000'],
            'back' => ['required', 'string', 'max:4000'],
            'area_id' => ['required', 'exists:areas,id'],
            'topic_id' => ['nullable', Rule::exists('topics', 'id')->where('area_id', $request->input('area_id'))],
            'source_id' => ['nullable', 'exists:sources,id'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'tags' => ['nullable', 'string', 'max:300'],
            'question_uuid' => ['nullable', 'bail', 'string', 'uuid', 'exists:questions,uuid'],
        ], [
            'topic_id.exists' => 'El tema debe pertenecer al área elegida.',
            'question_uuid.exists' => 'No existe una pregunta con ese identificador.',
        ], [
            'front' => 'frente', 'back' => 'reverso', 'area_id' => 'área', 'topic_id' => 'tema',
            'source_id' => 'fuente', 'difficulty' => 'dificultad', 'tags' => 'etiquetas',
        ]);
        $data = $validator->validate();

        $data['tags'] = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))->filter()->unique()->values()->all() ?: null;
        $data['question_id'] = \Illuminate\Support\Str::isUuid((string) ($data['question_uuid'] ?? '')) ? Question::where('uuid', $data['question_uuid'])->value('id') : null;
        unset($data['question_uuid']);

        return $data;
    }

    private function formData(FlashcardDeck $deck, Flashcard $card): array
    {
        return [
            'deck' => $deck,
            'card' => $card,
            'decks' => FlashcardDeck::orderBy('title')->get(['id', 'title']),
            'areas' => Area::ordered()->with('rootTopics.children')->get(),
            'sources' => Source::orderBy('title')->get(),
            'difficulties' => Difficulty::options(),
            'questionUuid' => old('question_uuid', $card->question_id ? Question::whereKey($card->question_id)->value('uuid') : null),
        ];
    }
}
