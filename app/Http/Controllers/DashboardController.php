<?php

namespace App\Http\Controllers;

use App\Support\StudentStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $companion = \App\Support\Companion::for($user)?->immediate();
        $companion?->celebrateMilestones();
        $stats = new StudentStats($user);
        $byArea = $stats->byArea();

        $questionOfTheDay = StudentStats::questionOfTheDay();
        $answeredToday = $questionOfTheDay
            ? $user->answers()->where('question_id', $questionOfTheDay->id)->whereDate('created_at', today())->latest('id')->first()
            : null;

        return view('dashboard', [
            'user' => $user,
            'totals' => $stats->totals(),
            'byArea' => $byArea,
            'weekly' => $stats->weekly(),
            'pendingWrong' => $user->errorNotebook()->whereNull('reinforced_at')->whereHas('question', fn ($q) => $q->published())->count(),
            'flashcards' => app(\App\Support\SpacedRepetition::class)->counts($user),
            'recent' => $stats->recentAnswers(),
            'recommendations' => (new \App\Support\StudyPlanner($user))->recommendations()->take(3),
            'trend' => $trend = (new \App\Support\ProgressAnalytics($user, '90'))->timeline()->take(-8)->values(),
            'trendPoints' => $trend->map(fn ($b) => (object) ['label' => $b->label, 'tip' => $b->tip, 'value' => $b->accuracy]),
            'questionOfTheDay' => $questionOfTheDay,
            'answeredToday' => $answeredToday,
            'streak' => $stats->streak(),
            'loveNote' => $companion?->noteOfTheDay(),
            'cheerReplies' => $companion ? \App\Models\CheerMessage::where('user_id', $user->id)->whereNotNull('replied_at')->whereNull('reply_seen_at')->latest('replied_at')->get() : collect(),
            'activeSimulation' => $user->simulationAttempts()->where('status', \App\Models\SimulationAttempt::IN_PROGRESS)->where('expires_at', '>', now())->latest('id')->first(),
            'lastSimulation' => $user->simulationAttempts()->finished()->latest('id')->first(),
        ]);
    }
}
