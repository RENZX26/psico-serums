<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SourceType;
use App\Http\Controllers\Controller;
use App\Models\Source;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SourceController extends Controller
{
    public function index(): View
    {
        return view('admin.sources.index', [
            'sources' => Source::withCount('questions')->orderBy('title')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.sources.form', ['source' => new Source(['type' => SourceType::Own]), 'types' => SourceType::options()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $source = Source::create($this->validated($request));
        Audit::record('fuente.crear', $source, $source->title);

        return redirect()->route('admin.sources.index')->with('success', 'Fuente registrada.');
    }

    public function edit(Source $source): View
    {
        return view('admin.sources.form', ['source' => $source, 'types' => SourceType::options()]);
    }

    public function update(Request $request, Source $source): RedirectResponse
    {
        $source->fill($this->validated($request));
        $changes = Audit::diff($source);
        $source->save();
        Audit::record('fuente.editar', $source, $source->title, $changes);

        return redirect()->route('admin.sources.index')->with('success', 'Fuente actualizada.');
    }

    public function destroy(Source $source): RedirectResponse
    {
        if ($source->questions()->exists()) {
            return back()->with('error', 'No se puede eliminar una fuente que está asociada a preguntas.');
        }

        Audit::record('fuente.eliminar', $source, $source->title);
        $source->delete();

        return back()->with('success', 'Fuente eliminada.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(SourceType::class)],
            'author' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'reference' => ['nullable', 'string', 'max:2000'],
            'url' => ['nullable', 'url', 'max:500'],
            'usage_rights' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'title' => 'título', 'type' => 'tipo', 'author' => 'autor', 'year' => 'año',
            'reference' => 'referencia', 'usage_rights' => 'condiciones de uso',
        ]);
    }
}
