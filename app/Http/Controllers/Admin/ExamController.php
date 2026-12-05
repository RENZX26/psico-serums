<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamDocumentType;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Source;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function index(): View
    {
        return view('admin.exams.index', [
            'exams' => Exam::withCount([
                'questions',
                'questions as published_questions_count' => fn ($q) => $q->published(),
                'attempts',
            ])->orderByDesc('year')->orderBy('title')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.exams.form', $this->formData(new Exam([
            'career' => 'Psicología',
            'document_type' => ExamDocumentType::Compiled,
            'verification_status' => VerificationStatus::Unverified,
            'year' => now()->year,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $exam = new Exam($this->validated($request));
        $exam->slug = $this->uniqueSlug($exam->title);
        $exam->is_published = false;
        $exam->created_by = $request->user()->id;
        $exam->save();
        $this->storeDocument($request, $exam);

        Audit::record('examen.crear', $exam, $exam->title);

        return redirect()->route('admin.exams.show', $exam)->with('success', 'Evaluación creada. Ahora asocia sus preguntas.');
    }

    public function show(Request $request, Exam $exam): View
    {
        $exam->load(['source', 'questions.area', 'questions.correctAlternative']);

        $search = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'integer'],
        ]);

        $candidates = collect();
        if (! empty($search['q']) || ! empty($search['area'])) {
            $candidates = Question::query()
                ->whereNotIn('id', $exam->questions->pluck('id'))
                ->when($search['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('statement', "%{$t}%")->when(\Illuminate\Support\Str::isUuid($t), fn ($u) => $u->orWhere('uuid', $t))))
                ->when($search['area'] ?? null, fn ($q, $a) => $q->where('area_id', $a))
                ->with('area')
                ->latest('id')
                ->limit(30)
                ->get();
        }

        return view('admin.exams.show', [
            'exam' => $exam,
            'blockers' => $exam->publicationBlockers(),
            'candidates' => $candidates,
            'search' => $search,
            'areas' => Area::ordered()->get(),
        ]);
    }

    public function edit(Exam $exam): View
    {
        return view('admin.exams.form', $this->formData($exam));
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $exam->fill($this->validated($request));
        $changes = Audit::diff($exam);
        $exam->save();
        $this->storeDocument($request, $exam);

        if ($request->boolean('remove_document') && $exam->document_path) {
            Storage::disk(config('serums.private_disk'))->delete($exam->document_path);
            $exam->forceFill(['document_path' => null, 'document_name' => null])->save();
            $changes['documento'] = 'eliminado';
        }

        // Si deja de cumplir las reglas, se retira de la vista de estudiantes.
        $warning = null;
        if ($exam->is_published && $exam->publicationBlockers()) {
            $exam->forceFill(['is_published' => false])->save();
            $warning = 'Cambios guardados. La evaluación se despublicó porque ya no cumple las reglas de publicación.';
        }

        Audit::record('examen.editar', $exam, $exam->title, $changes);

        return redirect()->route('admin.exams.show', $exam)->with($warning ? 'warning' : 'success', $warning ?? 'Evaluación actualizada.');
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        if ($exam->attempts()->exists()) {
            $exam->forceFill(['is_published' => false])->save();
            Audit::record('examen.retirar', $exam, $exam->title);

            return redirect()->route('admin.exams.index')
                ->with('warning', 'La evaluación tiene simulacros de estudiantes, así que se retiró (despublicó) en lugar de eliminarse.');
        }

        if ($exam->document_path) {
            Storage::disk(config('serums.private_disk'))->delete($exam->document_path);
        }
        Audit::record('examen.eliminar', $exam, $exam->title);
        $exam->delete();

        return redirect()->route('admin.exams.index')->with('success', 'Evaluación eliminada.');
    }

    public function publish(Exam $exam): RedirectResponse
    {
        if ($blockers = $exam->publicationBlockers()) {
            return back()->with('error', 'No se puede publicar: '.implode(' ', $blockers));
        }

        $exam->forceFill(['is_published' => true])->save();
        Audit::record('examen.publicar', $exam, $exam->title);

        return back()->with('success', 'Evaluación publicada en el archivo de exámenes.');
    }

    public function unpublish(Exam $exam): RedirectResponse
    {
        $exam->forceFill(['is_published' => false])->save();
        Audit::record('examen.despublicar', $exam, $exam->title);

        return back()->with('success', 'La evaluación ya no es visible para los estudiantes.');
    }

    /* ---------------------- Preguntas de la evaluación ---------------------- */

    public function attach(Request $request, Exam $exam): RedirectResponse
    {
        $data = $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ], ['question_ids.required' => 'Selecciona al menos una pregunta.']);

        $next = (int) $exam->questions()->max('position');
        $existing = $exam->questions()->pluck('questions.id')->all();
        $new = array_values(array_diff(array_map('intval', $data['question_ids']), $existing));

        foreach ($new as $i => $id) {
            $exam->questions()->attach($id, ['position' => $next + $i + 1]);
        }

        Audit::record('examen.agregar_preguntas', $exam, count($new).' preguntas agregadas', ['ids' => $new]);

        return back()->with('success', count($new).' '.(count($new) === 1 ? 'pregunta agregada' : 'preguntas agregadas').'.');
    }

    public function detach(Exam $exam, Question $question): RedirectResponse
    {
        $exam->questions()->detach($question->id);
        $this->renumber($exam);
        Audit::record('examen.quitar_pregunta', $exam, "Pregunta #{$question->id}");

        $warning = $exam->is_published && $exam->publicationBlockers();
        if ($warning) {
            $exam->forceFill(['is_published' => false])->save();
        }

        return back()->with($warning ? 'warning' : 'success', $warning ? 'Pregunta quitada. La evaluación se despublicó porque quedó sin preguntas publicadas.' : 'Pregunta quitada de la evaluación.');
    }

    public function move(Request $request, Exam $exam, Question $question): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($exam, $question, $direction) {
            $ids = $exam->questions()->pluck('questions.id')->values()->all();
            $index = array_search($question->id, $ids, true);
            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if ($index === false || ! isset($ids[$swap])) {
                return;
            }
            [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
            foreach ($ids as $pos => $id) {
                $exam->questions()->updateExistingPivot($id, ['position' => $pos + 1]);
            }
        });

        return back();
    }

    /* ------------------------------------------------------------------------ */

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:'.(now()->year + 1)],
            'call' => ['nullable', 'string', 'max:60'],
            'career' => ['required', 'string', 'max:80'],
            'document_type' => ['required', Rule::enum(ExamDocumentType::class)],
            'source_id' => ['nullable', 'exists:sources,id', 'required_if:verification_status,oficial_verificada'],
            'verification_status' => ['required', Rule::enum(VerificationStatus::class)],
            'description' => ['nullable', 'string', 'max:3000'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:'.config('serums.simulation.max_minutes')],
            'document' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'document_authorized' => $request->hasFile('document') ? ['accepted'] : ['nullable'],
        ], [
            'source_id.required_if' => 'Para marcar la evaluación como oficial verificada debes indicar la fuente que lo comprueba.',
            'document_authorized.accepted' => 'Confirma que cuentas con autorización para cargar el documento.',
        ], [
            'title' => 'título', 'year' => 'año', 'call' => 'convocatoria', 'career' => 'carrera',
            'document_type' => 'tipo', 'source_id' => 'fuente', 'verification_status' => 'verificación',
            'duration_minutes' => 'duración', 'document' => 'documento',
        ]);

        return collect($data)->except(['document', 'document_authorized'])->all();
    }

    private function storeDocument(Request $request, Exam $exam): void
    {
        if (! $request->hasFile('document')) {
            return;
        }

        if ($exam->document_path) {
            Storage::disk(config('serums.private_disk'))->delete($exam->document_path);
        }

        $file = $request->file('document');
        $path = $file->storeAs('exams', $exam->id.'-'.Str::random(12).'.pdf', config('serums.private_disk'));
        $exam->forceFill([
            'document_path' => $path,
            'document_name' => Str::limit($file->getClientOriginalName(), 180, ''),
        ])->save();
    }

    private function renumber(Exam $exam): void
    {
        foreach ($exam->questions()->pluck('questions.id')->values() as $pos => $id) {
            $exam->questions()->updateExistingPivot($id, ['position' => $pos + 1]);
        }
    }

    private function formData(Exam $exam): array
    {
        return [
            'exam' => $exam,
            'types' => ExamDocumentType::options(),
            'verifications' => VerificationStatus::options(),
            'sources' => Source::orderBy('title')->get(),
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'examen';
        $slug = $base;
        $i = 2;
        while (Exam::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
