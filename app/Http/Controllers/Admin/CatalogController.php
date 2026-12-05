<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Topic;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catálogo académico: áreas, temas y subtemas.
 */
class CatalogController extends Controller
{
    public function index(): View
    {
        $areas = Area::ordered()
            ->withCount('questions')
            ->with(['rootTopics' => fn ($q) => $q->withCount('questions'), 'rootTopics.children' => fn ($q) => $q->withCount('questions')])
            ->get();

        return view('admin.areas.index', ['areas' => $areas]);
    }

    /* ---------------------------- Áreas ---------------------------- */

    public function createArea(): View
    {
        return view('admin.areas.form', ['area' => new Area(['is_active' => true, 'sort_order' => Area::max('sort_order') + 1])]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $data = $this->validateArea($request);
        $area = Area::create($data + ['slug' => $this->uniqueAreaSlug($data['name'])]);
        Audit::record('area.crear', $area, $area->name);

        return redirect()->route('admin.catalog.index')->with('success', "Área «{$area->name}» creada.");
    }

    public function editArea(Area $area): View
    {
        return view('admin.areas.form', ['area' => $area]);
    }

    public function updateArea(Request $request, Area $area): RedirectResponse
    {
        $area->fill($this->validateArea($request, $area));
        $changes = Audit::diff($area);
        $area->save();
        Audit::record('area.editar', $area, $area->name, $changes);

        return redirect()->route('admin.catalog.index')->with('success', 'Área actualizada.');
    }

    public function destroyArea(Area $area): RedirectResponse
    {
        if ($area->topics()->exists() || $area->questions()->exists()) {
            return back()->with('error', 'No se puede eliminar un área que tiene temas o preguntas. Puedes desactivarla.');
        }

        Audit::record('area.eliminar', $area, $area->name);
        $area->delete();

        return back()->with('success', 'Área eliminada.');
    }

    /* ---------------------------- Temas ---------------------------- */

    public function createTopic(Request $request): View
    {
        $topic = new Topic([
            'area_id' => $request->integer('area') ?: null,
            'parent_id' => $request->integer('parent') ?: null,
        ]);

        return view('admin.topics.form', $this->topicFormData($topic));
    }

    public function storeTopic(Request $request): RedirectResponse
    {
        $data = $this->validateTopic($request);
        $topic = Topic::create($data + ['slug' => $this->uniqueTopicSlug($data['area_id'], $data['name'])]);
        Audit::record('tema.crear', $topic, $topic->name);

        return redirect()->route('admin.catalog.index')->with('success', ($topic->parent_id ? 'Subtema' : 'Tema')." «{$topic->name}» creado.");
    }

    public function editTopic(Topic $topic): View
    {
        return view('admin.topics.form', $this->topicFormData($topic));
    }

    public function updateTopic(Request $request, Topic $topic): RedirectResponse
    {
        $data = $this->validateTopic($request, $topic);

        if ($topic->children()->exists() && ! empty($data['parent_id'])) {
            return back()->withInput()->with('error', 'Un tema con subtemas no puede convertirse en subtema.');
        }
        if ((int) $data['area_id'] !== $topic->area_id && $topic->questions()->exists()) {
            return back()->withInput()->with('error', 'No se puede mover a otra área un tema que ya tiene preguntas.');
        }

        $topic->fill($data);
        $changes = Audit::diff($topic);
        $topic->save();
        Audit::record('tema.editar', $topic, $topic->name, $changes);

        return redirect()->route('admin.catalog.index')->with('success', 'Tema actualizado.');
    }

    public function destroyTopic(Topic $topic): RedirectResponse
    {
        $hasQuestions = $topic->questions()->exists()
            || \App\Models\Question::where('subtopic_id', $topic->id)->exists();

        if ($topic->children()->exists() || $hasQuestions) {
            return back()->with('error', 'No se puede eliminar un tema que tiene subtemas o preguntas.');
        }

        Audit::record('tema.eliminar', $topic, $topic->name);
        $topic->delete();

        return back()->with('success', 'Tema eliminado.');
    }

    /* ------------------------------------------------------------------ */

    private function validateArea(Request $request, ?Area $area = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('areas', 'name')->ignore($area?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['name' => 'nombre', 'description' => 'descripción', 'sort_order' => 'orden']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function validateTopic(Request $request, ?Topic $topic = null): array
    {
        $data = $request->validate([
            'area_id' => ['required', 'exists:areas,id'],
            'parent_id' => [
                'nullable',
                Rule::exists('topics', 'id')->where('area_id', $request->input('area_id'))->whereNull('parent_id'),
                Rule::notIn([$topic?->id]),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'parent_id.exists' => 'El tema padre debe pertenecer a la misma área y no ser un subtema.',
        ], ['area_id' => 'área', 'parent_id' => 'tema padre', 'name' => 'nombre', 'description' => 'descripción']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['parent_id'] = $data['parent_id'] ?? null;

        return $data;
    }

    private function topicFormData(Topic $topic): array
    {
        return [
            'topic' => $topic,
            'areas' => Area::ordered()->with('rootTopics')->get(),
        ];
    }

    private function uniqueAreaSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'area';
        $slug = $base;
        $i = 2;
        while (Area::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function uniqueTopicSlug(int|string $areaId, string $name): string
    {
        $base = Str::slug($name) ?: 'tema';
        $slug = $base;
        $i = 2;
        while (Topic::where('area_id', $areaId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
