<x-layouts.app title="Inicio">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
    @endphp

    @php
        $loveOn = \App\Support\Love::enabledFor($user);
        $herName = $loveOn ? \App\Support\Love::herName($user) : $user->firstName();
        $promise = $loveOn ? \App\Support\Love::promise() : null;
        $together = $loveOn ? \App\Support\Love::together() : null;
        $examDays = $user->exam_date && $user->exam_date->isFuture() ? (int) now()->startOfDay()->diffInDays($user->exam_date) : null;
    @endphp

    {{-- Saludo --}}
    @if ($loveOn)
        <section class="relative overflow-hidden rounded-3xl bg-slate-100 p-6 ring-1 ring-slate-200/80 transition-colors duration-300 sm:p-9">
            <div class="relative grid items-center gap-7 md:grid-cols-[auto_1fr_auto]">
                @if (\App\Support\Love::hasPhoto())
                    <figure class="keep-light w-28 shrink-0 -rotate-3 rounded-md bg-white p-1.5 pb-5 shadow-lg ring-1 ring-black/5 transition duration-300 hover:rotate-0 sm:w-32">
                        <img src="{{ route('foryou.photo') }}" alt="Nosotros" class="aspect-square w-full rounded-sm object-cover">
                    </figure>
                @else
                    <span class="flex size-20 items-center justify-center rounded-full bg-white text-4xl ring-1 ring-rose-200" aria-hidden="true"><span class="heartbeat">💗</span></span>
                @endif

                <div class="min-w-0">
                    <h1 class="text-[2rem] leading-[1.1] font-semibold text-slate-900 sm:text-[2.6rem]">{{ $greeting }}, {{ $herName }} <span class="heartbeat align-[0.1em] text-[0.7em]">💗</span></h1>
                    <p class="mt-2 max-w-xl text-[1.02rem] leading-relaxed text-slate-600">
                        @if ($totals['answered'] === 0)
                            Hoy empieza tu camino. Aquí voy a estar acompañándote en cada pregunta.
                        @else
                            Llevas <span class="num font-medium text-slate-900">{{ $totals['unique_questions'] }}</span> {{ $totals['unique_questions'] === 1 ? 'pregunta resuelta' : 'preguntas resueltas' }}{{ $streak > 1 ? " y {$streak} días seguidos" : '' }}. Estoy orgulloso de ti.
                        @endif
                    </p>
                    @if ($examDays !== null || $together)
                        <div class="mt-4 flex flex-wrap gap-2 text-sm">
                            @if ($examDays !== null)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">⏳ <span class="num font-medium text-slate-900">{{ $examDays }}</span> {{ $examDays === 1 ? 'día' : 'días' }} para tu examen</span>
                            @endif
                            @if ($together)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-slate-700 ring-1 ring-slate-200">💞 <span class="num font-medium text-slate-900">{{ (int) $together->diffInDays(now()) }}</span> días juntos</span>
                            @endif
                        </div>
                        @if ($examDays !== null && $promise)
                            <p class="mt-3 text-sm text-slate-500">Y después del examen: <span class="text-slate-700">{{ $promise }}</span></p>
                        @endif
                    @endif
                </div>

                <div class="flex flex-wrap gap-2 md:flex-col">
                    <a href="{{ route('practice.start') }}" class="btn btn-accent px-5 py-3">Practicar ahora</a>
                    <button type="button" data-toggle="cheer-form" class="btn bg-white px-5 py-3 text-rose-700 ring-1 ring-rose-200 hover:bg-rose-50">Necesito ánimos 🫶</button>
                </div>
            </div>

            {{-- Nota del día: un papelito sobre el escritorio --}}
            @if ($loveNote)
                <div class="keep-light relative mx-auto mt-8 max-w-3xl rotate-[-0.6deg] rounded-sm bg-[#fffdf7] px-6 pt-7 pb-5 shadow-[0_14px_30px_-16px_rgb(60_45_30/0.35)] ring-1 ring-black/5 sm:px-9">
                    <span class="absolute -top-3 left-1/2 h-6 w-24 -translate-x-1/2 rotate-[-2deg] bg-rose-200/70" aria-hidden="true"></span>
                    <p class="text-sm font-medium text-rose-600">💌 {{ $loveNote->trigger === 'fecha' ? 'Hoy es un día especial' : 'Tu nota de hoy' }}</p>
                    <p class="font-hand mt-1 text-[1.75rem] leading-snug whitespace-pre-line text-slate-800">{{ $loveNote->message }}</p>
                    <p class="font-hand mt-2 text-right text-xl text-rose-600">— {{ \App\Support\Love::signature() }}</p>
                </div>
            @endif

            {{-- Respuestas a «necesito ánimos» --}}
            @foreach ($cheerReplies as $reply)
                <div class="relative mx-auto mt-5 max-w-3xl rounded-2xl bg-white p-5 ring-1 ring-rose-200">
                    <p class="text-sm font-semibold text-rose-700">{{ \App\Support\Love::hisName() }} te respondió</p>
                    @if ($reply->message)<p class="mt-1 text-xs text-slate-500">Tú: «{{ \Illuminate\Support\Str::limit($reply->message, 120) }}»</p>@endif
                    <p class="font-hand mt-2 text-2xl leading-snug whitespace-pre-line text-slate-800">{{ $reply->reply }}</p>
                </div>
            @endforeach
            @if ($cheerReplies->isNotEmpty())
                <form method="POST" action="{{ route('foryou.seen') }}" class="relative mx-auto mt-2 max-w-3xl text-right">
                    @csrf
                    <button class="text-xs text-slate-500 underline underline-offset-2 hover:text-slate-800">Ya lo leí 💗</button>
                </form>
            @endif

            {{-- Formulario «necesito ánimos» --}}
            <form id="cheer-form" method="POST" action="{{ route('foryou.cheer') }}" class="relative mx-auto mt-5 hidden max-w-3xl rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                @csrf
                <label for="cheer-message" class="text-sm font-medium text-slate-800">¿Qué pasa, amor? Cuéntame (opcional)</label>
                <textarea id="cheer-message" name="message" rows="2" maxlength="1000" class="input mt-2" placeholder="Hoy me está costando concentrarme…"></textarea>
                <div class="mt-3 flex justify-end">
                    <button class="btn bg-rose-500 text-white hover:bg-rose-600">Enviar a {{ \App\Support\Love::hisName() }}</button>
                </div>
            </form>
        </section>
    @else
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">{{ $greeting }}, {{ $user->firstName() }}</h1>
                <p class="mt-1 text-slate-500">
                    @if ($totals['answered'] === 0)
                        Empieza con la pregunta del día o elige un área para practicar.
                    @else
                        Llevas {{ $totals['unique_questions'] }} {{ $totals['unique_questions'] === 1 ? 'pregunta distinta resuelta' : 'preguntas distintas resueltas' }}{{ $streak > 1 ? " · racha de {$streak} días" : '' }}.
                    @endif
                </p>
            </div>
            <a href="{{ route('practice.start') }}" class="btn btn-accent px-5 py-3">Practicar ahora</a>
        </div>
    @endif

    {{-- Indicadores --}}
    <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Aciertos</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $totals['accuracy'] !== null ? $totals['accuracy'].' %' : '—' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $totals['correct'] }} de {{ $totals['answered'] }} respuestas</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Al primer intento</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $totals['first_attempt_accuracy'] !== null ? $totals['first_attempt_accuracy'].' %' : '—' }}</p>
            <p class="mt-1 text-xs text-slate-500">Solo preguntas nuevas</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Banco cubierto</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $totals['unique_questions'] }}<span class="text-lg text-slate-400">/{{ $totals['published_total'] }}</span></p>
            <p class="mt-1 text-xs text-slate-500">{{ $totals['repeated'] }} {{ $totals['repeated'] === 1 ? 'repaso' : 'repasos' }} de preguntas ya vistas</p>
        </div>
        <a href="{{ route('notebook.index') }}" class="card group p-5 transition hover:ring-rose-200">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Por revisar</p>
            <p class="mt-2 num text-3xl font-medium {{ $pendingWrong ? 'text-rose-600' : 'text-navy-900' }}">{{ $pendingWrong }}</p>
            <p class="mt-1 text-xs text-slate-500 group-hover:text-rose-600">Preguntas en tu cuaderno de errores →</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        {{-- Columna principal --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Pregunta del día --}}
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-100/70 px-6 py-3.5">
                    <h2 class="text-base font-semibold text-slate-900">Pregunta del día</h2>
                    <span class="text-xs text-slate-500 first-letter:uppercase">{{ now()->translatedFormat('l j \d\e F') }}</span>
                </div>
                <div class="p-6">
                    @if ($questionOfTheDay)
                        <p class="text-xs font-medium text-turq-700">{{ $questionOfTheDay->area->name }} · {{ $questionOfTheDay->topic->name }}</p>
                        <p class="mt-2 text-lg leading-relaxed font-medium text-navy-900">{{ $questionOfTheDay->shortStatement(220) }}</p>
                        <div class="mt-5">
                            @if ($answeredToday)
                                <a href="{{ route('practice.result', $answeredToday) }}" class="btn btn-secondary">
                                    {{ $answeredToday->is_correct ? '✓ Respondiste bien hoy' : '✗ Ver explicación' }}
                                </a>
                            @else
                                <a href="{{ route('practice.show', $questionOfTheDay->uuid) }}" class="btn btn-primary">Responder</a>
                            @endif
                        </div>
                    @else
                        <p class="text-slate-500">Todavía no hay preguntas publicadas.</p>
                    @endif
                </div>
            </section>

            {{-- Plan de la semana --}}
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-navy-900">Tu plan para esta semana</h2>
                    <a href="{{ route('plan.index') }}" class="text-xs font-medium text-turq-700 hover:underline">Plan completo</a>
                </div>
                @forelse ($recommendations as $rec)
                    <div class="mt-4 flex items-start justify-between gap-4 border-t border-slate-100 pt-4 first-of-type:border-0 first-of-type:pt-0">
                        <div class="min-w-0">
                            <p class="font-semibold text-navy-900">{{ $rec->title }}</p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $rec->reason }}</p>
                            @if ($rec->target)
                                <p class="mt-1 text-xs text-turq-700">{{ min($rec->done, $rec->target) }} de {{ $rec->target }} esta semana</p>
                            @endif
                        </div>
                        <a href="{{ $rec->url }}" class="btn btn-secondary btn-sm shrink-0">{{ $rec->action }}</a>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Responde algunas preguntas y te diremos qué reforzar.</p>
                @endforelse
            </section>

            {{-- Rendimiento por área --}}
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-navy-900">Rendimiento por área</h2>
                    <span class="text-xs text-slate-400">Todas tus respuestas</span>
                </div>
                <ul class="mt-5 space-y-4">
                    @foreach ($byArea as $row)
                        <li>
                            <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                <a href="{{ route('practice.index', ['area' => $row->area->id]) }}" class="font-medium text-slate-700 hover:text-turq-700">{{ $row->area->name }}</a>
                                <span class="shrink-0 text-xs text-slate-500">
                                    @if ($row->answered)
                                        <strong class="text-slate-800">{{ $row->accuracy }} %</strong> · {{ $row->answered }} resp.
                                    @else
                                        Sin práctica
                                    @endif
                                </span>
                            </div>
                            @if ($row->answered)
                                <x-progress :value="$row->accuracy" />
                            @else
                                <x-progress :value="0" color="bg-slate-200" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Evolución --}}
            @if ($trend->where('answered', '>', 0)->count() >= 2)
                <section class="card p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-navy-900">Evolución de tus aciertos</h2>
                        <a href="{{ route('stats') }}" class="text-xs font-medium text-turq-700 hover:underline">Mi progreso</a>
                    </div>
                    <p class="text-xs text-slate-500">Porcentaje de aciertos por semana, últimas 8 semanas</p>
                    <x-chart.percent-line :points="$trendPoints" :height="160" class="mt-3" label="Aciertos por semana" />
                </section>
            @endif
        </div>

        {{-- Columna lateral --}}
        <div class="space-y-6">
            {{-- Meta semanal --}}
            <section class="card p-6">
                <h2 class="text-lg font-bold text-navy-900">Meta semanal</h2>
                <p class="mt-3 num text-4xl font-medium text-navy-900">{{ $weekly['count'] }}<span class="text-lg font-semibold text-slate-400"> / {{ $weekly['goal'] }}</span></p>
                <p class="text-sm text-slate-500">preguntas esta semana</p>
                <x-progress :value="$weekly['percent']" color="bg-turq-500" class="mt-4 h-3" />
                <p class="mt-3 text-xs text-slate-500">
                    @if ($weekly['percent'] >= 100)
                        ¡Meta cumplida! Puedes subirla en tu <a href="{{ route('profile.edit') }}" class="text-turq-700 underline">perfil</a>.
                    @else
                        Te faltan {{ $weekly['goal'] - $weekly['count'] }} para cumplirla.
                    @endif
                </p>
            </section>

            {{-- Flashcards --}}
            @if ($flashcards['total'])
                <section class="card p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-navy-900">Flashcards</h2>
                        <a href="{{ route('flashcards.index') }}" class="text-xs font-medium text-turq-700 hover:underline">Mazos</a>
                    </div>
                    @php $fcPending = $flashcards['due'] + $flashcards['new_today']; @endphp
                    <p class="mt-3 num text-3xl font-medium text-navy-900">{{ $fcPending }}</p>
                    <p class="text-sm text-slate-500">
                        {{ $flashcards['due'] }} por repasar y {{ $flashcards['new_today'] }} nuevas para hoy
                    </p>
                    @if ($fcPending)
                        <a href="{{ route('flashcards.study', ['nueva' => 1]) }}" class="btn btn-primary btn-sm mt-4">Repasar ahora</a>
                    @else
                        <p class="mt-3 text-xs text-emerald-600">¡Al día con tus repasos!</p>
                    @endif
                </section>
            @endif

            {{-- Simulacros --}}
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-navy-900">Simulacros</h2>
                    <a href="{{ route('simulations.index') }}" class="text-xs font-medium text-turq-700 hover:underline">Historial</a>
                </div>
                @if ($activeSimulation)
                    <p class="mt-3 text-sm text-slate-600">Tienes uno en curso: <strong>{{ $activeSimulation->title }}</strong>.</p>
                    <a href="{{ route('simulations.show', $activeSimulation) }}" class="btn btn-primary btn-sm mt-4">Continuar</a>
                @elseif ($lastSimulation)
                    <p class="mt-3 num text-3xl font-medium text-navy-900">{{ $lastSimulation->percent() }} %</p>
                    <p class="text-sm text-slate-500">en tu último simulacro ({{ $lastSimulation->correct_count }}/{{ $lastSimulation->total }} correctas)</p>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('simulations.results', $lastSimulation) }}" class="btn btn-secondary btn-sm">Ver resultado</a>
                        <a href="{{ route('simulations.create') }}" class="btn btn-primary btn-sm">Nuevo</a>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-600">Ponte a prueba con tiempo, como en el examen.</p>
                    <a href="{{ route('simulations.create') }}" class="btn btn-primary btn-sm mt-4">Crear simulacro</a>
                @endif
            </section>

            {{-- Últimos resultados --}}
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-navy-900">Últimas respuestas</h2>
                    <a href="{{ route('history') }}" class="text-xs font-medium text-turq-700 hover:underline">Ver todo</a>
                </div>
                @forelse ($recent as $answer)
                    <a href="{{ route('practice.result', $answer) }}" class="mt-4 flex items-start gap-3 text-sm hover:text-turq-700">
                        <span @class([
                            'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                            'bg-emerald-100 text-emerald-700' => $answer->is_correct,
                            'bg-rose-100 text-rose-700' => ! $answer->is_correct,
                        ])>{{ $answer->is_correct ? '✓' : '✗' }}</span>
                        <span class="line-clamp-2 text-slate-600">{{ \Illuminate\Support\Str::limit($answer->question_snapshot['statement'] ?? '', 90) }}</span>
                    </a>
                @empty
                    <p class="mt-4 text-sm text-slate-500">Aún no has respondido preguntas.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
