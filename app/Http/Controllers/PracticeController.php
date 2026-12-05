<?php

namespace App\Http\Controllers;

use App\Enums\Difficulty;
use App\Models\Area;
use App\Models\Question;
use App\Models\Source;
use App\Models\UserAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Banco de preguntas en modo práctica: el estudiante responde y ve la
 * explicación inmediatamente después.
 */
class PracticeController extends Controller
{
    private const STATUSES = ['no_resuelta', 'correcta', 'incorrecta', 'cuaderno', 'favorita'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $user = $request->user();

        $questions = Question::published()
            ->filter($filters, $user)
            ->with(['area', 'topic', 'subtopic'])
            ->orderBy('area_id')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $ids = $questions->pluck('id');

        // Último resultado del usuario para cada pregunta de la página.
        $lastResults = UserAnswer::query()
            ->where('user_id', $user->id)
            ->whereIn('question_id', $ids)
            ->orderBy('id')
            ->get(['question_id', 'is_correct'])
            ->keyBy('question_id')
            ->map(fn ($a) => $a->is_correct);

        $favoriteIds = $user->favoriteQuestions()->whereIn('questions.id', $ids)->pluck('questions.id')->flip();

        return view('practice.index', [
            'questions' => $questions,
            'filters' => $filters,
            'lastResults' => $lastResults,
            'favoriteIds' => $favoriteIds,
            'areas' => Area::active()->ordered()->with('rootTopics.children')->get(),
            'sources' => Source::whereHas('questions', fn ($q) => $q->published())->orderBy('title')->get(),
            'difficulties' => Difficulty::options(),
            'exam' => ! empty($filters['exam']) ? \App\Models\Exam::published()->find($filters['exam']) : null,
            'statuses' => [
                'no_resuelta' => 'No resueltas',
                'correcta' => 'Correctas',
                'incorrecta' => 'Incorrectas',
                'cuaderno' => 'En mi cuaderno de errores',
                'favorita' => 'Favoritas',
            ],
        ]);
    }

    /** Elige una pregunta al azar con los filtros dados, priorizando las no resueltas. */
    public function start(Request $request): RedirectResponse
    {
        $filters = $this->filters($request);
        $user = $request->user();
        $except = $request->integer('except') ?: null;

        $base = fn () => Question::published()
            ->filter($filters, $user)
            ->when($except, fn ($q) => $q->whereKeyNot($except));

        $question = null;
        if (empty($filters['status'])) {
            $question = $base()->whereDoesntHave('answers', fn ($a) => $a->where('user_id', $user->id))->inRandomOrder()->first();
        }
        $question ??= $base()->inRandomOrder()->first();

        if (! $question) {
            return redirect()->route('practice.index', $filters)
                ->with('info', 'No hay más preguntas con esos filtros. Prueba con otra combinación.');
        }

        return redirect()->route('practice.show', ['question' => $question->uuid] + $filters);
    }

    public function show(Request $request, Question $question): View
    {
        $this->ensureVisible($request, $question);

        $question->load(['alternatives', 'area', 'topic', 'subtopic']);
        $request->session()->put('practice_started.'.$question->id, now()->timestamp);

        $previous = $request->user()->answers()->where('question_id', $question->id)->count();

        return view('practice.show', [
            'question' => $question,
            'filters' => $this->filters($request),
            'previousAttempts' => $previous,
            'isFavorite' => $request->user()->favoriteQuestions()->whereKey($question->id)->exists(),
        ]);
    }

    public function answer(Request $request, Question $question): RedirectResponse
    {
        $this->ensureVisible($request, $question);
        $user = $request->user();

        $data = $request->validate([
            'alternative_id' => [
                'required',
                Rule::exists('alternatives', 'id')->where('question_id', $question->id),
            ],
        ], [
            'alternative_id.required' => 'Selecciona una alternativa antes de responder.',
        ]);

        $alternative = $question->alternatives()->findOrFail($data['alternative_id']);

        $startedAt = $request->session()->pull('practice_started.'.$question->id);
        $seconds = $startedAt ? min(now()->timestamp - (int) $startedAt, 3600) : null;

        $answer = UserAnswer::create([
            'user_id' => $user->id,
            'question_id' => $question->id,
            'alternative_id' => $alternative->id,
            'selected_label' => $alternative->label,
            'is_correct' => $alternative->is_correct,
            'mode' => 'practica',
            'time_spent_seconds' => $seconds,
            'attempt_number' => $user->answers()->where('question_id', $question->id)->count() + 1,
            'question_version' => $question->version,
            'question_snapshot' => $question->snapshot(),
        ]);

        \App\Support\Companion::for($user)?->afterAnswer($answer);

        return redirect()->route('practice.result', ['answer' => $answer] + $this->filters($request));
    }

    public function result(Request $request, UserAnswer $answer): View
    {
        abort_unless($answer->user_id === $request->user()->id, 404);

        $answer->load('question');

        return view('practice.result', [
            'answer' => $answer,
            'snapshot' => $answer->question_snapshot,
            'question' => $answer->question,
            'filters' => $this->filters($request),
            'isFavorite' => $request->user()->favoriteQuestions()->whereKey($answer->question_id)->exists(),
            'timesWrong' => $request->user()->answers()->where('question_id', $answer->question_id)->where('is_correct', false)->count(),
        ]);
    }

    public function toggleFavorite(Request $request, Question $question): RedirectResponse
    {
        $this->ensureVisible($request, $question);

        $result = $request->user()->favoriteQuestions()->toggle($question->id);
        $added = ! empty($result['attached']);

        return back()->with('success', $added ? 'Pregunta guardada en favoritas.' : 'Pregunta quitada de favoritas.');
    }

    /** Los estudiantes solo ven preguntas publicadas; el administrador puede previsualizar. */
    private function ensureVisible(Request $request, Question $question): void
    {
        abort_unless($question->isPublished() || $request->user()->isAdmin(), 404);
    }

    private function filters(Request $request): array
    {
        $valid = $request->validate([
            'area' => ['nullable', 'integer'],
            'topic' => ['nullable', 'integer'],
            'subtopic' => ['nullable', 'integer'],
            'difficulty' => ['nullable', Rule::in(array_keys(Difficulty::options()))],
            'source' => ['nullable', 'integer'],
            'exam' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        return array_filter($valid, fn ($v) => $v !== null && $v !== '');
    }
}
