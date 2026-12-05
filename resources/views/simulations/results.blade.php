<x-layouts.app title="Resultados del simulacro">
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
        $pct = $attempt->percent() ?? 0;
        $items = $attempt->items;
        $shown = match ($filter) {
            'incorrectas' => $items->where('is_correct', false),
            'sin-responder' => $items->filter(fn ($i) => ! $i->isAnswered()),
            'marcadas' => $items->where('flagged', true),
            default => $items,
        };
    @endphp

    <div class="mx-auto max-w-5xl">
        <a href="{{ route('simulations.index') }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Simulacros</a>

        {{-- Resumen --}}
        <section class="card mt-3 overflow-hidden">
            <div class="grid gap-6 bg-navy-900 p-6 text-white sm:grid-cols-[auto_1fr] sm:items-center sm:p-8">
                <div class="relative mx-auto size-32">
                    <svg viewBox="0 0 36 36" class="size-32 -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="rgba(255,255,255,.12)" stroke-width="3.2"/>
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#c86d51" stroke-width="3.2" stroke-linecap="round"
                                stroke-dasharray="{{ $pct }} 100" pathLength="100"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="num text-3xl font-medium">{{ $pct }}%</span>
                        <span class="text-xs text-navy-200">del máximo</span>
                    </div>
                </div>
                <div>
                    <p class="text-sm text-turq-300">{{ $attempt->exam ? 'Examen' : 'Simulacro' }} · {{ $attempt->submitted_at->translatedFormat('j \d\e F Y, H:i') }}</p>
                    <h1 class="mt-1 text-2xl font-bold">{{ $attempt->title }}</h1>
                    <p class="mt-2 text-navy-100">
                        Puntaje: <strong class="text-white">{{ $fmt($attempt->score) }} de {{ $fmt($attempt->max_score) }}</strong>
                        · Tiempo usado: <strong class="text-white">{{ \App\Models\SimulationAttempt::formatDuration($attempt->time_used_seconds) }}</strong>
                        de {{ intdiv($attempt->duration_seconds, 60) }} min
                    </p>
                    @if ($attempt->auto_submitted)
                        <p class="mt-2 text-sm text-amber-300">Se entregó automáticamente al terminar el tiempo.</p>
                    @endif
                </div>
            </div>
            <dl class="grid grid-cols-3 divide-x divide-slate-100 text-center">
                <div class="p-4"><dt class="text-xs text-slate-500">Correctas</dt><dd class="text-2xl font-extrabold text-emerald-600">{{ $attempt->correct_count }}</dd></div>
                <div class="p-4"><dt class="text-xs text-slate-500">Incorrectas</dt><dd class="text-2xl font-extrabold text-rose-600">{{ $attempt->incorrect_count }}</dd></div>
                <div class="p-4"><dt class="text-xs text-slate-500">Sin responder</dt><dd class="text-2xl font-extrabold text-slate-500">{{ $attempt->unanswered_count }}</dd></div>
            </dl>
            <p class="border-t border-slate-100 px-6 py-3 text-xs text-slate-500">
                Reglas usadas: {{ $fmt($attempt->points_correct) }} por correcta, {{ $fmt($attempt->points_incorrect) }} por incorrecta, 0 sin responder.
                Configurables; no reproducen necesariamente las del examen oficial.
            </p>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            {{-- Resultado por área --}}
            <section class="card p-6 lg:col-span-2">
                <h2 class="text-lg font-bold text-navy-900">Resultado por área</h2>
                <ul class="mt-5 space-y-4">
                    @foreach ($byArea as $row)
                        <li>
                            <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-medium text-slate-700">{{ $row->area }}</span>
                                <span class="shrink-0 text-xs text-slate-500"><strong class="text-slate-800">{{ $row->percent }} %</strong> · {{ $row->correct }}/{{ $row->total }}</span>
                            </div>
                            <x-progress :value="$row->percent" />
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Recomendaciones --}}
            <section class="card p-6">
                <h2 class="text-lg font-bold text-navy-900">Qué repasar</h2>
                @if ($toReview->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">Superaste el {{ $threshold }} % en todas las áreas. Prueba un simulacro más largo o de mayor dificultad.</p>
                @else
                    <p class="mt-1 text-xs text-slate-500">Áreas por debajo del {{ $threshold }} % de aciertos en este simulacro:</p>
                    <ul class="mt-4 space-y-3">
                        @foreach ($toReview as $row)
                            <li class="text-sm">
                                <p class="font-medium text-navy-900">{{ $row->area }} <span class="text-rose-600">({{ $row->percent }} %)</span></p>
                                @if ($areaIds->has($row->area))
                                    <a href="{{ route('practice.start', ['area' => $areaIds[$row->area]]) }}" class="text-xs font-medium text-turq-700 hover:underline">Practicar esta área →</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($attempt->incorrect_count)
                    <a href="{{ route('practice.index', ['status' => 'incorrecta']) }}" class="btn btn-secondary btn-sm mt-5 w-full">Repasar mis incorrectas</a>
                @endif
            </section>
        </div>

        {{-- Revisión pregunta por pregunta --}}
        <section class="mt-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-navy-900">Revisión</h2>
                <nav class="flex flex-wrap gap-1 text-sm" aria-label="Filtrar revisión">
                    @foreach (['' => 'Todas', 'incorrectas' => 'Incorrectas', 'sin-responder' => 'Sin responder', 'marcadas' => 'Marcadas'] as $key => $label)
                        <a href="{{ route('simulations.results', ['attempt' => $attempt] + ($key ? ['ver' => $key] : [])) }}"
                           @class(['rounded-lg px-3 py-1.5', 'bg-navy-900 text-white' => ($filter ?? '') === $key, 'text-slate-600 hover:bg-slate-100' => ($filter ?? '') !== $key])>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="space-y-4">
                @forelse ($shown as $item)
                    @php $alts = $item->orderedAlternatives(); @endphp
                    <article class="card p-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-semibold text-navy-900">Pregunta {{ $item->position }}</span>
                            @if (! $item->isAnswered())
                                <x-badge>Sin responder</x-badge>
                            @elseif ($item->is_correct)
                                <x-badge color="bg-emerald-50 text-emerald-700 ring-emerald-200">Correcta</x-badge>
                            @else
                                <x-badge color="bg-rose-50 text-rose-700 ring-rose-200">Incorrecta</x-badge>
                            @endif
                            @if ($item->flagged)<x-badge color="bg-amber-50 text-amber-700 ring-amber-200">Marcada</x-badge>@endif
                            <span class="text-slate-500">{{ $item->question_snapshot['area'] ?? '' }} · {{ $item->question_snapshot['topic'] ?? '' }}</span>
                        </div>
                        <p class="mt-3 leading-relaxed font-semibold whitespace-pre-line text-navy-900">{{ $item->question_snapshot['statement'] }}</p>
                        <ul class="mt-4 space-y-2">
                            @foreach ($alts as $alt)
                                @php $sel = $item->selected_alternative_id === $alt['id']; @endphp
                                <li @class([
                                    'flex items-start gap-3 rounded-lg border p-3 text-sm',
                                    'border-emerald-300 bg-emerald-50' => $alt['is_correct'],
                                    'border-rose-300 bg-rose-50' => $sel && ! $alt['is_correct'],
                                    'border-slate-200' => ! $sel && ! $alt['is_correct'],
                                ])>
                                    <span class="font-bold text-navy-800">{{ $alt['shown_label'] }}.</span>
                                    <div class="flex-1">
                                        <p>{{ $alt['text'] }}
                                            @if ($alt['is_correct'])<strong class="text-emerald-700"> · Correcta</strong>@endif
                                            @if ($sel)<strong class="{{ $alt['is_correct'] ? 'text-emerald-700' : 'text-rose-700' }}"> · Tu respuesta</strong>@endif
                                        </p>
                                        @if (! $alt['is_correct'] && ! empty($alt['justification']))
                                            <p class="mt-1 text-xs text-slate-500">Por qué no: {{ $alt['justification'] }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if (! empty($item->question_snapshot['explanation']))
                            <div class="mt-4 rounded-lg bg-navy-50 p-4 text-sm whitespace-pre-line text-slate-700"><strong class="text-navy-800">Explicación:</strong> {{ $item->question_snapshot['explanation'] }}</div>
                        @endif
                        @if (! empty($item->question_snapshot['source']))
                            <p class="mt-2 text-xs text-slate-500">Fuente: {{ $item->question_snapshot['source'] }}</p>
                        @endif
                    </article>
                @empty
                    <div class="card p-8 text-center text-sm text-slate-500">No hay preguntas en este filtro.</div>
                @endforelse
            </div>
        </section>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if ($attempt->exam)
                <a href="{{ route('exams.show', $attempt->exam) }}" class="btn btn-secondary">Volver al examen</a>
            @endif
            <a href="{{ route('simulations.create') }}" class="btn btn-primary">Nuevo simulacro</a>
        </div>
    </div>
</x-layouts.app>
