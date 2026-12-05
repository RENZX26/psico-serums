{{-- Celebración cuando ella consigue un logro. --}}
@php $c = session('celebration'); @endphp

@if ($c)
    <div data-celebration class="fixed inset-0 z-50 flex items-center justify-center bg-navy-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="celebration-title">
        <div class="love-pop relative w-full max-w-md overflow-hidden rounded-3xl bg-white text-center shadow-2xl">
            <div class="bg-gradient-to-br from-rose-500 via-pink-500 to-turq-500 px-6 pt-8 pb-10 text-white">
                <p class="text-5xl" aria-hidden="true">🏆</p>
                <h2 id="celebration-title" class="mt-3 text-2xl font-extrabold">¡Lo lograste, {{ \App\Support\Love::herName(auth()->user()) }}!</h2>
                <p class="mt-1 text-white/90">{{ count($c['milestones']) === 1 ? 'Nuevo logro' : 'Nuevos logros' }}: {{ implode(', ', $c['milestones']) }}</p>
            </div>
            <div class="-mt-5 space-y-3 px-6 pb-6">
                @if ($c['letters'])
                    <div class="rounded-2xl bg-rose-50 p-4 text-left ring-1 ring-rose-200">
                        <p class="text-sm font-semibold text-rose-800">✉️ {{ count($c['letters']) === 1 ? 'Se abrió una carta para ti' : 'Se abrieron cartas para ti' }}</p>
                        <p class="mt-1 text-sm text-rose-700">{{ implode(' · ', $c['letters']) }}</p>
                    </div>
                @endif
                @if ($c['rewards'])
                    <div class="rounded-2xl bg-amber-50 p-4 text-left ring-1 ring-amber-200">
                        <p class="text-sm font-semibold text-amber-800">🎁 Ganaste {{ count($c['rewards']) === 1 ? 'un vale' : 'vales' }}</p>
                        <p class="mt-1 text-sm text-amber-700">{{ implode(' · ', $c['rewards']) }}</p>
                    </div>
                @endif
                @if (! $c['letters'] && ! $c['rewards'])
                    <p class="pt-6 text-sm text-slate-600">Estoy muy orgulloso de ti. Sigue así 💗</p>
                @endif
                <div class="flex justify-center gap-2 pt-2">
                    <button type="button" data-close-celebration class="btn btn-secondary">Seguir estudiando</button>
                    @if ($c['letters'] || $c['rewards'])
                        <a href="{{ route('foryou.index', ['ver' => $c['letters'] ? 'cartas' : 'logros']) }}" class="btn bg-rose-500 text-white hover:bg-rose-600">Ver ahora</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
