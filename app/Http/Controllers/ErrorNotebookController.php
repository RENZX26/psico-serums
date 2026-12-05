<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\ErrorNotebookEntry;
use App\Models\Flashcard;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cuaderno de errores: las preguntas que el estudiante respondió mal.
 */
class ErrorNotebookController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'estado' => ['nullable', 'in:pendientes,reforzadas,todas'],
            'area' => ['nullable', 'integer'],
            'topic' => ['nullable', 'integer'],
            'orden' => ['nullable', 'in:recientes,mas_fallos'],
        ]);
        $status = $filters['estado'] ?? 'pendientes';

        $entries = $user->errorNotebook()
            ->with(['question.area', 'question.topic', 'question.subtopic'])
            ->whereHas('question', function ($q) use ($filters) {
                // Las preguntas archivadas o despublicadas no se pueden volver a resolver.
                $q->published()
                    ->when($filters['area'] ?? null, fn ($w, $v) => $w->where('area_id', $v))
                    ->when($filters['topic'] ?? null, fn ($w, $v) => $w->where('topic_id', $v));
            })
            ->when($status === 'pendientes', fn ($q) => $q->whereNull('reinforced_at'))
            ->when($status === 'reforzadas', fn ($q) => $q->whereNotNull('reinforced_at'))
            ->when(($filters['orden'] ?? 'recientes') === 'mas_fallos',
                fn ($q) => $q->orderByDesc('times_wrong')->orderByDesc('last_wrong_at'),
                fn ($q) => $q->orderByDesc('last_wrong_at'))
            ->paginate(15)
            ->withQueryString();

        // Flashcards relacionadas: enlazadas a la pregunta o del mismo tema.
        $questionIds = $entries->pluck('question_id');
        $topicIds = $entries->pluck('question.topic_id')->filter()->unique();
        $related = Flashcard::published()
            ->where(fn ($q) => $q->whereIn('question_id', $questionIds)->orWhereIn('topic_id', $topicIds))
            ->with('deck')
            ->get();

        $base = $user->errorNotebook()->whereHas('question', fn ($q) => $q->published());

        return view('notebook.index', [
            'entries' => $entries,
            'filters' => $filters,
            'status' => $status,
            'related' => $related,
            'counts' => [
                'pendientes' => (clone $base)->whereNull('reinforced_at')->count(),
                'reforzadas' => (clone $base)->whereNotNull('reinforced_at')->count(),
            ],
            'byArea' => (clone $base)->whereNull('reinforced_at')
                ->join('questions', 'questions.id', '=', 'error_notebook_entries.question_id')
                ->join('areas', 'areas.id', '=', 'questions.area_id')
                ->selectRaw('areas.id, areas.name, COUNT(*) as total')
                ->groupBy('areas.id', 'areas.name')
                ->orderByDesc('total')
                ->get(),
            'areas' => Area::active()->ordered()->with('rootTopics')->get(),
        ]);
    }

    public function toggle(Request $request, Question $question): RedirectResponse
    {
        $entry = ErrorNotebookEntry::where('user_id', $request->user()->id)->where('question_id', $question->id)->firstOrFail();
        $entry->reinforced_at = $entry->isReinforced() ? null : now();
        $entry->save();
        \App\Support\Companion::for($request->user())?->afterActivity();

        return back()->with('success', $entry->isReinforced()
            ? 'Marcada como reforzada. Si vuelves a fallarla, regresará a pendientes.'
            : 'La pregunta volvió a pendientes.');
    }
}
