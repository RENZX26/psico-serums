<x-layouts.admin :title="$area->exists ? 'Editar área' : 'Nueva área'" :heading="$area->exists ? 'Editar área' : 'Nueva área'">
    <form method="POST" action="{{ $area->exists ? route('admin.areas.update', $area) : route('admin.areas.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($area->exists) @method('PUT') @endif

        <div>
            <label for="name" class="label">Nombre</label>
            <input id="name" name="name" value="{{ old('name', $area->name) }}" required class="input">
            <x-input-error field="name" />
        </div>
        <div>
            <label for="description" class="label">Descripción <span class="font-normal text-slate-400">(opcional)</span></label>
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $area->description) }}</textarea>
            <x-input-error field="description" />
        </div>
        <div class="flex flex-wrap items-end gap-6">
            <div>
                <label for="sort_order" class="label">Orden</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $area->sort_order) }}" class="input w-28">
            </div>
            <label class="flex items-center gap-2 pb-2.5 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $area->is_active)) class="size-4 rounded border-slate-300 text-turq-600">
                Visible para los estudiantes
            </label>
        </div>

        <div class="flex gap-3 border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.catalog.index') }}" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</x-layouts.admin>
