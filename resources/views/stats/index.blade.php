<x-layouts.app title="Mi progreso">
    @php
        $c = $kpis['current'];
        $p = $kpis['previous'];
        $delta = function ($key, $suffix = '', $invert = false) use ($c, $p) {
            if (! $p || $c[$key] === null || $p[$key] === null) return null;
            $d = $c[$key] - $p[$key];
            if ($d === 0) return ['text' => 'igual que el período anterior', 'class' => 'text-slate-400'];
            $good = $invert ? $d < 0 : $d > 0;
            return ['text' => ($d > 0 ? '▲ +' : '▼ ').$d.$suffix.' vs. período anterior', 'class' => $good ? 'text-emerald-600' : 'text-rose-600'];
        };
        $tiles = [
            ['Preguntas respondidas', number_format($c['answered']), $c['new'].' nuevas · '.$c['repeated'].' repasos', $delta('answered')],
            ['Aciertos', $c['accuracy'] !== null ? $c['accuracy'].' %' : '—', $c['new_accuracy'] !== null ? $c['new_accuracy'].' % al primer intento' : 'Sin respuestas', $delta('accuracy', ' pts')],
            ['Errores', $c['error_rate'] !== null ? $c['error_rate'].' %' : '—', $c['incorrect'].' respuestas incorrectas', $delta('error_rate', ' pts', true)],
            ['Tiempo de práctica', $c['minutes'] >= 60 ? intdiv($c['minutes'], 60).' h '.($c['minutes'] % 60).' min' : $c['minutes'].' min', 'en preguntas y simulacros', $delta('minutes', ' min')],
            ['Simulacros', $c['simulations'], 'terminados', $delta('simulations')],
            ['Flashcards', $c['flashcards'], 'repasos', $delta('flashcards')],
        ];
        $accuracyPoints = $timeline->map(fn ($b) => (object) ['label' => $b->label, 'tip' => $b->tip, 'value' => $b->accuracy]);
        $simPoints = $simulations->map(fn ($s) => (object) ['label' => $s->submitted_at->translatedFormat('j M'), 'tip' => $s->title.' · '.$s->submitted_at->translatedFormat('j \d\e F'), 'value' => $s->percent()]);
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Mi progreso</h1>
            <p class="mt-1 text-slate-500">Tus estadísticas a partir de tus respuestas, simulacros y repasos reales.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('history') }}" class="btn btn-secondary">Historial de respuestas</a>
            <a href="{{ route('plan.index') }}" class="btn btn-accent">Ver mi plan de estudio →</a>
        </div>
    </div>

    {{-- Período --}}
    <nav class="mt-6 inline-flex flex-wrap gap-1 rounded-xl bg-white p-1 text-sm shadow-sm ring-1 ring-slate-200" aria-label="Período">
        @foreach ($periods as $key => $label)
            <a href="{{ route('stats', ['periodo' => $key]) }}" @class(['rounded-lg px-3 py-1.5 font-medium', 'bg-navy-900 text-white' => $period === (string) $key, 'text-slate-600 hover:bg-slate-100' => $period !== (string) $key])>{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Indicadores --}}
    <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($tiles as [$label, $value, $sub, $d])
            <div class="card p-4">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $label }}</p>
                <p class="mt-1.5 num text-2xl font-medium text-navy-900">{{ $value }}</p>
                <p class="text-xs text-slate-500">{{ $sub }}</p>
                @if ($d)<p class="mt-1 text-xs {{ $d['class'] }}">{{ $d['text'] }}</p>@endif
            </div>
        @endforeach
    </div>

    @if ($c['answered'] === 0 && $period !== 'todo')
        <div class="mt-6 rounded-xl bg-navy-50 px-4 py-3 text-sm text-navy-800">No registraste respuestas en este período. <a href="{{ route('stats', ['periodo' => 'todo']) }}" class="font-semibold underline">Ver desde el inicio</a>.</div>
    @endif

    {{-- Evolución --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <h2 class="font-bold text-navy-900">Preguntas respondidas</h2>
            <p class="text-xs text-slate-500">{{ in_array($period, ['90', 'todo']) ? 'Por semana' : 'Por día' }}</p>
            <x-chart.stacked-columns :items="$timeline" class="mt-4" />
        </section>
        <section class="card p-6">
            <h2 class="font-bold text-navy-900">Porcentaje de aciertos</h2>
            <p class="text-xs text-slate-500">{{ in_array($period, ['90', 'todo']) ? 'Por semana' : 'Por día' }}; los períodos sin respuestas no tienen punto</p>
            <x-chart.percent-line :points="$accuracyPoints" class="mt-8" label="Porcentaje de aciertos por período" />
        </section>
    </div>
    <details class="mt-3 text-sm">
        <summary class="cursor-pointer text-turq-700">Ver la evolución como tabla</summary>
        <div class="table-wrap mt-3 max-h-80 overflow-y-auto">
            <table class="table">
                <thead><tr><th>Período</th><th class="text-right">Respuestas</th><th class="text-right">Correctas</th><th class="text-right">Incorrectas</th><th class="text-right">Aciertos</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($timeline as $b)
                        <tr><td>{{ $b->tip }}</td><td class="text-right">{{ $b->answered }}</td><td class="text-right">{{ $b->correct }}</td><td class="text-right">{{ $b->incorrect }}</td><td class="text-right">{{ $b->accuracy !== null ? $b->accuracy.' %' : '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    {{-- Rendimiento por área --}}
    <section class="mt-8">
        <h2 class="text-lg font-bold text-navy-900">Rendimiento por área</h2>
        <p class="text-xs text-slate-500">Un área se marca como débil con al menos {{ $minAreaAnswers }} respuestas y menos del {{ $weakThreshold }} % de aciertos. La cobertura cuenta las preguntas distintas que ya resolviste del banco publicado.</p>
        <div class="table-wrap mt-3">
            <table class="table">
                <thead>
                    <tr>
                        <th>Área</th>
                        <th class="text-right">Respuestas</th>
                        <th class="w-48">Aciertos</th>
                        <th class="hidden text-right md:table-cell">1.er intento</th>
                        <th class="hidden text-right md:table-cell">Tendencia</th>
                        <th class="hidden text-right sm:table-cell">Cobertura</th>
                        <th><span class="sr-only">Acción</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($byArea as $row)
                        <tr>
                            <td>
                                <span class="font-medium text-navy-900">{{ $row->area->name }}</span>
                                @if ($row->weak)<span class="ml-1 inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-rose-200">⚠ Débil</span>@endif
                            </td>
                            <td class="text-right">{{ $row->answered }}</td>
                            <td>
                                @if ($row->accuracy !== null)
                                    <div class="flex items-center gap-2">
                                        <x-progress :value="$row->accuracy" class="min-w-20 flex-1" />
                                        <span class="w-10 text-right text-xs font-semibold text-slate-700">{{ $row->accuracy }} %</span>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Sin práctica</span>
                                @endif
                            </td>
                            <td class="hidden text-right text-xs md:table-cell">{{ $row->new_accuracy !== null ? $row->new_accuracy.' %' : '—' }}</td>
                            <td class="hidden text-right text-xs md:table-cell">
                                @if ($row->trend === null) <span class="text-slate-400">—</span>
                                @elseif ($row->trend > 0) <span class="text-emerald-600">▲ +{{ $row->trend }} pts</span>
                                @elseif ($row->trend < 0) <span class="text-rose-600">▼ {{ $row->trend }} pts</span>
                                @else <span class="text-slate-500">=</span>
                                @endif
                            </td>
                            <td class="hidden text-right text-xs sm:table-cell">{{ $row->seen }}/{{ $row->published }}{{ $row->coverage !== null ? ' ('.$row->coverage.' %)' : '' }}</td>
                            <td class="text-right">
                                @if ($row->published)
                                    <a href="{{ route('practice.start', ['area' => $row->area->id]) }}" class="btn btn-ghost btn-sm">Practicar</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        {{-- Temas débiles --}}
        <section class="card p-6">
            <h2 class="font-bold text-navy-900">Temas con más dificultad</h2>
            <p class="text-xs text-slate-500">Temas con al menos {{ \App\Support\ProgressAnalytics::MIN_TOPIC_ANSWERS }} respuestas en el período, del menor al mayor porcentaje de aciertos.</p>
            @forelse ($weakTopics as $t)
                <div class="mt-4">
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span><span class="font-medium text-navy-900">{{ $t->topic->name }}</span> <span class="text-xs text-slate-400">· {{ $t->topic->area->name }}</span></span>
                        <a href="{{ route('practice.start', ['area' => $t->topic->area_id, 'topic' => $t->topic->id]) }}" class="shrink-0 text-xs font-medium text-turq-700 hover:underline">Practicar</a>
                    </div>
                    <div class="mt-1.5 flex items-center gap-2">
                        <x-progress :value="$t->accuracy" class="flex-1" />
                        <span class="w-32 text-right text-xs text-slate-600">{{ $t->accuracy }} % · {{ $t->errors }} {{ $t->errors === 1 ? 'error' : 'errores' }}</span>
                    </div>
                </div>
            @empty
                <p class="mt-4 text-sm text-slate-500">Aún no hay suficientes respuestas por tema para detectar dificultades.</p>
            @endforelse
        </section>

        {{-- Metas semanales --}}
        <section class="card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-navy-900">Metas semanales</h2>
                    <p class="text-xs text-slate-500">
                        Cumpliste la meta {{ $weeks->where('met', true)->count() }} de las últimas {{ $weeks->count() }} semanas
                        @if ($goalStreak > 1) · racha de {{ $goalStreak }} semanas @endif
                    </p>
                </div>
                <a href="{{ route('plan.index') }}" class="text-xs font-medium text-turq-700 hover:underline">Ajustar meta</a>
            </div>
            <x-chart.goal-columns :weeks="$weeks" class="mt-4" />
        </section>

        {{-- Simulacros --}}
        <section class="card p-6">
            <h2 class="font-bold text-navy-900">Evolución en simulacros</h2>
            <p class="text-xs text-slate-500">Puntaje como porcentaje del máximo, {{ $simulations->count() }} {{ $simulations->count() === 1 ? 'simulacro' : 'simulacros' }} del período</p>
            @if ($simulations->count() >= 2)
                <x-chart.percent-line :points="$simPoints" class="mt-4" label="Puntaje de simulacros" />
            @elseif ($simulations->count() === 1)
                <p class="mt-4 num text-3xl font-medium text-navy-900">{{ $simulations->first()->percent() }} %</p>
                <p class="text-sm text-slate-500">en tu único simulacro del período. Con dos o más verás la evolución.</p>
            @else
                <p class="mt-4 text-sm text-slate-500">No hiciste simulacros en este período.</p>
                <a href="{{ route('simulations.create') }}" class="btn btn-secondary btn-sm mt-3">Crear simulacro</a>
            @endif
        </section>

        {{-- Flashcards --}}
        <section class="card p-6">
            <h2 class="font-bold text-navy-900">Flashcards</h2>
            <p class="text-xs text-slate-500">Repasos del período y qué tan bien recordaste las tarjetas</p>
            @if ($flashcards['total'])
                <div class="mt-4 flex items-end gap-6">
                    <div><p class="num text-3xl font-medium text-navy-900">{{ $flashcards['total'] }}</p><p class="text-xs text-slate-500">repasos</p></div>
                    <div><p class="num text-3xl font-medium text-navy-900">{{ $flashcards['retention'] }} %</p><p class="text-xs text-slate-500">retención (recordadas)</p></div>
                </div>
                @php $ft = $flashcards['total']; @endphp
                <div class="mt-5 flex h-3 w-full gap-0.5 overflow-hidden rounded-full" role="img" aria-label="Lo sé {{ $flashcards['good'] }}, me costó {{ $flashcards['hard'] }}, no lo sé {{ $flashcards['again'] }}">
                    @if ($flashcards['good'])<div class="bg-[#14ad9f]" style="width: {{ $flashcards['good'] * 100 / $ft }}%" data-tip="Lo sé: {{ $flashcards['good'] }}"></div>@endif
                    @if ($flashcards['hard'])<div class="bg-[#d97706]" style="width: {{ $flashcards['hard'] * 100 / $ft }}%" data-tip="Me costó: {{ $flashcards['hard'] }}"></div>@endif
                    @if ($flashcards['again'])<div class="bg-[#e11d48]" style="width: {{ $flashcards['again'] * 100 / $ft }}%" data-tip="No lo sé: {{ $flashcards['again'] }}"></div>@endif
                </div>
                <div class="mt-2 flex flex-wrap gap-4 text-xs text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#14ad9f]"></span> Lo sé ({{ $flashcards['good'] }})</span>
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#d97706]"></span> Me costó ({{ $flashcards['hard'] }})</span>
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#e11d48]"></span> No lo sé ({{ $flashcards['again'] }})</span>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500">No repasaste flashcards en este período.</p>
                <a href="{{ route('flashcards.index') }}" class="btn btn-secondary btn-sm mt-3">Ir a flashcards</a>
            @endif
        </section>
    </div>
</x-layouts.app>
