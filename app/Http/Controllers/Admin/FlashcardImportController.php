<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\FlashcardImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FlashcardImportController extends Controller
{
    private const SESSION_KEY = 'flashcard_import';

    public function index(Request $request): View
    {
        return view('admin.flashcards.import', ['report' => $request->session()->get(self::SESSION_KEY)]);
    }

    public function template(): Response
    {
        return response(FlashcardImporter::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla-flashcards-psico-serums.csv"',
        ]);
    }

    public function preview(Request $request, FlashcardImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']], [
            'file.required' => 'Selecciona un archivo CSV.',
            'file.mimes' => 'El archivo debe ser CSV. En Excel usa «Guardar como → CSV UTF-8».',
        ]);

        $report = $importer->parse($request->file('file')->getRealPath());
        $report['filename'] = $request->file('file')->getClientOriginalName();
        $request->session()->put(self::SESSION_KEY, $report);

        return redirect()->route('admin.flashcards.import');
    }

    public function confirm(Request $request, FlashcardImporter $importer): RedirectResponse
    {
        $report = $request->session()->get(self::SESSION_KEY);
        if (! $report || ! empty($report['errors']) || empty($report['rows'])) {
            return redirect()->route('admin.flashcards.import')->with('error', 'No hay una importación válida pendiente. Vuelve a subir el archivo.');
        }

        $count = $importer->import($report['rows']);
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.decks.index')
            ->with('success', "Se importaron {$count} tarjetas como «No publicadas». Revísalas y publícalas desde cada mazo.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.flashcards.import');
    }
}
