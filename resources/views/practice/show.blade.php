<x-layouts.app title="Resolver pregunta">
    <div class="mx-auto max-w-3xl">
        <div class="mb-4 flex items-center justify-between gap-3">
            <a href="{{ route('practice.index', $filters) }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Banco de preguntas</a>
            <form method="POST" action="{{ route('practice.favorite', $question->uuid) }}">
                @csrf
                <button class="btn btn-ghost btn-sm" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
                    <span class="{{ $isFavorite ? 'text-amber-500' : 'text-slate-400' }}">★</span>
                    {{ $isFavorite ? 'En favoritas' : 'Guardar' }}
                </button>
            </form>
        </div>

        @unless ($question->isPublished())
            <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
                Vista previa de administrador: esta pregunta no está publicada y los estudiantes no la ven.
            </div>
        @endunless

        <article class="card p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span class="font-semibold text-turq-700">{{ $question->area->name }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $question->topic->name }}@if ($question->subtopic) › {{ $question->subtopic->name }}@endif</span>
                <x-badge :color="$question->difficulty->badge()">{{ $question->difficulty->label() }}</x-badge>
                @if ($previousAttempts)
                    <x-badge>Ya la respondiste {{ $previousAttempts }} {{ $previousAttempts === 1 ? 'vez' : 'veces' }}</x-badge>
                @endif
            </div>

            <h1 class="mt-4 font-sans text-lg leading-relaxed font-semibold whitespace-pre-line text-navy-900 sm:text-xl">{{ $question->statement }}</h1>

            <form id="answer-form" method="POST" action="{{ route('practice.answer', $question->uuid) }}" class="mt-6">
                @csrf
                @foreach ($filters as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach

                <fieldset>
                    <legend class="sr-only">Alternativas</legend>
                    <div class="space-y-3">
                        @foreach ($question->alternatives as $alternative)
                            <label class="option">
                                <input type="radio" name="alternative_id" value="{{ $alternative->id }}" data-label="{{ $alternative->label }}"
                                       class="sr-only" @checked(old('alternative_id') == $alternative->id)>
                                <span class="option-letter">{{ $alternative->label }}</span>
                                <span class="pt-1 text-slate-700">{{ $alternative->text }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-input-error field="alternative_id" />

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="hidden text-xs text-slate-400 sm:block">Atajo: pulsa A–{{ $question->alternatives->last()?->label }} y luego Enter.</p>
                    <button type="submit" class="btn btn-primary px-6 py-3">Responder</button>
                </div>
            </form>
        </article>

        <p class="mt-4 text-center text-xs text-slate-400">La respuesta correcta y la explicación aparecen después de responder.</p>
    </div>
</x-layouts.app>
