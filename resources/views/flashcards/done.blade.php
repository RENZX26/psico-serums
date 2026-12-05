<x-layouts.app title="Sesión terminada">
    <div class="mx-auto max-w-lg text-center">
        <div class="mx-auto mt-6 flex size-16 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-600">✓</div>
        <h1 class="mt-5 text-2xl font-bold text-navy-900">
            @if ($reviewed) ¡Buen trabajo! @else Nada pendiente por ahora @endif
        </h1>
        <p class="mt-2 text-slate-500">
            @if ($reviewed)
                Repasaste {{ $reviewed }} {{ $reviewed === 1 ? 'tarjeta' : 'tarjetas' }} en esta sesión.
            @endif
            @if ($mode === 'pendientes')
                @if ($counts['new'] > 0 && $counts['new_today'] === 0)
                    Ya empezaste las {{ config('serums.flashcards.new_per_day') }} tarjetas nuevas de hoy; mañana habrá más.
                @endif
                @if ($nextDue)
                    Tu próximo repaso es {{ \Illuminate\Support\Carbon::parse($nextDue)->diffForHumans() }}.
                @endif
            @elseif ($mode === 'dificiles')
                No quedan tarjetas difíciles en esta sesión.
            @else
                Recorriste todas las tarjetas{{ $deck ? ' del mazo' : '' }}.
            @endif
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('flashcards.index') }}" class="btn btn-primary">Volver a flashcards</a>
            @if ($counts['difficult'] && $mode !== 'dificiles')
                <a href="{{ route('flashcards.study', array_filter(['modo' => 'dificiles', 'mazo' => $deck?->slug, 'nueva' => 1])) }}" class="btn btn-secondary">Repasar difíciles ({{ $counts['difficult'] }})</a>
            @endif
            <a href="{{ route('practice.start') }}" class="btn btn-ghost">Practicar preguntas</a>
        </div>
    </div>
</x-layouts.app>
