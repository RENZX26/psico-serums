<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Difficulty;
use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Question;
use App\Models\Source;
use App\Models\Topic;
use App\Support\Audit;
use App\Support\QuestionImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'integer'],
            'editorial' => ['nullable', Rule::enum(EditorialStatus::class)],
            'publication' => ['nullable', Rule::enum(PublicationStatus::class)],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
        ]);

        $questions = Question::query()
            ->with(['area', 'topic', 'correctAlternative'])
            ->withCount('answers')
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w->whereLike('statement', "%{$term}%")->when(\Illuminate\Support\Str::isUuid($term), fn ($u) => $u->orWhere('uuid', $term)));
            })
            ->when($filters['area'] ?? null, fn ($q, $v) => $q->where('area_id', $v))
            ->when($filters['editorial'] ?? null, fn ($q, $v) => $q->where('editorial_status', $v))
            ->when($filters['publication'] ?? null, fn ($q, $v) => $q->where('publication_status', $v))
            ->when($filters['difficulty'] ?? null, fn ($q, $v) => $q->where('difficulty', $v))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.questions.index', [
            'questions' => $questions,
            'filters' => $filters,
            'areas' => Area::ordered()->get(),
            'counts' => Question::query()
                ->select('publication_status', DB::raw('COUNT(*) as total'))
                ->groupBy('publication_status')
                ->pluck('total', 'publication_status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.questions.form', $this->formData(new Question([
            'difficulty' => Difficulty::Intermediate,
            'editorial_status' => EditorialStatus::Draft,
            'verification_status' => VerificationStatus::Own,
            'type' => Question::TYPE_SINGLE,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $alternatives, $correct] = $this->validated($request);

        $question = DB::transaction(function () use ($data, $alternatives, $correct, $request) {
            $question = new Question($data);
            $question->type = Question::TYPE_SINGLE;
            $question->publication_status = PublicationStatus::Unpublished;
            $question->created_by = $request->user()->id;
            $question->updated_by = $request->user()->id;
            $this->markReview($question, $request);
            $question->save();

            $this->syncAlternatives($question, $alternatives, $correct);
            Audit::record('pregunta.crear', $question, $question->shortStatement(120));

            return $question;
        });

        $message = 'Pregunta creada.';
        if ($question->possibleDuplicates()->isNotEmpty()) {
            $message .= ' Atención: existe otra pregunta con el mismo enunciado.';
        }

        if ($request->input('after') === 'new') {
            return redirect()->route('admin.questions.create')->with('success', $message);
        }

        return redirect()->route('admin.questions.show', $question)->with('success', $message);
    }

    public function show(Question $question): View
    {
        $question->load(['alternatives', 'area', 'topic', 'subtopic', 'source', 'creator', 'updater']);

        $stats = $question->answers()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_correct = TRUE THEN 1 ELSE 0 END) as correct')
            ->first();

        return view('admin.questions.show', [
            'question' => $question,
            'blockers' => $question->publicationBlockers(),
            'duplicates' => $question->possibleDuplicates(),
            'answerStats' => $stats,
        ]);
    }

    public function edit(Question $question): View
    {
        $question->load('alternatives');

        return view('admin.questions.form', $this->formData($question));
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        [$data, $alternatives, $correct] = $this->validated($request);

        $unpublished = false;

        DB::transaction(function () use ($question, $data, $alternatives, $correct, $request, &$unpublished) {
            $question->fill($data);
            $question->updated_by = $request->user()->id;
            $this->markReview($question, $request);

            $contentChanged = $question->isDirty(Question::VERSIONED_FIELDS)
                || $this->alternativesChanged($question, $alternatives, $correct);

            if ($contentChanged) {
                // Las respuestas anteriores conservan su copia; el historial no cambia.
                $question->version = $question->version + 1;
            }

            $changes = Audit::diff($question);
            $question->save();
            $this->syncAlternatives($question, $alternatives, $correct);

            // Una pregunta publicada que deja de cumplir las reglas se retira.
            $question->load('alternatives');
            if ($question->isPublished() && $question->publicationBlockers()) {
                $question->publication_status = PublicationStatus::Unpublished;
                $question->save();
                $unpublished = true;
            }

            Audit::record('pregunta.editar', $question, $contentChanged ? "Nueva versión v{$question->version}" : 'Datos de clasificación', $changes);
        });

        return redirect()->route('admin.questions.show', $question)->with(
            $unpublished ? 'warning' : 'success',
            $unpublished
                ? 'Cambios guardados. La pregunta se despublicó porque ya no cumple las reglas de publicación.'
                : 'Cambios guardados.'
        );
    }

    public function destroy(Question $question): RedirectResponse
    {
        $inUse = $question->answers()->exists()
            || \App\Models\SimulationItem::where('question_id', $question->id)->exists()
            || $question->exams()->exists();

        if ($inUse) {
            // Las preguntas usadas no se borran: se archivan para conservar el historial.
            $question->update(['publication_status' => PublicationStatus::Archived]);
            Audit::record('pregunta.archivar', $question, 'Archivada al intentar eliminarla (está en uso).');

            return redirect()->route('admin.questions.index')
                ->with('warning', 'La pregunta tiene respuestas de estudiantes o forma parte de una evaluación, así que se archivó en lugar de eliminarse.');
        }

        Audit::record('pregunta.eliminar', $question, $question->shortStatement(120), ['uuid' => $question->uuid]);
        $question->delete();

        return redirect()->route('admin.questions.index')->with('success', 'Pregunta eliminada.');
    }

    public function publish(Question $question): RedirectResponse
    {
        $blockers = $question->publicationBlockers();
        if ($blockers) {
            return back()->with('error', 'No se puede publicar: '.implode(' ', $blockers));
        }

        $question->publication_status = PublicationStatus::Published;
        $question->published_at ??= now();
        $question->save();
        Audit::record('pregunta.publicar', $question);

        return back()->with('success', 'Pregunta publicada. Ya está disponible para los estudiantes.');
    }

    public function unpublish(Question $question): RedirectResponse
    {
        $question->update(['publication_status' => PublicationStatus::Unpublished]);
        Audit::record('pregunta.despublicar', $question);

        return back()->with('success', 'La pregunta ya no es visible para los estudiantes.');
    }

    public function archive(Question $question): RedirectResponse
    {
        $question->update(['publication_status' => PublicationStatus::Archived]);
        Audit::record('pregunta.archivar', $question);

        return back()->with('success', 'Pregunta archivada. Se conserva en el historial de los estudiantes.');
    }

    /* ----------------------------------------------------------------- */

    private function formData(Question $question): array
    {
        $alternatives = [];
        foreach (QuestionImporter::LABELS as $label) {
            $existing = $question->exists ? $question->alternatives->firstWhere('label', $label) : null;
            $alternatives[$label] = [
                'text' => old("alternatives.$label.text", $existing?->text),
                'justification' => old("alternatives.$label.justification", $existing?->justification),
            ];
        }

        return [
            'question' => $question,
            'alternatives' => $alternatives,
            'correct' => old('correct', $question->exists ? $question->alternatives->firstWhere('is_correct', true)?->label : null),
            'areas' => Area::ordered()->with('rootTopics.children')->get(),
            'sources' => Source::orderBy('title')->get(),
            'difficulties' => Difficulty::options(),
            'editorialStatuses' => EditorialStatus::options(),
            'verificationStatuses' => VerificationStatus::options(),
        ];
    }

    /**
     * @return array{0: array, 1: array<string, array{text: string, justification: ?string}>, 2: string}
     */
    private function validated(Request $request): array
    {
        $labels = QuestionImporter::LABELS;

        $validator = validator($request->all(), [
            'area_id' => ['required', 'exists:areas,id'],
            'topic_id' => ['required', Rule::exists('topics', 'id')->where('area_id', $request->input('area_id'))->whereNull('parent_id')],
            'subtopic_id' => ['nullable', Rule::exists('topics', 'id')->where('parent_id', $request->input('topic_id'))],
            'source_id' => ['nullable', 'exists:sources,id'],
            'statement' => ['required', 'string', 'min:10', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:8000'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'provenance' => ['nullable', 'string', 'max:190'],
            'verification_status' => ['required', Rule::enum(VerificationStatus::class)],
            'editorial_status' => ['required', Rule::enum(EditorialStatus::class)],
            'alternatives' => ['required', 'array'],
            'alternatives.*.text' => ['nullable', 'string', 'max:2000'],
            'alternatives.*.justification' => ['nullable', 'string', 'max:3000'],
            'correct' => ['required', Rule::in($labels)],
        ], [
            'topic_id.exists' => 'El tema elegido no pertenece al área seleccionada.',
            'subtopic_id.exists' => 'El subtema elegido no pertenece al tema seleccionado.',
            'correct.required' => 'Marca cuál es la alternativa correcta.',
        ], [
            'area_id' => 'área',
            'topic_id' => 'tema',
            'subtopic_id' => 'subtema',
            'source_id' => 'fuente',
            'statement' => 'enunciado',
            'explanation' => 'explicación',
            'difficulty' => 'dificultad',
            'provenance' => 'procedencia',
            'verification_status' => 'verificación',
            'editorial_status' => 'estado editorial',
        ]);

        $validator->after(function (Validator $v) use ($request, $labels) {
            $filled = collect($labels)->filter(fn ($l) => filled($request->input("alternatives.$l.text")))->values()->all();

            if (count($filled) < 2) {
                $v->errors()->add('alternatives', 'Escribe al menos dos alternativas.');
            } elseif ($filled !== array_slice($labels, 0, count($filled))) {
                $v->errors()->add('alternatives', 'Llena las alternativas en orden (A, B, C…) sin dejar huecos.');
            }
            if ($request->filled('correct') && ! filled($request->input('alternatives.'.$request->input('correct').'.text'))) {
                $v->errors()->add('correct', 'La alternativa marcada como correcta está vacía.');
            }
            if ($request->input('verification_status') === VerificationStatus::OfficialVerified->value && ! $request->filled('source_id')) {
                $v->errors()->add('source_id', 'Para marcar una pregunta como oficial verificada debes indicar la fuente que lo comprueba.');
            }
        });

        $valid = $validator->validate();

        $alternatives = [];
        foreach ($labels as $label) {
            $text = trim((string) ($valid['alternatives'][$label]['text'] ?? ''));
            if ($text !== '') {
                $alternatives[$label] = [
                    'text' => $text,
                    'justification' => trim((string) ($valid['alternatives'][$label]['justification'] ?? '')) ?: null,
                ];
            }
        }

        $data = collect($valid)->only([
            'area_id', 'topic_id', 'subtopic_id', 'source_id', 'statement', 'explanation',
            'difficulty', 'provenance', 'verification_status', 'editorial_status',
        ])->all();

        return [$data, $alternatives, $valid['correct']];
    }

    private function markReview(Question $question, Request $request): void
    {
        if ($question->isDirty('editorial_status') && $question->editorial_status === EditorialStatus::Approved) {
            $question->reviewed_by = $request->user()->id;
            $question->reviewed_at = now();
        }
    }

    private function alternativesChanged(Question $question, array $alternatives, string $correct): bool
    {
        $current = $question->alternatives()->get()->mapWithKeys(fn ($a) => [$a->label => [$a->text, $a->is_correct]])->all();
        $new = collect($alternatives)->mapWithKeys(fn ($a, $label) => [$label => [$a['text'], $label === $correct]])->all();
        ksort($current);
        ksort($new);

        return $current !== $new;
    }

    private function syncAlternatives(Question $question, array $alternatives, string $correct): void
    {
        $question->alternatives()->whereNotIn('label', array_keys($alternatives))->delete();

        $i = 0;
        foreach ($alternatives as $label => $alt) {
            $question->alternatives()->updateOrCreate(
                ['label' => $label],
                [
                    'text' => $alt['text'],
                    'justification' => $alt['justification'],
                    'is_correct' => $label === $correct,
                    'sort_order' => $i++,
                ]
            );
        }
    }
}
