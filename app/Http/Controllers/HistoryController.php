<?php

namespace App\Http\Controllers;

use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'result' => ['nullable', 'in:correcta,incorrecta'],
            'area' => ['nullable', 'integer'],
        ]);

        $answers = $request->user()->answers()
            ->with('question:id,uuid,area_id,publication_status')
            ->when(($filters['result'] ?? null) === 'correcta', fn ($q) => $q->where('is_correct', true))
            ->when(($filters['result'] ?? null) === 'incorrecta', fn ($q) => $q->where('is_correct', false))
            ->when($filters['area'] ?? null, fn ($q, $area) => $q->whereHas('question', fn ($qq) => $qq->where('area_id', $area)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('history.index', [
            'answers' => $answers,
            'filters' => $filters,
            'areas' => Area::active()->ordered()->get(),
        ]);
    }
}
