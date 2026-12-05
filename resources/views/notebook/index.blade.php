<x-layouts.app title="Cuaderno de errores">
    @php
        $relatedByQuestion = $related->whereNotNull('question_id')->groupBy('question_id');
        $relatedByTopic = $related->groupBy('topic_id');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Cuaderno de errores</h1>
            <p class="mt-1 max-w-2xl text-slate-500">
                Aquí quedan las preguntas que respondiste mal, en práctica o en simulacros. Vuelve a resolverlas y márcalas como reforzadas cuando las domines.
            </p>
        </div>
        @if ($counts['pendientes'])
            <a href="{{ route('practice.start', ['status' => 'cuaderno']) }}" class="btn btn-accent px-5">Practicar mi cuaderno</a>
        @endif
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_17rem]">
        <div>
            {{-- Pestañas y filtros --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="flex gap-1 rounded-xl bg-white p-1 text-sm shadow-sm ring-1 ring-slate-200" aria-label="Estado">
                    @foreach (['pendientes' => 'Pendientes ('.$counts['pendientes'].')', 'reforzadas' => 'Reforzadas ('.$counts['reforzadas'].')', 'todas' => 'Todas'] as $key => $label)
                        <a href="{{ route('notebook.index', ['estado' => $key] + \Illuminate\Support\Arr::except($filters, ['estado'])) }}"
                           @class(['rounded-lg px-3 py-1.5 font-medium', 'bg-navy-900 text-white' => $status === $key, 'text-slate-600 hover:bg-slate-100' => $status !== $key])>{{ $label }}</a>
                    @endforeach
                </nav>
                <form method="GET" class="flex flex-wrap gap-2" data-autosubmit>
                    <input type="hidden" name="estado" value="{{ $status }}">
                    <select id="nb-area" name="area" class="input w-auto py-2" aria-label="Área">
                        <option value="">Todas las áreas</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}" @selected(($filters['area'] ?? null) == $area->id)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                    <select name="topic" class="input w-auto py-2" data-depends-on="nb-area" aria-label="Tema">
                        <option value="">Todos los temas</option>
                        @foreach ($areas as $area)
                            @foreach ($area->rootTopics as $topic)
                                <option value="{{ $topic->id }}" data-parent="{{ $area->id }}" @selected(($filters['topic'] ?? null) == $topic->id)>{{ $topic->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <select name="orden" class="input w-auto py-2" aria-label="Orden">
                        <option value="recientes" @selected(($filters['orden'] ?? 'recientes') === 'recientes')>Más recientes</option>
                        <option value="mas_fallos" @selected(($filters['orden'] ?? null) === 'mas_fallos')>Más fallos</option>
                    </select>
                </form>
            </div>

            {{-- Lista --}}
            @if ($entries->isEmpty())
                <div class="card mt-4 p-10 text-center">
                    @if ($status === 'pendientes' && ! $counts['pendientes'] && ! $counts['reforzadas'])
                        <p class="font-medium text-navy-900">Tu cuaderno está vacío.</p>
                        <p class="mt-1 text-sm text-slate-500">Cuando falles una pregunta aparecerá aquí para que la repases.</p>
                    @elseif ($status === 'pendientes' && ! $counts['pendientes'])
                        <p class="font-medium text-navy-900">¡No tienes errores pendientes!</p>
                        <p class="mt-1 text-sm text-slate-500">Reforzaste todas las preguntas que habías fallado.</p>
                    @else
                        <p class="font-medium text-navy-900">No hay preguntas con estos filtros.</p>
                    @endif
                </div>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($entries as $entry)
                        @php
                            $q = $entry->question;
                            $cards = ($relatedByQuestion->get($q->id) ?? collect())->merge($relatedByTopic->get($q->topic_id) ?? collect())->unique('id')->take(3);
                        @endphp
                        <li class="card p-5">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="font-semibold text-turq-700">{{ $q->area->name }}</span>
                                <span>· {{ $q->topic->name }}{{ $q->subtopic ? ' › '.$q->subtopic->name : '' }}</span>
                                <x-badge color="bg-rose-50 text-rose-700 ring-rose-200">Fallada {{ $entry->times_wrong }} {{ $entry->times_wrong === 1 ? 'vez' : 'veces' }}</x-badge>
                                @if ($entry->isReinforced())
                                    <x-badge color="bg-emerald-50 text-emerald-700 ring-emerald-200">Reforzada</x-badge>
                                @elseif ($entry->lastAttemptCorrect())
                                    <x-badge color="bg-sky-50 text-sky-700 ring-sky-200">Último intento correcto</x-badge>
                                @endif
                            </div>
                            <p class="mt-2 font-medium text-navy-900">{{ $q->shortStatement(220) }}</p>
                            <p class="mt-1 text-xs text-slate-400">Último error: {{ $entry->last_wrong_at->diffForHumans() }}</p>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <a href="{{ route('practice.show', $q->uuid) }}" class="btn btn-primary btn-sm">Resolver de nuevo</a>
                                <form method="POST" action="{{ route('notebook.toggle', $q->uuid) }}">
                                    @csrf
                                    <button class="btn btn-secondary btn-sm">{{ $entry->isReinforced() ? 'Volver a pendientes' : '✓ Marcar como reforzada' }}</button>
                                </form>
                                @foreach ($cards as $card)
                                    <a href="{{ route('flashcards.study', ['mazo' => $card->deck->slug, 'modo' => 'libre', 'nueva' => 1]) }}"
                                       class="inline-flex items-center gap-1 rounded-lg bg-turq-50 px-2.5 py-1 text-xs font-medium text-turq-800 ring-1 ring-turq-200 hover:bg-turq-100"
                                       title="{{ $card->front }}">
                                        🗂 {{ \Illuminate\Support\Str::limit($card->front, 40) }}
                                    </a>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">{{ $entries->links() }}</div>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="text-sm font-bold text-navy-900">Pendientes por área</h2>
                @forelse ($byArea as $row)
                    <a href="{{ route('notebook.index', ['estado' => 'pendientes', 'area' => $row->id]) }}" class="mt-3 flex justify-between gap-3 text-sm hover:text-turq-700">
                        <span class="text-slate-600">{{ $row->name }}</span>
                        <span class="font-semibold text-rose-600">{{ $row->total }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Sin errores pendientes.</p>
                @endforelse
            </section>
            <p class="px-1 text-xs leading-relaxed text-slate-400">
                Una pregunta reforzada vuelve a pendientes si la fallas otra vez. Las preguntas retiradas por el equipo editorial no se muestran.
            </p>
        </aside>
    </div>
</x-layouts.app>
