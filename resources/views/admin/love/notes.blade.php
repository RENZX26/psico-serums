<x-layouts.admin title="Notas de amor" heading="Para ella 💗">
    @include('admin.love._nav')

    @php
        $n = $editing ?? new \App\Models\LoveNote(['trigger' => $trigger && isset(\App\Models\LoveNote::TRIGGERS[$trigger]) ? $trigger : 'bienvenida', 'is_active' => true]);
        $months = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    @endphp

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section>
            <div class="mb-4 flex flex-wrap gap-1 text-xs">
                <a href="{{ route('admin.love.notes') }}" @class(['badge', 'bg-navy-900 text-white ring-navy-900' => ! $trigger, 'bg-white text-slate-600 ring-slate-200' => $trigger])>Todas</a>
                @foreach (\App\Models\LoveNote::TRIGGERS as $key => [$label])
                    <a href="{{ route('admin.love.notes', ['tipo' => $key]) }}" @class(['badge', 'bg-rose-500 text-white ring-rose-500' => $trigger === $key, 'bg-white text-slate-600 ring-slate-200' => $trigger !== $key])>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
                @endforeach
            </div>

            <div class="space-y-3">
                @forelse ($notes as $note)
                    <div @class(['card p-4', 'opacity-60' => ! $note->is_active])>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                            <span><strong class="text-rose-600">{{ $note->triggerLabel() }}</strong>
                                @if ($note->trigger === 'fecha') · {{ $note->day }} de {{ $months[$note->month - 1] ?? '' }} @endif
                                · vista {{ $note->views_count }} {{ $note->views_count === 1 ? 'vez' : 'veces' }}
                                @unless ($note->is_active) · desactivada @endunless
                            </span>
                            <span class="flex gap-1">
                                <a href="{{ route('admin.love.notes', ['tipo' => $trigger, 'editar' => $note->id]) }}" class="btn btn-ghost btn-sm">Editar</a>
                                <form method="POST" action="{{ route('admin.love.notes.destroy', $note) }}" data-confirm="¿Eliminar esta nota?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-rose-600">Eliminar</button></form>
                            </span>
                        </div>
                        <p class="font-hand mt-2 text-xl leading-snug whitespace-pre-line text-slate-800">{{ $note->message }}</p>
                    </div>
                @empty
                    <div class="card p-8 text-center text-sm text-slate-500">No hay notas de este tipo. Escribe la primera →</div>
                @endforelse
            </div>
        </section>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <form method="POST" action="{{ $n->exists ? route('admin.love.notes.update', $n) : route('admin.love.notes.store') }}" class="card space-y-4 p-5">
                @csrf
                @if ($n->exists) @method('PUT') @endif
                <h2 class="font-bold text-navy-900">{{ $n->exists ? 'Editar nota' : 'Nueva nota 💌' }}</h2>
                <div>
                    <label for="trigger" class="label">¿Cuándo aparece?</label>
                    <select id="trigger" name="trigger" class="input" data-note-trigger>
                        @foreach (\App\Models\LoveNote::TRIGGERS as $key => [$label, $help])
                            <option value="{{ $key }}" @selected(old('trigger', $n->trigger) === $key) title="{{ $help }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="help">{{ \App\Models\LoveNote::TRIGGERS[old('trigger', $n->trigger)][1] ?? '' }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3" data-date-fields>
                    <div>
                        <label for="day" class="label">Día</label>
                        <input id="day" name="day" type="number" min="1" max="31" value="{{ old('day', $n->day) }}" class="input">
                    </div>
                    <div>
                        <label for="month" class="label">Mes</label>
                        <select id="month" name="month" class="input">
                            <option value="">—</option>
                            @foreach ($months as $i => $m)
                                <option value="{{ $i + 1 }}" @selected((int) old('month', $n->month) === $i + 1)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-input-error field="day" class="col-span-2" />
                    <x-input-error field="month" class="col-span-2" />
                </div>
                <div>
                    <label for="message" class="label">Mensaje</label>
                    <textarea id="message" name="message" rows="5" required class="input" placeholder="Escríbele lo que le dirías si estuvieras ahí…">{{ old('message', $n->message) }}</textarea>
                    <p class="help">Se firma automáticamente con tu firma.</p>
                    <x-input-error field="message" />
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $n->is_active ?? true)) class="size-4 rounded border-slate-300 text-rose-500"> Activa
                </label>
                <div class="flex gap-2">
                    <button class="btn flex-1 bg-rose-500 text-white hover:bg-rose-600">Guardar</button>
                    @if ($n->exists)<a href="{{ route('admin.love.notes', ['tipo' => $trigger]) }}" class="btn btn-ghost">Cancelar</a>@endif
                </div>
            </form>
        </aside>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sel = document.querySelector('[data-note-trigger]');
            const dates = document.querySelector('[data-date-fields]');
            const sync = () => dates.classList.toggle('hidden', sel.value !== 'fecha');
            sel.addEventListener('change', sync); sync();
        });
    </script>
</x-layouts.admin>
