<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EditorialStatus;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Question;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totalQuestions = Question::count();
        $withSource = Question::whereNotNull('source_id')->count();
        $withExplanation = Question::whereNotNull('explanation')->where('explanation', '!=', '')->count();

        return view('admin.dashboard', [
            'stats' => [
                'questions' => $totalQuestions,
                'published' => Question::where('publication_status', PublicationStatus::Published)->count(),
                'in_review' => Question::where('editorial_status', EditorialStatus::InReview)->count(),
                'drafts' => Question::where('editorial_status', EditorialStatus::Draft)->count(),
                'students' => User::where('role', '!=', 'admin')->count(),
                'active_week' => User::where('last_active_at', '>=', now()->subWeek())->count(),
                'answers_week' => UserAnswer::where('created_at', '>=', now()->subWeek())->count(),
                'with_source_pct' => $totalQuestions ? round($withSource * 100 / $totalQuestions) : 0,
                'with_explanation_pct' => $totalQuestions ? round($withExplanation * 100 / $totalQuestions) : 0,
            ],
            // Preguntas publicadas con más fallos: posibles errores de redacción o de clave.
            'hardest' => Question::published()
                ->withCount(['answers', 'answers as wrong_count' => fn ($q) => $q->where('is_correct', false)])
                ->has('answers', '>=', 5)
                ->orderByDesc('wrong_count')
                ->limit(5)
                ->get(),
            'recentLogs' => AuditLog::with('user')->latest('id')->limit(8)->get(),
            // Rendimiento de todos los estudiantes por área en los últimos 30 días.
            'areaPerformance' => UserAnswer::query()
                ->where('user_answers.created_at', '>=', now()->subDays(30))
                ->join('questions', 'questions.id', '=', 'user_answers.question_id')
                ->join('areas', 'areas.id', '=', 'questions.area_id')
                ->groupBy('areas.id', 'areas.name')
                ->selectRaw('areas.name, COUNT(*) as answered, COUNT(DISTINCT user_answers.user_id) as students')
                ->selectRaw('SUM(CASE WHEN user_answers.is_correct = TRUE THEN 1 ELSE 0 END) as correct')
                ->get()
                ->map(fn ($r) => (object) ['name' => $r->name, 'answered' => (int) $r->answered, 'students' => (int) $r->students, 'accuracy' => (int) round($r->correct * 100 / max(1, $r->answered))])
                ->sortBy('accuracy')
                ->values(),
        ]);
    }

    public function audit(Request $request): View
    {
        $logs = AuditLog::with('user')
            ->when($request->input('action'), fn ($q, $a) => $q->whereLike('action', $a.'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
