<x-layouts.admin title="Pregunta" heading="Detalle de la pregunta">
    <x-slot:actions>
        <a href="{{ route('practice.show', $question->uuid) }}" class="btn btn-ghost" target="_blank">Vista del estudiante ↗</a>
        <a href="{{ route('admin.questions.edit', $question) }}" class="btn btn-secondary">Editar</a>
        @if ($question->isPublished())
            <form method="POST" action="{{ route('admin.questions.unpublish', $question) }}">
                @csrf
                <button class="btn btn-secondary">Despublicar</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.questions.publish', $question) }}">
                @csrf
                <button class="btn btn-accent" @disabled($blockers)>Publicar</button>
            </form>
        @endif
    </x-slot:actions>

    @if ($blockers && ! $question->isPublished())
        <div class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
            <p class="font-semibold">Para publicarla falta:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($blockers as $b)
                    <li>{{ $b }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($duplicates->isNotEmpty())
        <div class="mb-6 rounded-xl bg-sky-50 p-4 text-sm text-sky-900 ring-1 ring-sky-200">
            <p class="font-semibold">Posible duplicado: hay {{ $duplicates->count() }} {{ $duplicates->count() === 1 ? 'pregunta' : 'preguntas' }} con el mismo enunciado.</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($duplicates as $d)
                    <li><a href="{{ route('admin.questions.show', $d) }}" class="underline">#{{ $d->id }}</a> — {{ $d->publication_status->label() }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="card p-6 lg:col-span-2">
            <p class="text-lg leading-relaxed font-semibold whitespace-pre-line text-navy-900">{{ $question->statement }}</p>

            <ul class="mt-6 space-y-2">
                @foreach ($question->alternatives as $alt)
                    <li @class(['rounded-xl border-2 p-3 text-sm', 'border-emerald-400 bg-emerald-50' => $alt->is_correct, 'border-slate-200' => ! $alt->is_correct])>
                        <div class="flex gap-3">
                            <span class="font-bold text-navy-800">{{ $alt->label }}.</span>
                            <div>
                                <p>{{ $alt->text }} @if ($alt->is_correct)<strong class="text-emerald-700">· Correcta</strong>@endif</p>
                                @if ($alt->justification)
                                    <p class="mt-1 text-xs text-slate-500">{{ $alt->justification }}</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6 rounded-xl bg-navy-50 p-4">
                <h2 class="text-xs font-bold tracking-wide text-navy-800 uppercase">Explicación</h2>
                <p class="mt-2 text-sm whitespace-pre-line text-slate-700">{{ $question->explanation ?: 'Sin explicación.' }}</p>
            </div>
        </article>

        <aside class="space-y-6">
            <section class="card p-6 text-sm">
                <dl class="space-y-3">
                    <div><dt class="text-xs text-slate-500">Estado</dt>
                        <dd class="mt-1 flex flex-wrap gap-1">
                            <x-badge :color="$question->editorial_status->badge()">{{ $question->editorial_status->label() }}</x-badge>
                            <x-badge :color="$question->publication_status->badge()">{{ $question->publication_status->label() }}</x-badge>
                        </dd></div>
                    <div><dt class="text-xs text-slate-500">Área / tema</dt><dd class="font-medium">{{ $question->area->name }} › {{ $question->topic->name }}{{ $question->subtopic ? ' › '.$question->subtopic->name : '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Dificultad</dt><dd>{{ $question->difficulty->label() }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Fuente</dt><dd>{{ $question->source?->citation() ?? 'Sin fuente' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Verificación</dt><dd>{{ $question->verification_status->label() }}</dd></div>
                    @if ($question->provenance)
                        <div><dt class="text-xs text-slate-500">Procedencia</dt><dd>{{ $question->provenance }}</dd></div>
                    @endif
                    <div><dt class="text-xs text-slate-500">Versión</dt><dd>v{{ $question->version }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Identificador</dt><dd class="font-mono text-xs break-all">{{ $question->uuid }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Creada</dt><dd>{{ $question->created_at->format('d/m/Y H:i') }}{{ $question->creator ? ' por '.$question->creator->name : '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Última edición</dt><dd>{{ $question->updated_at->format('d/m/Y H:i') }}{{ $question->updater ? ' por '.$question->updater->name : '' }}</dd></div>
                </dl>
            </section>

            <section class="card p-6 text-sm">
                <h2 class="font-bold text-navy-900">Respuestas de estudiantes</h2>
                @if ($answerStats && $answerStats->total)
                    <p class="mt-2">{{ $answerStats->total }} respuestas · {{ round($answerStats->correct * 100 / $answerStats->total) }} % de aciertos</p>
                @else
                    <p class="mt-2 text-slate-500">Todavía no tiene respuestas.</p>
                @endif
            </section>

            <section class="card space-y-2 p-6">
                @unless ($question->publication_status === \App\Enums\PublicationStatus::Archived)
                    <form method="POST" action="{{ route('admin.questions.archive', $question) }}" data-confirm="¿Archivar esta pregunta? Dejará de mostrarse a los estudiantes pero se conservará en su historial.">
                        @csrf
                        <button class="btn btn-secondary w-full">Archivar</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.questions.destroy', $question) }}" data-confirm="¿Eliminar esta pregunta? Si ya tiene respuestas se archivará en su lugar.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger w-full">Eliminar</button>
                </form>
            </section>
        </aside>
    </div>
</x-layouts.admin>
