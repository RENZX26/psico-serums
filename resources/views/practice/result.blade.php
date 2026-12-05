<x-layouts.app title="Resultado">
    @php
        $alternatives = $snapshot['alternatives'] ?? [];
        $correct = collect($alternatives)->firstWhere('is_correct', true);
        $nextParams = $filters + ['except' => $answer->question_id];
    @endphp

    <div class="mx-auto max-w-3xl">
        <div class="mb-4 flex items-center justify-between gap-3">
            <a href="{{ route('practice.index', $filters) }}" class="text-sm font-medium text-slate-500 hover:text-navy-900">← Banco de preguntas</a>
            @if ($question)
                <form method="POST" action="{{ route('practice.favorite', $question->uuid) }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm">
                        <span class="{{ $isFavorite ? 'text-amber-500' : 'text-slate-400' }}">★</span>
                        {{ $isFavorite ? 'En favoritas' : 'Guardar' }}
                    </button>
                </form>
            @endif
        </div>

        {{-- Veredicto --}}
        <div @class([
            'flex items-center gap-4 rounded-2xl p-5 ring-1',
            'bg-emerald-50 ring-emerald-200' => $answer->is_correct,
            'bg-rose-50 ring-rose-200' => ! $answer->is_correct,
        ])>
            <span @class([
                'flex size-12 shrink-0 items-center justify-center rounded-full text-2xl font-bold text-white',
                'bg-emerald-500' => $answer->is_correct,
                'bg-rose-500' => ! $answer->is_correct,
            ])>{{ $answer->is_correct ? '✓' : '✗' }}</span>
            <div>
                <p class="text-lg font-bold {{ $answer->is_correct ? 'text-emerald-800' : 'text-rose-800' }}">
                    {{ $answer->is_correct ? '¡Correcto!' : 'Respuesta incorrecta' }}
                </p>
                <p class="text-sm {{ $answer->is_correct ? 'text-emerald-700' : 'text-rose-700' }}">
                    @if ($answer->is_correct)
                        Elegiste la alternativa {{ $answer->selected_label }}.
                    @else
                        Elegiste la {{ $answer->selected_label }}; la correcta es la {{ $correct['label'] ?? '—' }}.
                        @if ($timesWrong > 1) Has fallado esta pregunta {{ $timesWrong }} veces. @endif
                        Quedó en tu <a href="{{ route('notebook.index') }}" class="font-semibold underline">cuaderno de errores</a>.
                    @endif
                    @if ($answer->time_spent_seconds) Tiempo: {{ $answer->time_spent_seconds }} s. @endif
                </p>
            </div>
        </div>

        <article class="card mt-4 p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span class="font-semibold text-turq-700">{{ $snapshot['area'] ?? '' }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $snapshot['topic'] ?? '' }}{{ ! empty($snapshot['subtopic']) ? ' › '.$snapshot['subtopic'] : '' }}</span>
                <span class="text-slate-400">{{ $answer->created_at->translatedFormat('j M Y, H:i') }}</span>
            </div>

            <p class="mt-4 text-lg leading-relaxed font-semibold whitespace-pre-line text-navy-900">{{ $snapshot['statement'] ?? '' }}</p>

            <ul class="mt-6 space-y-3">
                @foreach ($alternatives as $alt)
                    @php
                        $isSelected = $alt['label'] === $answer->selected_label;
                        $isRight = $alt['is_correct'];
                    @endphp
                    <li @class([
                        'rounded-xl border-2 p-4',
                        'border-emerald-400 bg-emerald-50' => $isRight,
                        'border-rose-300 bg-rose-50' => $isSelected && ! $isRight,
                        'border-slate-200 bg-white' => ! $isSelected && ! $isRight,
                    ])>
                        <div class="flex items-start gap-3">
                            <span @class([
                                'flex size-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold',
                                'bg-emerald-500 text-white' => $isRight,
                                'bg-rose-500 text-white' => $isSelected && ! $isRight,
                                'bg-slate-100 text-navy-800' => ! $isSelected && ! $isRight,
                            ])>{{ $alt['label'] }}</span>
                            <div class="flex-1 pt-1">
                                <p class="text-slate-800">{{ $alt['text'] }}</p>
                                @if ($isRight)
                                    <p class="mt-1 text-xs font-semibold text-emerald-700">Respuesta correcta{{ $isSelected ? ' · tu elección' : '' }}</p>
                                @elseif ($isSelected)
                                    <p class="mt-1 text-xs font-semibold text-rose-700">Tu elección</p>
                                @endif
                                @if (! $isRight && ! empty($alt['justification']))
                                    <p class="mt-2 text-sm text-slate-600"><span class="font-medium">Por qué no:</span> {{ $alt['justification'] }}</p>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if (! empty($snapshot['explanation']))
                <div class="mt-8 rounded-xl bg-navy-50 p-5">
                    <h2 class="text-sm font-bold tracking-wide text-navy-800 uppercase">Explicación</h2>
                    <div class="prose-explanation mt-2 text-sm whitespace-pre-line">{{ $snapshot['explanation'] }}</div>
                </div>
            @endif

            @if (! empty($snapshot['source']))
                <p class="mt-4 text-xs text-slate-500"><span class="font-semibold">Fuente:</span> {{ $snapshot['source'] }}</p>
            @endif

            @if ($question && $question->version !== $answer->question_version)
                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                    Esta es la versión que respondiste (v{{ $answer->question_version }}). La pregunta fue actualizada después; la versión actual es v{{ $question->version }}.
                </p>
            @endif
        </article>

        <div class="mt-6 flex flex-wrap justify-between gap-3">
            @if ($question && $question->isPublished())
                <a href="{{ route('practice.show', ['question' => $question->uuid] + $filters) }}" class="btn btn-secondary">Intentar de nuevo</a>
            @else
                <span></span>
            @endif
            <a href="{{ route('practice.start', $nextParams) }}" class="btn btn-primary px-6 py-3">Siguiente pregunta →</a>
        </div>
    </div>
</x-layouts.app>
