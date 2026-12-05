<?php

namespace App\Http\Controllers;

use App\Support\StudyPlanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Plan de estudio semanal con recomendaciones basadas en reglas.
 */
class StudyPlanController extends Controller
{
    public function index(Request $request): View
    {
        $planner = new StudyPlanner($request->user());

        return view('plan.index', [
            'user' => $request->user(),
            'recommendations' => $planner->recommendations(),
            'pace' => $planner->weeklyPace(),
            'suggested' => $planner->suggestedGoal(),
            'exam' => $planner->examPace(),
        ]);
    }

    /** Aplica la meta semanal sugerida (o una elegida por el estudiante). */
    public function goal(Request $request): RedirectResponse
    {
        $data = $request->validate(['weekly_goal' => ['required', 'integer', 'min:5', 'max:2000']], [], ['weekly_goal' => 'meta semanal']);
        $request->user()->update($data);

        return back()->with('success', "Tu meta semanal ahora es de {$data['weekly_goal']} preguntas.");
    }
}
