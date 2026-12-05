<x-layouts.app title="Banco de preguntas">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Banco de preguntas</h1>
            <p class="mt-1 text-slate-500">Filtra por área, tema o dificultad y practica a tu ritmo.</p>
        </div>
        <a href="{{ route('practice.start', $filters) }}" class="btn btn-accent px-5 py-3">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3l14 9-14 9V3z"/></svg>
            Practicar con estos filtros
        </a>
    </div>

    @if ($exam)
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-turq-50 px-4 py-3 text-sm text-turq-900 ring-1 ring-turq-200">
            <span>Mostrando solo preguntas de <strong>{{ $exam->title }}</strong>.</span>
            <a href="{{ route('practice.index', \Illuminate\Support\Arr::except($filters, 'exam')) }}" class="font-medium underline">Quitar</a>
        </div>
    @endif

    {{-- Filtros --}}
    <form method="GET" action="{{ route('practice.index') }}" class="card mt-6 p-5" data-autosubmit>
        @if (! empty($filters['exam']))
            <input type="hidden" name="exam" value="{{ $filters['exam'] }}">
        @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="f-q" class="label">Buscar</label>
                <input id="f-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Palabra del enunciado" class="input">
            </div>
            <div>
                <label for="f-area" class="label">Área</label>
                <select id="f-area" name="area" class="input">
                    <option value="">Todas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(($filters['area'] ?? null) == $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-topic" class="label">Tema</label>
                <select id="f-topic" name="topic" class="input" data-depends-on="f-area">
                    <option value="">Todos</option>
                    @foreach ($areas as $area)
                        @foreach ($area->rootTopics as $topic)
                            <option value="{{ $topic->id }}" data-parent="{{ $area->id }}" @selected(($filters['topic'] ?? null) == $topic->id)>{{ $topic->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-difficulty" class="label">Dificultad</label>
                <select id="f-difficulty" name="difficulty" class="input">
                    <option value="">Todas</option>
                    @foreach ($difficulties as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['difficulty'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-status" class="label">Estado</label>
                <select id="f-status" name="status" class="input">
                    <option value="">Todas</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <details class="mt-4" @if (! empty($filters['subtopic']) || ! empty($filters['source'])) open @endif>
            <summary class="cursor-pointer text-sm font-medium text-turq-700">Más filtros</summary>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="f-subtopic" class="label">Subtema</label>
                    <select id="f-subtopic" name="subtopic" class="input" data-depends-on="f-topic">
                        <option value="">Todos</option>
                        @foreach ($areas as $area)
                            @foreach ($area->rootTopics as $topic)
                                @foreach ($topic->children as $sub)
                                    <option value="{{ $sub->id }}" data-parent="{{ $topic->id }}" @selected(($filters['subtopic'] ?? null) == $sub->id)>{{ $sub->name }}</option>
                                @endforeach
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-source" class="label">Fuente</label>
                    <select id="f-source" name="source" class="input">
                        <option value="">Todas</option>
                        @foreach ($sources as $source)
                            <option value="{{ $source->id }}" @selected(($filters['source'] ?? null) == $source->id)>{{ $source->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </details>

        <div class="mt-4 flex items-center gap-3">
            <button class="btn btn-primary btn-sm">Aplicar filtros</button>
            @if ($filters)
                <a href="{{ route('practice.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Limpiar</a>
            @endif
        </div>
    </form>

    {{-- Lista --}}
    <div class="mt-6">
        <p class="mb-3 text-sm text-slate-500">{{ $questions->total() }} {{ $questions->total() === 1 ? 'pregunta' : 'preguntas' }}</p>

        @if ($questions->isEmpty())
            <div class="card p-10 text-center">
                <p class="font-medium text-navy-900">No hay preguntas con estos filtros.</p>
                <p class="mt-1 text-sm text-slate-500">Prueba quitando alguno de los filtros.</p>
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($questions as $question)
                    @php $last = $lastResults->get($question->id); @endphp
                    <li>
                        <a href="{{ route('practice.show', ['question' => $question->uuid] + $filters) }}"
                           class="card flex items-start gap-4 p-5 transition hover:ring-turq-300">
                            <span @class([
                                'mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold',
                                'bg-slate-100 text-slate-400' => $last === null,
                                'bg-emerald-100 text-emerald-700' => $last === true,
                                'bg-rose-100 text-rose-700' => $last === false,
                            ]) title="{{ $last === null ? 'No resuelta' : ($last ? 'Correcta en tu último intento' : 'Incorrecta en tu último intento') }}">
                                {{ $last === null ? '•' : ($last ? '✓' : '✗') }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium text-navy-900">{{ $question->shortStatement(180) }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span>{{ $question->area->name }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $question->subtopic ? $question->topic->name.' › '.$question->subtopic->name : $question->topic->name }}</span>
                                    <x-badge :color="$question->difficulty->badge()">{{ $question->difficulty->label() }}</x-badge>
                                    @if ($favoriteIds->has($question->id))
                                        <span class="text-amber-500" title="Favorita">★</span>
                                    @endif
                                </div>
                            </div>
                            <svg class="mt-1 size-5 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $questions->links() }}</div>
        @endif
    </div>
</x-layouts.app>
