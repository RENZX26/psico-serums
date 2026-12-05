@php $editing = $exam->exists; @endphp

<x-layouts.admin :title="$editing ? 'Editar evaluación' : 'Nueva evaluación'" :heading="$editing ? 'Editar evaluación' : 'Nueva evaluación'">
    <form method="POST" action="{{ $editing ? route('admin.exams.update', $exam) : route('admin.exams.store') }}" enctype="multipart/form-data" class="card max-w-3xl space-y-5 p-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="title" class="label">Título</label>
            <input id="title" name="title" value="{{ old('title', $exam->title) }}" required class="input" placeholder="Ej.: Examen SERUMS Psicología 2024-I (reconstruido)">
            <x-input-error field="title" />
        </div>

        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <label for="year" class="label">Año</label>
                <input id="year" name="year" type="number" value="{{ old('year', $exam->year) }}" class="input">
                <x-input-error field="year" />
            </div>
            <div>
                <label for="call" class="label">Convocatoria</label>
                <input id="call" name="call" value="{{ old('call', $exam->call) }}" class="input" placeholder="2024-I">
            </div>
            <div>
                <label for="career" class="label">Carrera</label>
                <input id="career" name="career" value="{{ old('career', $exam->career) }}" required class="input">
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="document_type" class="label">Tipo de documento</label>
                <select id="document_type" name="document_type" class="input">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('document_type', $exam->document_type?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="verification_status" class="label">Estado de verificación</label>
                <select id="verification_status" name="verification_status" class="input">
                    @foreach ($verifications as $value => $label)
                        <option value="{{ $value }}" @selected(old('verification_status', $exam->verification_status?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="help">«Oficial verificada» exige una fuente.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="source_id" class="label">Fuente</label>
                <select id="source_id" name="source_id" class="input">
                    <option value="">Sin fuente</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source->id }}" @selected(old('source_id', $exam->source_id) == $source->id)>{{ \Illuminate\Support\Str::limit($source->title, 60) }}</option>
                    @endforeach
                </select>
                <x-input-error field="source_id" />
            </div>
            <div>
                <label for="duration_minutes" class="label">Duración (minutos)</label>
                <input id="duration_minutes" name="duration_minutes" type="number" value="{{ old('duration_minutes', $exam->duration_minutes) }}" class="input" placeholder="Automática">
                <p class="help">Vacía: {{ config('serums.simulation.minutes_per_question') }} min por pregunta.</p>
                <x-input-error field="duration_minutes" />
            </div>
        </div>

        <div>
            <label for="description" class="label">Descripción</label>
            <textarea id="description" name="description" rows="3" class="input" placeholder="Procedencia, cómo se reconstruyó, observaciones…">{{ old('description', $exam->description) }}</textarea>
        </div>

        <fieldset class="rounded-xl border border-slate-200 p-4">
            <legend class="px-1 text-sm font-medium text-slate-700">Documento original (opcional)</legend>
            @if ($exam->document_path)
                <p class="text-sm text-slate-600">Actual: <a href="{{ route('exams.document', $exam) }}" class="text-turq-700 underline">{{ $exam->document_name }}</a></p>
                <label class="mt-2 flex items-center gap-2 text-sm text-rose-700">
                    <input type="checkbox" name="remove_document" value="1" class="size-4 rounded border-slate-300"> Eliminar documento
                </label>
            @endif
            <input type="file" name="document" accept="application/pdf"
                   class="mt-3 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-navy-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
            <x-input-error field="document" />
            <label class="mt-3 flex items-start gap-2 text-sm text-slate-600">
                <input type="checkbox" name="document_authorized" value="1" class="mt-0.5 size-4 rounded border-slate-300 text-turq-600">
                Confirmo que tengo autorización o que el documento es de uso público. Se guarda en almacenamiento privado y solo lo descargan usuarios con sesión.
            </label>
            <x-input-error field="document_authorized" />
        </fieldset>

        <div class="flex gap-3 border-t border-slate-100 pt-5">
            <button class="btn btn-primary">Guardar</button>
            <a href="{{ $editing ? route('admin.exams.show', $exam) : route('admin.exams.index') }}" class="btn btn-ghost">Cancelar</a>
        </div>
    </form>
</x-layouts.admin>
