<x-layouts.admin :title="$deck->exists ? 'Editar mazo' : 'Nuevo mazo'" :heading="$deck->exists ? 'Editar mazo' : 'Nuevo mazo'">
    <form method="POST" action="{{ $deck->exists ? route('admin.decks.update', $deck) : route('admin.decks.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($deck->exists) @method('PUT') @endif

        <div>
            <label for="title" class="label">Título</label>
            <input id="title" name="title" value="{{ old('title', $deck->title) }}" required class="input" placeholder="Ej.: Conceptos de psicometría">
            <x-input-error field="title" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="area_id" class="label">Área <span class="font-normal text-slate-400">(opcional)</span></label>
                <select id="area_id" name="area_id" class="input">
                    <option value="">Varias áreas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(old('area_id', $deck->area_id) == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="topic_id" class="label">Tema <span class="font-normal text-slate-400">(opcional)</span></label>
                <select id="topic_id" name="topic_id" class="input" data-depends-on="area_id">
                    <option value="">Ninguno</option>
                    @foreach ($areas as $area)
                        @foreach ($area->rootTopics as $topic)
                            <option value="{{ $topic->id }}" data-parent="{{ $area->id }}" @selected(old('topic_id', $deck->topic_id) == $topic->id)>{{ $topic->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <x-input-error field="topic_id" />
            </div>
        </div>
        <div>
            <label for="description" class="label">Descripción</label>
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $deck->description) }}</textarea>
        </div>
        <div>
            <label for="sort_order" class="label">Orden</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $deck->sort_order) }}" class="input w-28">
        </div>
        <div class="flex gap-3 border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Guardar</button>
            <a href="{{ $deck->exists ? route('admin.decks.show', $deck) : route('admin.decks.index') }}" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</x-layouts.admin>
