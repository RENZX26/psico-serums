<?php

namespace App\Http\Controllers;

use App\Support\ProgressAnalytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Seguimiento y estadísticas del estudiante.
 */
class StatsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $analytics = new ProgressAnalytics($request->user(), (string) $request->query('periodo', '30'));
        $weeks = $analytics->weeklyGoals(8);

        return view('stats.index', [
            'period' => $analytics->period(),
            'periods' => ProgressAnalytics::PERIODS,
            'kpis' => $analytics->kpis(),
            'timeline' => $analytics->timeline(),
            'byArea' => $analytics->byArea(),
            'weakTopics' => $analytics->weakTopics(),
            'weeks' => $weeks,
            'goalStreak' => $analytics->goalStreak($weeks),
            'flashcards' => $analytics->flashcards(),
            'simulations' => $analytics->simulations(),
            'weakThreshold' => ProgressAnalytics::WEAK_THRESHOLD,
            'minAreaAnswers' => ProgressAnalytics::MIN_AREA_ANSWERS,
        ]);
    }
}
