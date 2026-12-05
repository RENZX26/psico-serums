<x-layouts.app title="Exámenes anteriores">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Exámenes anteriores</h1>
            <p class="mt-1 max-w-2xl text-slate-500">
                Cada evaluación indica su procedencia. Solo se presentan como <strong>oficiales</strong> las que tienen una fuente que lo comprueba;
                las demás son reconstruidas o recopiladas.
            </p>
        </div>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-3" data-autosubmit>
        <select name="year" class="input w-auto" aria-label="Año">
            <option value="">Todos los años</option>
            @foreach ($years as $year)
                <option value="{{ $year }}" @selected(($filters['year'] ?? null) == $year)>{{ $year }}</option>
            @endforeach
        </select>
        <select name="type" class="input w-auto" aria-label="Tipo">
            <option value="">Todos los tipos</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(($filters['type'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="verification" class="input w-auto" aria-label="Verificación">
            <option value="">Cualquier verificación</option>
            @foreach ($verifications as $value => $label)
                <option value="{{ $value }}" @selected(($filters['verification'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-secondary">Filtrar</button></noscript>
    </form>

    @if ($exams->isEmpty())
        <div class="card mt-6 p-10 text-center">
            <p class="font-medium text-navy-900">Todavía no hay evaluaciones publicadas{{ $filters ? ' con esos filtros' : '' }}.</p>
            <p class="mt-1 text-sm text-slate-500">Mientras tanto, puedes crear un <a href="{{ route('simulations.create') }}" class="text-turq-700 underline">simulacro personalizado</a>.</p>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($exams as $exam)
                <a href="{{ route('exams.show', $exam) }}" class="card flex flex-col p-5 transition hover:ring-turq-300">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :color="$exam->verification_status->badge()">{{ $exam->verification_status->label() }}</x-badge>
                        <span class="text-xs text-slate-500">{{ $exam->document_type->label() }}</span>
                    </div>
                    <h2 class="mt-3 font-bold text-navy-900">{{ $exam->title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ collect([$exam->year, $exam->call, $exam->career])->filter()->implode(' · ') }}</p>
                    <div class="mt-auto flex items-center justify-between pt-4 text-xs text-slate-500">
                        <span>{{ $exam->published_questions_count }} preguntas</span>
                        <span class="font-medium text-turq-700">Ver →</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $exams->links() }}</div>
    @endif
</x-layouts.app>
