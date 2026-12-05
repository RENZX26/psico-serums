<x-layouts.app :title="$attempt->title">
    <div id="simulation"
         data-remaining="{{ $remaining }}"
         data-save-url="{{ url('/simulacros/'.$attempt->id.'/items') }}"
         data-total="{{ $items->count() }}"
         class="mx-auto max-w-5xl">

        {{-- Barra superior fija: título, progreso y temporizador --}}
        <div class="sticky top-0 z-20 -mx-4 mb-6 border-b border-slate-200 bg-slate-50/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:bg-white sm:shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="truncate text-base font-bold text-navy-900 sm:text-lg">{{ $attempt->title }}</h1>
                    <p class="text-xs text-slate-500">
                        <span data-answered-count>{{ $items->whereNotNull('selected_alternative_id')->count() }}</span> de {{ $items->count() }} respondidas
                        · <span data-save-status class="text-slate-400">Guardado automático</span>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2 rounded-xl bg-navy-900 px-4 py-2 font-mono text-lg font-bold text-white tabular-nums" role="timer" aria-live="off" aria-label="Tiempo restante">
                        <svg class="size-5 text-turq-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="13" r="8"/><path stroke-linecap="round" d="M12 9v4l2 2M9 2h6"/></svg>
                        <span data-timer>--:--</span>
                    </div>
                    <button type="button" data-open-submit class="btn btn-accent">Entregar</button>
                </div>
            </div>
        </div>

        <noscript>
            <div class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">
                Activa JavaScript para ver el temporizador y guardar automáticamente. Sin él, tus respuestas se guardan al pulsar «Entregar».
            </div>
        </noscript>

        <div class="grid gap-6 lg:grid-cols-[1fr_16rem]">
            <form id="simulation-form" method="POST" action="{{ route('simulations.submit', $attempt) }}">
                @csrf
                <input type="hidden" name="auto" value="0" data-auto-field>

                @foreach ($items as $item)
                    <section class="card p-6 sm:p-8" data-item="{{ $item->id }}" data-position="{{ $item->position }}"
                             @if (! $loop->first) data-hidden-js @endif aria-labelledby="q-{{ $item->id }}">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-turq-700">Pregunta {{ $item->position }} de {{ $items->count() }}</p>
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600 select-none">
                                <input type="checkbox" data-flag class="size-4 rounded border-slate-300 text-amber-500 focus:ring-amber-400" @checked($item->flagged)>
                                Marcar para revisar
                            </label>
                        </div>

                        <h2 id="q-{{ $item->id }}" class="mt-4 font-sans text-lg leading-relaxed font-semibold whitespace-pre-line text-navy-900">{{ $item->question_snapshot['statement'] }}</h2>

                        <fieldset class="mt-6">
                            <legend class="sr-only">Alternativas de la pregunta {{ $item->position }}</legend>
                            <div class="space-y-3">
                                @foreach ($item->orderedAlternatives() as $alt)
                                    <label class="option">
                                        <input type="radio" name="answers[{{ $item->id }}]" value="{{ $alt['id'] }}" data-label="{{ $alt['shown_label'] }}"
                                               class="sr-only" @checked($item->selected_alternative_id === $alt['id'])>
                                        <span class="option-letter">{{ $alt['shown_label'] }}</span>
                                        <span class="pt-1 text-slate-700">{{ $alt['text'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
                            <button type="button" data-prev class="btn btn-ghost whitespace-nowrap" @disabled($loop->first)>← Anterior</button>
                            <button type="button" data-clear class="text-xs whitespace-nowrap text-slate-400 hover:text-rose-600"><span class="sm:hidden">Borrar</span><span class="hidden sm:inline">Borrar respuesta</span></button>
                            @if ($loop->last)
                                <button type="button" data-open-submit class="btn btn-primary whitespace-nowrap">Revisar y entregar</button>
                            @else
                                <button type="button" data-next class="btn btn-primary whitespace-nowrap">Siguiente →</button>
                            @endif
                        </div>
                    </section>
                @endforeach

                <noscript>
                    <button class="btn btn-accent mt-6 w-full py-3">Entregar simulacro</button>
                </noscript>
            </form>

            {{-- Navegación entre preguntas --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="card p-5">
                    <h2 class="text-sm font-bold text-navy-900">Preguntas</h2>
                    <div class="mt-3 grid grid-cols-8 gap-1.5 sm:grid-cols-10 lg:grid-cols-5" data-nav>
                        @foreach ($items as $item)
                            <button type="button" data-goto="{{ $item->id }}"
                                    class="nav-cell relative flex aspect-square items-center justify-center rounded-lg text-xs font-semibold ring-1 ring-inset transition"
                                    aria-label="Ir a la pregunta {{ $item->position }}">
                                {{ $item->position }}
                            </button>
                        @endforeach
                    </div>
                    <ul class="mt-4 space-y-1.5 text-xs text-slate-500">
                        <li class="flex items-center gap-2"><span class="size-3 rounded bg-turq-500"></span> Respondida</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded bg-white ring-1 ring-slate-300"></span> Pendiente</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded bg-amber-400"></span> Marcada para revisar</li>
                        <li class="flex items-center gap-2"><span class="size-3 rounded ring-2 ring-navy-900"></span> Actual</li>
                    </ul>
                </div>
                <p class="mt-3 px-1 text-xs text-slate-400">
                    Las respuestas correctas se muestran al terminar. Al acabarse el tiempo, el simulacro se entrega solo.
                </p>
            </aside>
        </div>

        {{-- Confirmación de entrega --}}
        <dialog data-submit-dialog class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl p-0 shadow-2xl backdrop:bg-navy-950/60">
            <div class="p-6">
                <h2 class="text-lg font-bold text-navy-900">¿Entregar el simulacro?</h2>
                <dl class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-turq-50 p-3"><dt class="text-xs text-turq-800">Respondidas</dt><dd class="text-2xl font-extrabold text-turq-700" data-summary-answered>0</dd></div>
                    <div class="rounded-xl bg-slate-100 p-3"><dt class="text-xs text-slate-600">Sin responder</dt><dd class="text-2xl font-extrabold text-slate-700" data-summary-pending>0</dd></div>
                    <div class="rounded-xl bg-amber-50 p-3"><dt class="text-xs text-amber-800">Marcadas</dt><dd class="text-2xl font-extrabold text-amber-600" data-summary-flagged>0</dd></div>
                </dl>
                <p class="mt-4 text-sm text-slate-500" data-summary-hint>Después de entregar no podrás cambiar tus respuestas.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" data-close-submit class="btn btn-ghost">Seguir respondiendo</button>
                    <button type="submit" form="simulation-form" class="btn btn-accent">Sí, entregar</button>
                </div>
            </div>
        </dialog>

        {{-- Aviso de tiempo agotado --}}
        <div data-expired-overlay class="fixed inset-0 z-50 hidden items-center justify-center bg-navy-950/70 p-4">
            <div class="card max-w-sm p-6 text-center">
                <p class="text-lg font-bold text-navy-900">Se acabó el tiempo</p>
                <p class="mt-2 text-sm text-slate-500">Estamos entregando tu simulacro…</p>
            </div>
        </div>
    </div>
</x-layouts.app>
