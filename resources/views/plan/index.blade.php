<x-layouts.app title="Plan de estudio">
    @php
        $icons = [
            'area' => '🎯', 'topic' => '📌', 'notebook' => '📓', 'flashcards' => '🗂',
            'simulation' => '⏱', 'explore' => '🧭', 'goal' => '📈',
        ];
        $weekEnd = now()->endOfWeek();
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Plan de estudio</h1>
            <p class="mt-1 max-w-2xl text-slate-500">
                Semana del {{ now()->startOfWeek()->translatedFormat('j \d\e F') }} al {{ $weekEnd->translatedFormat('j \d\e F') }}.
                Las recomendaciones salen de tu actividad real y cada una explica por qué se sugiere.
            </p>
        </div>
        <a href="{{ route('stats') }}" class="btn btn-secondary">Ver mis estadísticas</a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        {{-- Recomendaciones --}}
        <section>
            <h2 class="mb-3 text-lg font-bold text-navy-900">Esta semana te recomendamos</h2>
            @if ($recommendations->isEmpty())
                <div class="card p-8 text-center">
                    <p class="font-medium text-navy-900">¡Vas muy bien!</p>
                    <p class="mt-1 text-sm text-slate-500">No detectamos áreas débiles ni pendientes. Sigue practicando preguntas nuevas o haz un simulacro para confirmarlo.</p>
                    <div class="mt-4 flex justify-center gap-2">
                        <a href="{{ route('practice.start', ['status' => 'no_resuelta']) }}" class="btn btn-primary btn-sm">Preguntas nuevas</a>
                        <a href="{{ route('simulations.create') }}" class="btn btn-secondary btn-sm">Simulacro</a>
                    </div>
                </div>
            @else
                <ol class="space-y-3">
                    @foreach ($recommendations as $rec)
                        @php $complete = $rec->target && $rec->done >= $rec->target; @endphp
                        <li @class(['card flex gap-4 p-5', 'opacity-70' => $complete])>
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-navy-50 text-lg" aria-hidden="true">{{ $icons[$rec->kind] ?? '•' }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <h3 class="font-bold text-navy-900">
                                        {{ $rec->title }}
                                        @if ($complete)<span class="ml-1 text-sm font-semibold text-emerald-600">✓ Cumplido</span>@endif
                                    </h3>
                                    <a href="{{ $rec->url }}" class="btn btn-primary btn-sm shrink-0">{{ $rec->action }}</a>
                                </div>
                                <p class="mt-1 text-sm text-slate-600"><span class="font-medium text-slate-700">Por qué:</span> {{ $rec->reason }}</p>
                                @if ($rec->target)
                                    <div class="mt-3 flex items-center gap-3">
                                        <x-progress :value="min(100, round($rec->done * 100 / $rec->target))" color="bg-turq-500" class="flex-1" />
                                        <span class="shrink-0 text-xs text-slate-500">{{ min($rec->done, $rec->target) }} de {{ $rec->target }} esta semana</span>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <aside class="space-y-4">
            {{-- Meta semanal --}}
            <section class="card p-5">
                <h2 class="font-bold text-navy-900">Meta semanal</h2>
                <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $pace['count'] }}<span class="text-base font-semibold text-slate-400"> / {{ $pace['goal'] }}</span></p>
                <x-progress :value="$pace['percent']" color="bg-turq-500" class="mt-2 h-3" />
                <p class="mt-2 text-xs text-slate-500">
                    @if ($pace['count'] >= $pace['goal'])
                        ¡Meta cumplida esta semana!
                    @else
                        Faltan {{ $pace['goal'] - $pace['count'] }}: unas {{ $pace['per_day'] }} por día en los {{ $pace['days_left'] }} {{ $pace['days_left'] === 1 ? 'día que queda' : 'días que quedan' }}.
                        @if ($pace['behind']) <span class="text-amber-700">Vas {{ $pace['behind'] }} por debajo del ritmo.</span> @endif
                    @endif
                </p>

                <div class="mt-4 rounded-lg bg-navy-50 p-3 text-xs text-navy-800">
                    <p><strong>Meta sugerida: {{ $suggested['goal'] }} por semana.</strong> {{ $suggested['reason'] }}</p>
                    @if ($suggested['goal'] !== $pace['goal'])
                        <form method="POST" action="{{ route('plan.goal') }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="weekly_goal" value="{{ $suggested['goal'] }}">
                            <button class="font-semibold text-turq-700 underline">Usar {{ $suggested['goal'] }} como mi meta</button>
                        </form>
                    @endif
                </div>
                <form method="POST" action="{{ route('plan.goal') }}" class="mt-3 flex items-end gap-2">
                    @csrf
                    <div class="flex-1">
                        <label for="weekly_goal" class="label text-xs">Otra meta</label>
                        <input id="weekly_goal" name="weekly_goal" type="number" min="5" max="2000" value="{{ $pace['goal'] }}" class="input py-2">
                    </div>
                    <button class="btn btn-secondary btn-sm mb-0.5">Guardar</button>
                </form>
                <x-input-error field="weekly_goal" />
            </section>

            {{-- Fecha de examen --}}
            <section class="card p-5">
                <h2 class="font-bold text-navy-900">Tu examen</h2>
                @if ($exam['days'] !== null)
                    <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $exam['days'] }} <span class="text-base font-semibold text-slate-400">{{ $exam['days'] === 1 ? 'día' : 'días' }}</span></p>
                    <p class="text-xs text-slate-500">hasta el {{ $exam['date']->translatedFormat('j \d\e F \d\e Y') }}</p>
                    @if ($exam['unseen'])
                        <p class="mt-3 text-sm text-slate-600">
                            Te quedan <strong>{{ $exam['unseen'] }}</strong> preguntas sin resolver. Para cubrirlas a tiempo necesitas unas
                            <strong>{{ $exam['per_week'] }} por semana</strong> (≈ {{ $exam['per_day'] }} por día en tus {{ $user->study_days }} días de estudio).
                        </p>
                    @else
                        <p class="mt-3 text-sm text-emerald-700">Ya resolviste todas las preguntas publicadas. Dedica el tiempo a tus errores y a simulacros.</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-slate-600">Indica cuándo rendirás el examen y calcularemos el ritmo que necesitas para cubrir el banco.</p>
                @endif
                <a href="{{ route('profile.edit') }}" class="mt-3 inline-block text-xs font-medium text-turq-700 hover:underline">{{ $exam['days'] !== null ? 'Cambiar fecha o días de estudio' : 'Agregar fecha de examen' }}</a>
            </section>

            <p class="px-1 text-xs leading-relaxed text-slate-400">
                Las recomendaciones usan reglas simples: áreas y temas con menos de {{ \App\Support\ProgressAnalytics::WEAK_THRESHOLD }} % de aciertos, errores sin reforzar,
                repasos de flashcards pendientes, días sin simulacro y el ritmo de tu meta. No reemplazan la orientación de un docente.
            </p>
        </aside>
    </div>
</x-layouts.app>
