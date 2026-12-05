<?php

namespace App\Http\Controllers;

use App\Enums\Difficulty;
use App\Models\Area;
use App\Models\Exam;
use App\Models\Question;
use App\Models\SimulationAttempt;
use App\Models\SimulationItem;
use App\Support\SimulationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SimulationController extends Controller
{
    public function __construct(private SimulationService $service) {}

    /** Historial de simulacros y acceso para crear uno nuevo. */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Cierra los simulacros cuyo tiempo terminó mientras el estudiante no estaba.
        $user->simulationAttempts()->where('status', SimulationAttempt::IN_PROGRESS)->get()
            ->each(fn ($a) => $this->service->closeIfExpired($a));

        $attempts = $user->simulationAttempts()->latest('id')->paginate(15);

        return view('simulations.index', [
            'attempts' => $attempts,
            'inProgress' => $user->simulationAttempts()->where('status', SimulationAttempt::IN_PROGRESS)->latest('id')->first(),
            'evolution' => $user->simulationAttempts()->finished()->latest('id')->limit(10)->get()->reverse()->values(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectToActive($request)) {
            return $redirect;
        }

        $cfg = config('serums.simulation');

        return view('simulations.create', [
            'areas' => Area::active()->ordered()->withCount(['questions' => fn ($q) => $q->published()])->get(),
            'difficulties' => Difficulty::options(),
            'publishedTotal' => Question::published()->count(),
            'cfg' => $cfg,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->redirectToActive($request)) {
            return $redirect;
        }

        $cfg = config('serums.simulation');
        $data = $request->validate([
            'kind' => ['required', Rule::in(['general', 'areas', 'examen'])],
            'areas' => ['nullable', 'array', 'required_if:kind,areas'],
            'areas.*' => ['integer', 'exists:areas,id'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'count' => ['nullable', 'required_unless:kind,examen', 'integer', 'min:'.$cfg['min_questions'], 'max:'.$cfg['max_questions']],
            'minutes' => ['nullable', 'required_unless:kind,examen', 'integer', 'min:1', 'max:'.$cfg['max_minutes']],
            'exam_id' => ['nullable', 'required_if:kind,examen', 'integer'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_alternatives' => ['nullable', 'boolean'],
        ], [
            'areas.required_if' => 'Elige al menos un área.',
        ], [
            'count' => 'cantidad de preguntas',
            'minutes' => 'duración',
        ]);

        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_alternatives'] = $request->boolean('shuffle_alternatives');

        $attempt = $this->service->start($request->user(), $data);

        $message = $attempt->total < ($data['count'] ?? $attempt->total)
            ? "Solo había {$attempt->total} preguntas disponibles con esa configuración; el simulacro tiene esa cantidad."
            : null;

        return redirect()->route('simulations.show', $attempt)->with('info', $message);
    }

    /** Pantalla del simulacro en curso. */
    public function show(Request $request, SimulationAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);
        $attempt = $this->service->closeIfExpired($attempt);

        if ($attempt->isFinished()) {
            return redirect()->route('simulations.results', $attempt);
        }

        return view('simulations.show', [
            'attempt' => $attempt,
            'items' => $attempt->items()->get(),
            'remaining' => $attempt->remainingSeconds(),
        ]);
    }

    /** Guarda una respuesta o marca (llamado por JavaScript en cada cambio). */
    public function saveItem(Request $request, SimulationAttempt $attempt, SimulationItem $item): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);
        abort_unless($item->simulation_attempt_id === $attempt->id, 404);

        $data = $request->validate([
            'alternative_id' => ['sometimes', 'nullable', 'integer'],
            'flagged' => ['sometimes', 'boolean'],
        ]);

        try {
            $this->service->saveItem($item->setRelation('attempt', $attempt), $data);
        } catch (ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first(), 'expired' => ! $attempt->acceptsAnswers()], 422);
        }

        return response()->json([
            'ok' => true,
            'remaining' => $attempt->remainingSeconds(),
            'answered' => $attempt->items()->whereNotNull('selected_alternative_id')->count(),
        ]);
    }

    public function submit(Request $request, SimulationAttempt $attempt): RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        $answers = collect($request->input('answers', []))
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->all();

        $auto = $request->boolean('auto') || ! $attempt->acceptsAnswers();
        $attempt = $this->service->submit($attempt, $answers, $auto);
        \App\Support\Companion::for($request->user())?->afterSimulation($attempt);

        return redirect()->route('simulations.results', $attempt)
            ->with('success', $auto ? 'El tiempo terminó y el simulacro se entregó automáticamente.' : 'Simulacro entregado.');
    }

    public function results(Request $request, SimulationAttempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);
        $attempt = $this->service->closeIfExpired($attempt);

        if ($attempt->isInProgress()) {
            return redirect()->route('simulations.show', $attempt);
        }

        $attempt->load('items', 'exam');
        $byArea = $this->service->resultsByArea($attempt);
        $threshold = (int) config('serums.simulation.review_threshold');

        return view('simulations.results', [
            'attempt' => $attempt,
            'byArea' => $byArea,
            'toReview' => $byArea->filter(fn ($r) => $r->percent < $threshold),
            'threshold' => $threshold,
            'filter' => $request->query('ver'),
            'areaIds' => Area::pluck('id', 'name'),
        ]);
    }

    private function authorizeOwner(Request $request, SimulationAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);
    }

    /** Solo un simulacro en curso a la vez. */
    private function redirectToActive(Request $request): ?RedirectResponse
    {
        $active = $request->user()->simulationAttempts()->where('status', SimulationAttempt::IN_PROGRESS)->latest('id')->first();
        if ($active) {
            $active = $this->service->closeIfExpired($active);
            if ($active->isInProgress()) {
                return redirect()->route('simulations.show', $active)
                    ->with('info', 'Tienes un simulacro en curso. Termínalo o entrégalo antes de empezar otro.');
            }
        }

        return null;
    }
}
