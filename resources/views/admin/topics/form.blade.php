@php
    $isSub = old('parent_id', $topic->parent_id);
    $label = $topic->exists ? 'Editar '.($topic->parent_id ? 'subtema' : 'tema') : ($isSub ? 'Nuevo subtema' : 'Nuevo tema');
@endphp

<x-layouts.admin :title="$label" :heading="$label">
    <form method="POST" action="{{ $topic->exists ? route('admin.topics.update', $topic) : route('admin.topics.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($topic->exists) @method('PUT') @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="area_id" class="label">Área</label>
                <select id="area_id" name="area_id" required class="input">
                    <option value="">Selecciona…</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $topic->area_id) == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
                <x-input-error field="area_id" />
            </div>
            <div>
                <label for="parent_id" class="label">Tema padre <span class="font-normal text-slate-400">(solo para subtemas)</span></label>
                <select id="parent_id" name="parent_id" class="input" data-depends-on="area_id">
                    <option value="">— Es un tema principal —</option>
                    @foreach ($areas as $area)
                        @foreach ($area->rootTopics as $root)
                            @continue($root->id === $topic->id)
                            <option value="{{ $root->id }}" data-parent="{{ $area->id }}" @selected(old('parent_id', $topic->parent_id) == $root->id)>{{ $root->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <x-input-error field="parent_id" />
            </div>
        </div>

        <div>
            <label for="name" class="label">Nombre</label>
            <input id="name" name="name" value="{{ old('name', $topic->name) }}" required class="input">
            <x-input-error field="name" />
        </div>
        <div>
            <label for="description" class="label">Descripción <span class="font-normal text-slate-400">(opcional)</span></label>
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $topic->description) }}</textarea>
        </div>
        <div>
            <label for="sort_order" class="label">Orden</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $topic->sort_order ?? 0) }}" class="input w-28">
        </div>

        <div class="flex gap-3 border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.catalog.index') }}" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</x-layouts.admin>
