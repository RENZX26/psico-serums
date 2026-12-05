<x-layouts.admin :title="$source->exists ? 'Editar fuente' : 'Nueva fuente'" :heading="$source->exists ? 'Editar fuente' : 'Nueva fuente'">
    <form method="POST" action="{{ $source->exists ? route('admin.sources.update', $source) : route('admin.sources.store') }}" class="card max-w-2xl space-y-5 p-6">
        @csrf
        @if ($source->exists) @method('PUT') @endif

        <div>
            <label for="title" class="label">Título</label>
            <input id="title" name="title" value="{{ old('title', $source->title) }}" required class="input" placeholder="Ej.: Ley N.° 30947, Ley de Salud Mental">
            <x-input-error field="title" />
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="type" class="label">Tipo</label>
                <select id="type" name="type" class="input">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $source->type?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error field="type" />
            </div>
            <div>
                <label for="year" class="label">Año</label>
                <input id="year" name="year" type="number" value="{{ old('year', $source->year) }}" class="input">
                <x-input-error field="year" />
            </div>
        </div>
        <div>
            <label for="author" class="label">Autor o institución</label>
            <input id="author" name="author" value="{{ old('author', $source->author) }}" class="input">
        </div>
        <div>
            <label for="reference" class="label">Referencia bibliográfica</label>
            <textarea id="reference" name="reference" rows="2" class="input" placeholder="Formato APA u otro">{{ old('reference', $source->reference) }}</textarea>
        </div>
        <div>
            <label for="url" class="label">Enlace</label>
            <input id="url" name="url" type="url" value="{{ old('url', $source->url) }}" class="input" placeholder="https://">
            <x-input-error field="url" />
        </div>
        <div>
            <label for="usage_rights" class="label">Condiciones o permiso de uso</label>
            <textarea id="usage_rights" name="usage_rights" rows="2" class="input" placeholder="Ej.: documento público; uso autorizado por el autor el 05/12/2026…">{{ old('usage_rights', $source->usage_rights) }}</textarea>
            <p class="help">Usa material de terceros solo con permiso o cuando su licencia lo permita.</p>
        </div>

        <div class="flex gap-3 border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.sources.index') }}" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</x-layouts.admin>
