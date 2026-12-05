<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\QuestionImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ImportController extends Controller
{
    private const SESSION_KEY = 'question_import';

    public function index(Request $request): View
    {
        return view('admin.import.index', ['report' => $request->session()->get(self::SESSION_KEY)]);
    }

    public function template(): Response
    {
        return response(QuestionImporter::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla-preguntas-psico-serums.csv"',
        ]);
    }

    /** Paso 1: valida el archivo y muestra el reporte sin guardar nada. */
    public function preview(Request $request, QuestionImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Selecciona un archivo CSV.',
            'file.mimes' => 'El archivo debe ser CSV. En Excel usa «Guardar como → CSV UTF-8».',
        ]);

        $report = $importer->parse($request->file('file')->getRealPath());
        $report['filename'] = $request->file('file')->getClientOriginalName();

        $request->session()->put(self::SESSION_KEY, $report);

        return redirect()->route('admin.import.index');
    }

    /** Paso 2: importa las filas ya validadas. */
    public function confirm(Request $request, QuestionImporter $importer): RedirectResponse
    {
        $report = $request->session()->get(self::SESSION_KEY);

        if (! $report || ! empty($report['errors']) || empty($report['rows'])) {
            return redirect()->route('admin.import.index')->with('error', 'No hay una importación válida pendiente. Vuelve a subir el archivo.');
        }

        $count = $importer->import($report['rows']);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.questions.index', ['editorial' => 'en_revision'])
            ->with('success', "Se importaron {$count} preguntas. Quedaron «En revisión» y sin publicar hasta que las revises.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.import.index');
    }
}
