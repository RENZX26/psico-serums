<x-layouts.app title="Estudiar flashcards">
    @php
        $params = array_filter(['modo' => $mode, 'mazo' => $deck?->slug]);
        $modeLabel = \App\Support\SpacedRepetition::MODES[$mode];
    @endphp

    <div class="mx-auto max-w-2xl" id="flashcard-study">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('flashcards.index') }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Flashcards</a>
            <p class="text-xs text-slate-500">
                {{ $deck?->title ?? 'Todos los mazos' }} · {{ $modeLabel }} · {{ $reviewed }} {{ $reviewed === 1 ? 'repasada' : 'repasadas' }} en esta sesión
                @if ($mode === 'pendientes') · quedan {{ $counts['due'] + $counts['new_today'] }} @endif
            </p>
        </div>

        <article class="card mt-4 overflow-hidden">
            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-6 py-3 text-xs text-slate-500">
                <span class="font-semibold text-turq-700">{{ $card->area->name }}</span>
                @if ($card->topic)<span>· {{ $card->topic->name }}</span>@endif
                <x-badge :color="$card->difficulty->badge()">{{ $card->difficulty->label() }}</x-badge>
                @if ($progress)
                    <x-badge>{{ $progress->mastery() }}</x-badge>
                @else
                    <x-badge color="bg-turq-50 text-turq-700 ring-turq-200">Nueva</x-badge>
                @endif
            </div>

            {{-- Frente --}}
            <div class="flex min-h-48 items-center justify-center px-6 py-10 text-center sm:px-10">
                <p class="font-display text-xl leading-relaxed font-bold whitespace-pre-line text-navy-900 sm:text-2xl">{{ $card->front }}</p>
            </div>

            {{-- Reverso --}}
            <div data-back class="hidden border-t-2 border-dashed border-slate-200 bg-navy-50/50 px-6 py-8 text-center sm:px-10">
                <p class="text-xs font-semibold tracking-wide text-navy-500 uppercase">Respuesta</p>
                <p class="mt-3 text-lg leading-relaxed whitespace-pre-line text-slate-800">{{ $card->back }}</p>
                @if ($card->source)
                    <p class="mt-4 text-xs text-slate-500">Fuente: {{ $card->source->citation() }}</p>
                @endif
                @if ($card->question && $card->question->isPublished())
                    <a href="{{ route('practice.show', $card->question->uuid) }}" class="mt-3 inline-block text-xs font-medium text-turq-700 hover:underline" target="_blank">Practicar la pregunta relacionada ↗</a>
                @endif
            </div>
            <noscript>
                <div class="border-t-2 border-dashed border-slate-200 bg-navy-50/50 px-6 py-8 text-center">
                    <p class="text-lg whitespace-pre-line text-slate-800">{{ $card->back }}</p>
                </div>
            </noscript>
        </article>

        <div class="mt-5">
            <button type="button" data-reveal class="btn btn-primary w-full py-3.5 text-base">
                Mostrar respuesta <span class="hidden text-xs opacity-70 sm:inline">(espacio)</span>
            </button>

            <div data-ratings class="hidden">
                <p class="mb-3 text-center text-sm text-slate-500">¿Qué tan bien lo sabías?</p>
                <div class="grid grid-cols-3 gap-3">
                    @foreach (\App\Enums\Rating::cases() as $rating)
                        <form method="POST" action="{{ route('flashcards.review', ['flashcard' => $card] + $params) }}" data-rating-key="{{ $rating->key() }}">
                            @csrf
                            <input type="hidden" name="rating" value="{{ $rating->value }}">
                            <button class="flex w-full flex-col items-center rounded-xl px-2 py-3 font-semibold transition {{ $rating->buttonClass() }}">
                                <span>{{ $rating->label() }}</span>
                                <span class="mt-0.5 text-xs font-normal opacity-80">{{ $preview[$rating->value] }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
                <p class="mt-3 hidden text-center text-xs text-slate-400 sm:block">Atajos: 1, 2 y 3.</p>
            </div>
        </div>
    </div>

    <noscript><style>[data-ratings]{display:block!important}[data-reveal]{display:none!important}</style></noscript>
</x-layouts.app>
