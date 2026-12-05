<x-layouts.admin title="Vales" heading="Para ella 💗">
    @include('admin.love._nav')

    @php $r = $editing ?? new \App\Models\Reward(['emoji' => '🎁', 'is_active' => true, 'sort_order' => ($rewards->max('sort_order') ?? 0) + 1]); @endphp

    <p class="mb-6 max-w-3xl text-sm text-slate-500">
        Vales que ella gana al conseguir un logro de estudio. Cuando canjea uno lo verás en «Cómo va ella» para cumplirlo. Promete solo lo que puedas cumplir 😉
    </p>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="grid gap-4 sm:grid-cols-2">
            @forelse ($rewards as $reward)
                <div @class(['rounded-2xl border-2 border-dashed border-amber-300 bg-amber-50 p-5', 'opacity-60' => ! $reward->is_active])>
                    <div class="flex items-start gap-3">
                        <span class="text-3xl">{{ $reward->emoji }}</span>
                        <div>
                            <p class="font-bold text-navy-900">{{ $reward->title }}</p>
                            @if ($reward->description)<p class="text-sm text-slate-600">{{ $reward->description }}</p>@endif
                            <p class="mt-2 text-xs text-slate-500">Se gana con: {{ \App\Support\Milestones::label($reward->unlock_milestone) }} · canjeado {{ $reward->redemptions_count }} {{ $reward->redemptions_count === 1 ? 'vez' : 'veces' }}</p>
                        </div>
                    </div>
                    <div class="mt-3 flex gap-1">
                        <a href="{{ route('admin.love.rewards', ['editar' => $reward->id]) }}" class="btn btn-ghost btn-sm">Editar</a>
                        <form method="POST" action="{{ route('admin.love.rewards.destroy', $reward) }}" data-confirm="¿Eliminar este vale?">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-rose-600">Eliminar</button></form>
                    </div>
                </div>
            @empty
                <div class="card p-8 text-center text-sm text-slate-500 sm:col-span-2">Aún no hay vales.</div>
            @endforelse
        </section>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <form method="POST" action="{{ $r->exists ? route('admin.love.rewards.update', $r) : route('admin.love.rewards.store') }}" class="card space-y-4 p-5">
                @csrf
                @if ($r->exists) @method('PUT') @endif
                <h2 class="font-bold text-navy-900">{{ $r->exists ? 'Editar vale' : 'Nuevo vale 🎁' }}</h2>
                <div class="grid grid-cols-[4rem_1fr] gap-3">
                    <div>
                        <label for="emoji" class="label">Emoji</label>
                        <input id="emoji" name="emoji" value="{{ old('emoji', $r->emoji) }}" class="input text-center text-xl" maxlength="16">
                    </div>
                    <div>
                        <label for="title" class="label">Vale por…</label>
                        <input id="title" name="title" value="{{ old('title', $r->title) }}" required class="input" placeholder="Una cena donde tú elijas">
                        <x-input-error field="title" />
                    </div>
                </div>
                <div>
                    <label for="description" class="label">Detalle <span class="font-normal text-slate-400">(opcional)</span></label>
                    <textarea id="description" name="description" rows="2" class="input">{{ old('description', $r->description) }}</textarea>
                </div>
                <div>
                    <label for="unlock_milestone" class="label">Se gana al lograr</label>
                    <select id="unlock_milestone" name="unlock_milestone" class="input" required>
                        @foreach ($milestones as $key => $label)
                            <option value="{{ $key }}" @selected(old('unlock_milestone', $r->unlock_milestone) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort_order" class="label">Orden</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $r->sort_order) }}" class="input w-28">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $r->is_active ?? true)) class="size-4 rounded border-slate-300 text-rose-500"> Visible para ella
                </label>
                <div class="flex gap-2">
                    <button class="btn flex-1 bg-rose-500 text-white hover:bg-rose-600">Guardar</button>
                    @if ($r->exists)<a href="{{ route('admin.love.rewards') }}" class="btn btn-ghost">Cancelar</a>@endif
                </div>
            </form>
        </aside>
    </div>
</x-layouts.admin>
