<?php

namespace App\Http\Controllers;

use App\Enums\ExamDocumentType;
use App\Enums\VerificationStatus;
use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Archivo de exámenes anteriores (vista del estudiante).
 */
class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::enum(ExamDocumentType::class)],
            'verification' => ['nullable', Rule::enum(VerificationStatus::class)],
        ]);

        $exams = Exam::published()
            ->withCount(['questions as published_questions_count' => fn ($q) => $q->published()])
            ->with('source')
            ->when($filters['year'] ?? null, fn ($q, $v) => $q->where('year', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('document_type', $v))
            ->when($filters['verification'] ?? null, fn ($q, $v) => $q->where('verification_status', $v))
            ->orderByDesc('year')
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('exams.index', [
            'exams' => $exams,
            'filters' => $filters,
            'years' => Exam::published()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year'),
            'types' => ExamDocumentType::options(),
            'verifications' => VerificationStatus::options(),
        ]);
    }

    public function show(Request $request, Exam $exam): View
    {
        abort_unless($exam->is_published || $request->user()->isAdmin(), 404);

        $exam->load('source');
        $questions = $exam->publishedQuestions()->with('area')->get();
        $userAttempts = $request->user()->simulationAttempts()->where('exam_id', $exam->id)->latest('id')->limit(5)->get();

        return view('exams.show', [
            'exam' => $exam,
            'questions' => $questions,
            'byArea' => $questions->groupBy(fn ($q) => $q->area->name)->map->count()->sortDesc(),
            'minutes' => $exam->suggestedMinutes($questions->count()),
            'attempts' => $userAttempts,
        ]);
    }

    /** Documento original, solo si se cargó con autorización. Nunca con enlace público. */
    public function document(Request $request, Exam $exam): StreamedResponse
    {
        abort_unless(($exam->is_published || $request->user()->isAdmin()) && $exam->document_path, 404);
        abort_unless(Storage::disk(config('serums.private_disk'))->exists($exam->document_path), 404);

        return Storage::disk(config('serums.private_disk'))->download($exam->document_path, $exam->document_name ?? 'examen.pdf');
    }
}
