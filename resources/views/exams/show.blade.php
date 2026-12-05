<x-layouts.app :title="$exam->title">
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('exams.index') }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Exámenes anteriores</a>

        @unless ($exam->is_published)
            <div class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">Vista previa de administrador: esta evaluación no está publicada.</div>
        @endunless

        <section class="card mt-3 p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge :color="$exam->verification_status->badge()">{{ $exam->verification_status->label() }}</x-badge>
                <span class="text-sm text-slate-500">{{ $exam->document_type->label() }}</span>
            </div>
            <h1 class="mt-3 text-2xl font-bold text-navy-900 sm:text-3xl">{{ $exam->title }}</h1>
            <p class="mt-1 text-slate-500">{{ collect([$exam->year, $exam->call ? 'Convocatoria '.$exam->call : null, $exam->career])->filter()->implode(' · ') }}</p>

            @if ($exam->description)
                <p class="mt-4 whitespace-pre-line text-slate-700">{{ $exam->description }}</p>
            @endif

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs text-slate-500">Preguntas disponibles</dt><dd class="text-xl font-bold text-navy-900">{{ $questions->count() }}</dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs text-slate-500">Duración sugerida</dt><dd class="text-xl font-bold text-navy-900">{{ $minutes }} min</dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="text-xs text-slate-500">Fuente</dt><dd class="font-medium text-navy-900">{{ $exam->source?->citation() ?? 'Sin fuente registrada' }}</dd></div>
            </dl>

            @unless ($exam->isOfficial())
                <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    @if ($exam->document_type === \App\Enums\ExamDocumentType::Official)
                        Los enunciados son los del examen oficial, pero las respuestas correctas aún no se han contrastado con la clave oficial del MINSA: pueden tener errores.
                    @else
                        Esta evaluación no está verificada como oficial: sus preguntas fueron {{ $exam->document_type === \App\Enums\ExamDocumentType::Reconstructed ? 'reconstruidas' : 'recopiladas o elaboradas' }} y pueden diferir del examen original.
                    @endif
                </p>
            @endunless

            @if ($questions->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('simulations.store') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="hidden" name="kind" value="examen">
                        <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                        <button class="btn btn-accent px-5 py-3">Resolver completo ({{ $minutes }} min)</button>
                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="shuffle_alternatives" value="1" class="size-4 rounded border-slate-300 text-turq-600"> Cambiar orden de alternativas
                        </label>
                    </form>
                    <a href="{{ route('practice.index', ['exam' => $exam->id]) }}" class="btn btn-secondary py-3">Practicar pregunta por pregunta</a>
                    @if ($exam->document_path)
                        <a href="{{ route('exams.document', $exam) }}" class="btn btn-ghost py-3">Descargar documento (PDF)</a>
                    @endif
                </div>
            @endif
        </section>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @if ($byArea->isNotEmpty())
                <section class="card p-6">
                    <h2 class="font-bold text-navy-900">Preguntas por área</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($byArea as $area => $count)
                            <li class="flex justify-between gap-3"><span class="text-slate-700">{{ $area }}</span><span class="font-semibold text-navy-900">{{ $count }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="card p-6">
                <h2 class="font-bold text-navy-900">Tus intentos</h2>
                @forelse ($attempts as $a)
                    <a href="{{ $a->isFinished() ? route('simulations.results', $a) : route('simulations.show', $a) }}" class="mt-3 flex justify-between gap-3 text-sm hover:text-turq-700">
                        <span class="text-slate-600">{{ $a->started_at->translatedFormat('j M Y, H:i') }}</span>
                        <span class="font-semibold">{{ $a->isFinished() ? $a->percent().' %' : 'En curso' }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Aún no lo has resuelto.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
