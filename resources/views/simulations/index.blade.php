<x-layouts.app title="Simulacros">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Simulacros</h1>
            <p class="mt-1 text-slate-500">Practica con tiempo, como en una evaluación, y revisa tu resultado por área.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('exams.index') }}" class="btn btn-secondary">Exámenes anteriores</a>
            <a href="{{ route('simulations.create') }}" class="btn btn-accent px-5">+ Nuevo simulacro</a>
        </div>
    </div>

    @if ($inProgress)
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-turq-50 p-5 ring-1 ring-turq-200">
            <div>
                <p class="font-semibold text-turq-900">Tienes un simulacro en curso: {{ $inProgress->title }}</p>
                <p class="text-sm text-turq-800">Quedan {{ \App\Models\SimulationAttempt::formatDuration($inProgress->remainingSeconds()) }}. Tus respuestas están guardadas.</p>
            </div>
            <a href="{{ route('simulations.show', $inProgress) }}" class="btn btn-primary">Continuar</a>
        </div>
    @endif

    @if ($evolution->count() >= 2)
        <section class="card mt-6 p-6">
            <h2 class="text-lg font-bold text-navy-900">Evolución de tu puntaje</h2>
            <p class="text-xs text-slate-500">Últimos {{ $evolution->count() }} simulacros, en porcentaje del puntaje máximo.</p>
            @php
                $w = 600; $h = 160; $pad = 24;
                $n = $evolution->count();
                $points = $evolution->values()->map(fn ($a, $i) => [
                    $pad + ($n > 1 ? $i * ($w - 2 * $pad) / ($n - 1) : 0),
                    $h - $pad - ($a->percent() ?? 0) * ($h - 2 * $pad) / 100,
                    $a->percent() ?? 0,
                ]);
            @endphp
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="mt-4 h-40 w-full" role="img" aria-label="Evolución del puntaje">
                @foreach ([0, 50, 100] as $g)
                    @php $y = $h - $pad - $g * ($h - 2 * $pad) / 100; @endphp
                    <line x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $y }}" y2="{{ $y }}" stroke="#e8e2d9" stroke-width="1"/>
                    <text x="0" y="{{ $y + 4 }}" font-size="10" fill="#aaa398">{{ $g }}</text>
                @endforeach
                <polyline fill="none" stroke="#c86d51" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"
                          points="{{ $points->map(fn ($p) => round($p[0], 1).','.round($p[1], 1))->implode(' ') }}"/>
                @foreach ($points as $p)
                    <circle cx="{{ round($p[0], 1) }}" cy="{{ round($p[1], 1) }}" r="4.5" fill="#1e1d1b"/>
                    <text x="{{ round($p[0], 1) }}" y="{{ round($p[1], 1) - 10 }}" font-size="11" text-anchor="middle" fill="#1e1d1b" font-weight="600">{{ $p[2] }}%</text>
                @endforeach
            </svg>
        </section>
    @endif

    <section class="mt-6">
        <h2 class="mb-3 text-lg font-bold text-navy-900">Historial</h2>
        @if ($attempts->isEmpty())
            <div class="card p-10 text-center">
                <p class="font-medium text-navy-900">Aún no has hecho simulacros.</p>
                <p class="mt-1 text-sm text-slate-500">Empieza con uno corto de 10 preguntas para conocer el formato.</p>
                <a href="{{ route('simulations.create') }}" class="btn btn-primary mt-4">Crear mi primer simulacro</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Simulacro</th>
                            <th>Puntaje</th>
                            <th class="hidden sm:table-cell">Correctas</th>
                            <th class="hidden md:table-cell">Tiempo</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($attempts as $a)
                            <tr>
                                <td>
                                    <a href="{{ $a->isFinished() ? route('simulations.results', $a) : route('simulations.show', $a) }}" class="font-medium text-navy-900 hover:text-turq-700">{{ $a->title }}</a>
                                    <p class="text-xs text-slate-500">{{ $a->total }} preguntas · {{ intdiv($a->duration_seconds, 60) }} min</p>
                                </td>
                                <td>
                                    @if ($a->isFinished())
                                        <span class="font-bold text-navy-900">{{ $a->percent() }} %</span>
                                        <span class="block text-xs text-slate-500">{{ rtrim(rtrim(number_format($a->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($a->max_score, 2), '0'), '.') }} pts</span>
                                    @else
                                        <x-badge color="bg-turq-50 text-turq-700 ring-turq-200">En curso</x-badge>
                                    @endif
                                </td>
                                <td class="hidden text-xs sm:table-cell">
                                    @if ($a->isFinished())
                                        {{ $a->correct_count }} ✓ · {{ $a->incorrect_count }} ✗ · {{ $a->unanswered_count }} sin resp.
                                    @endif
                                </td>
                                <td class="hidden text-xs md:table-cell">
                                    {{ \App\Models\SimulationAttempt::formatDuration($a->time_used_seconds) }}
                                    @if ($a->auto_submitted)<span class="block text-amber-600">Entrega automática</span>@endif
                                </td>
                                <td class="text-xs whitespace-nowrap text-slate-500">{{ $a->started_at->translatedFormat('j M Y, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6">{{ $attempts->links() }}</div>
        @endif
    </section>
</x-layouts.app>
