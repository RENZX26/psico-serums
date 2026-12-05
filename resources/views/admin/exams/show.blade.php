<x-layouts.admin :title="$exam->title" :heading="$exam->title">
    <x-slot:actions>
        <a href="{{ route('exams.show', $exam) }}" target="_blank" class="btn btn-ghost">Vista del estudiante ↗</a>
        <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-secondary">Editar</a>
        @if ($exam->is_published)
            <form method="POST" action="{{ route('admin.exams.unpublish', $exam) }}">@csrf<button class="btn btn-secondary">Despublicar</button></form>
        @else
            <form method="POST" action="{{ route('admin.exams.publish', $exam) }}">@csrf<button class="btn btn-accent" @disabled($blockers)>Publicar</button></form>
        @endif
    </x-slot:actions>

    <div class="-mt-4 mb-6 flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <x-badge :color="$exam->verification_status->badge()">{{ $exam->verification_status->label() }}</x-badge>
        <span>{{ collect([$exam->document_type->label(), $exam->year, $exam->call, $exam->career])->filter()->implode(' · ') }}</span>
        <span>· Fuente: {{ $exam->source?->citation() ?? 'sin fuente' }}</span>
        @if ($exam->document_path)<span>· Documento: <a href="{{ route('exams.document', $exam) }}" class="text-turq-700 underline">{{ $exam->document_name }}</a></span>@endif
    </div>

    @if ($blockers && ! $exam->is_published)
        <div class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <p class="font-semibold">Para publicarla falta:</p>
            <ul class="mt-1 list-disc pl-5">@foreach ($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Preguntas asociadas --}}
        <section class="xl:col-span-3">
            <h2 class="mb-3 font-bold text-navy-900">Preguntas de la evaluación ({{ $exam->questions->count() }})</h2>
            <div class="table-wrap">
                <table class="table">
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($exam->questions as $q)
                            <tr>
                                <td class="w-10 font-mono text-xs text-slate-400">{{ $q->pivot->position }}</td>
                                <td>
                                    <a href="{{ route('admin.questions.show', $q) }}" class="text-sm font-medium text-navy-900 hover:text-turq-700">{{ $q->shortStatement(110) }}</a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $q->area->name }} · Clave {{ $q->correctAlternative?->label ?? '—' }}
                                        @unless ($q->isPublished())<span class="text-amber-600">· {{ $q->publication_status->label() }} (los estudiantes no la verán)</span>@endunless
                                    </p>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.exams.move', [$exam, $q]) }}" class="inline">@csrf<input type="hidden" name="direction" value="up"><button class="btn btn-ghost btn-sm" @disabled($loop->first) aria-label="Subir">↑</button></form>
                                    <form method="POST" action="{{ route('admin.exams.move', [$exam, $q]) }}" class="inline">@csrf<input type="hidden" name="direction" value="down"><button class="btn btn-ghost btn-sm" @disabled($loop->last) aria-label="Bajar">↓</button></form>
                                    <form method="POST" action="{{ route('admin.exams.detach', [$exam, $q]) }}" class="inline">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-rose-600" aria-label="Quitar">✕</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="py-8 text-center text-slate-500">Aún no tiene preguntas. Búscalas a la derecha y agrégalas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Agregar preguntas --}}
        <section class="xl:col-span-2">
            <h2 class="mb-3 font-bold text-navy-900">Agregar preguntas</h2>
            <form method="GET" class="card grid gap-3 p-4">
                <input type="search" name="q" value="{{ $search['q'] ?? '' }}" placeholder="Buscar en el enunciado o UUID" class="input">
                <div class="flex gap-2">
                    <select name="area" class="input">
                        <option value="">Todas las áreas</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected(($search['area'] ?? null) == $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-secondary">Buscar</button>
                </div>
                <p class="text-xs text-slate-500">¿No existe aún? <a href="{{ route('admin.questions.create') }}" class="text-turq-700 underline">Crea la pregunta</a> o <a href="{{ route('admin.import.index') }}" class="text-turq-700 underline">impórtalas</a> y vuelve.</p>
            </form>

            @if ($candidates->isNotEmpty())
                <form method="POST" action="{{ route('admin.exams.attach', $exam) }}" class="card mt-3 p-4">
                    @csrf
                    <ul class="max-h-[28rem] space-y-2 overflow-y-auto">
                        @foreach ($candidates as $c)
                            <li>
                                <label class="flex cursor-pointer items-start gap-2 rounded-lg p-2 text-sm hover:bg-slate-50">
                                    <input type="checkbox" name="question_ids[]" value="{{ $c->id }}" class="mt-0.5 size-4 rounded border-slate-300 text-turq-600">
                                    <span>
                                        <span class="text-slate-800">{{ $c->shortStatement(100) }}</span>
                                        <span class="block text-xs text-slate-500">{{ $c->area->name }} · {{ $c->publication_status->label() }}</span>
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <x-input-error field="question_ids" />
                    <button class="btn btn-primary mt-3 w-full">Agregar seleccionadas</button>
                </form>
            @elseif (! empty($search['q']) || ! empty($search['area']))
                <p class="mt-3 text-sm text-slate-500">No se encontraron preguntas nuevas con esa búsqueda.</p>
            @endif

            <div class="mt-6">
                <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}" data-confirm="¿Eliminar esta evaluación? Si ya tiene intentos de estudiantes, solo se despublicará.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger w-full">Eliminar evaluación</button>
                </form>
            </div>
        </section>
    </div>
</x-layouts.admin>
