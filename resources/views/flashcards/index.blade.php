<x-layouts.app title="Flashcards">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Flashcards</h1>
            <p class="mt-1 max-w-2xl text-slate-500">
                Recuerda el concepto antes de ver la respuesta y valora qué tan bien lo sabías:
                la plataforma programa el próximo repaso según tu desempeño.
            </p>
        </div>
    </div>

    {{-- Resumen y accesos --}}
    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <section class="card flex flex-col p-6 md:col-span-2">
            <p class="text-xs font-semibold tracking-wide text-turq-700 uppercase">Para hoy</p>
            <div class="mt-2 flex flex-wrap items-end gap-x-8 gap-y-2">
                <div><span class="num text-4xl font-medium text-navy-900">{{ $totals['due'] }}</span> <span class="text-sm text-slate-500">repasos pendientes</span></div>
                <div><span class="num text-4xl font-medium text-navy-900">{{ $totals['new_today'] }}</span> <span class="text-sm text-slate-500">tarjetas nuevas</span></div>
            </div>
            <p class="mt-2 text-sm text-slate-500">
                Hoy repasaste {{ $reviewedToday }} {{ $reviewedToday === 1 ? 'tarjeta' : 'tarjetas' }}.
                @if (! $totals['due'] && ! $totals['new_today'] && $nextDue)
                    Próximo repaso: {{ \Illuminate\Support\Carbon::parse($nextDue)->diffForHumans() }}.
                @endif
            </p>
            <div class="mt-5 flex flex-wrap gap-2">
                @if ($totals['due'] + $totals['new_today'] > 0)
                    <a href="{{ route('flashcards.study', ['nueva' => 1]) }}" class="btn btn-accent px-5 py-3">Estudiar ahora</a>
                @else
                    <span class="btn btn-secondary cursor-default py-3 opacity-70">¡Al día!</span>
                @endif
                @if ($totals['difficult'])
                    <a href="{{ route('flashcards.study', ['modo' => 'dificiles', 'nueva' => 1]) }}" class="btn btn-secondary py-3">Tarjetas difíciles ({{ $totals['difficult'] }})</a>
                @endif
            </div>
        </section>
        <section class="card p-6">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Tu dominio</p>
            @php $seen = $totals['learning'] + $totals['mastered']; @endphp
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">Dominadas <span class="text-xs text-slate-400">(≥ 21 días)</span></dt><dd class="font-semibold text-emerald-600">{{ $totals['mastered'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Aprendiendo</dt><dd class="font-semibold text-navy-900">{{ $totals['learning'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-600">Sin empezar</dt><dd class="font-semibold text-slate-500">{{ $totals['new'] }}</dd></div>
            </dl>
            <x-progress :value="$totals['total'] ? round($totals['mastered'] * 100 / $totals['total']) : 0" color="bg-emerald-500" class="mt-4" />
            <p class="mt-1 text-xs text-slate-400">{{ $totals['total'] }} tarjetas en total</p>
        </section>
    </div>

    {{-- Mazos --}}
    <h2 class="mt-10 mb-3 text-lg font-bold text-navy-900">Mazos</h2>
    @if ($decks->isEmpty())
        <div class="card p-10 text-center">
            <p class="font-medium text-navy-900">Todavía no hay mazos publicados.</p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($decks as $row)
                @php $c = $row->counts; $pending = $c['due'] + $c['new_today']; @endphp
                <article class="card flex flex-col p-5">
                    <p class="text-xs font-medium text-turq-700">{{ $row->deck->area?->name ?? 'Varias áreas' }}</p>
                    <h3 class="mt-1 font-bold text-navy-900">{{ $row->deck->title }}</h3>
                    @if ($row->deck->description)
                        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $row->deck->description }}</p>
                    @endif
                    <div class="mt-4 flex gap-4 text-xs text-slate-500">
                        <span><strong class="text-navy-900">{{ $c['due'] }}</strong> por repasar</span>
                        <span><strong class="text-navy-900">{{ $c['new'] }}</strong> nuevas</span>
                        <span><strong class="text-emerald-600">{{ $c['mastered'] }}</strong> dominadas</span>
                    </div>
                    <x-progress :value="$c['total'] ? round(($c['learning'] + $c['mastered']) * 100 / $c['total']) : 0" color="bg-turq-500" class="mt-3" />
                    <div class="mt-auto flex flex-wrap gap-2 pt-4">
                        @if ($pending)
                            <a href="{{ route('flashcards.study', ['mazo' => $row->deck->slug, 'nueva' => 1]) }}" class="btn btn-primary btn-sm">Estudiar ({{ $pending }})</a>
                        @endif
                        <a href="{{ route('flashcards.study', ['mazo' => $row->deck->slug, 'modo' => 'libre', 'nueva' => 1]) }}" class="btn btn-secondary btn-sm">Repaso libre</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-layouts.app>
