<x-layouts.admin title="Cartas" heading="Para ella 💗">
    @include('admin.love._nav')

    @php $l = $editing ?? new \App\Models\Letter(['color' => 'rosa', 'is_active' => true, 'sort_order' => ($letters->max('sort_order') ?? 0) + 1]); @endphp

    <p class="mb-6 max-w-3xl text-sm text-slate-500">
        Cartas «Ábrela cuando…». Sin logro asignado, ella puede abrirla cuando quiera (ideal para «cuando estés cansada», «cuando dudes de ti»).
        Con un logro, queda sellada hasta que lo consiga, y entonces se le avisa con una celebración.
    </p>

    <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
        <section class="grid gap-4 sm:grid-cols-2">
            @forelse ($letters as $letter)
                <article @class(['keep-light flex flex-col rounded-2xl bg-gradient-to-br p-5 ring-1', $letter->colorClasses(), 'opacity-60' => ! $letter->is_active])>
                    <p class="text-xs font-semibold">{{ $letter->isFree() ? '✉️ Puede abrirla cuando quiera' : '🔒 Se abre con: '.\App\Support\Milestones::label($letter->unlock_milestone) }}</p>
                    <h2 class="font-hand mt-2 text-2xl leading-tight">{{ $letter->title }}</h2>
                    <p class="mt-2 line-clamp-3 text-sm opacity-80">{{ $letter->body }}</p>
                    @if ($letter->hasImage())<p class="mt-1 text-xs opacity-70">📷 Con foto o GIF</p>@endif
                    <p class="mt-2 text-xs opacity-70">{{ $opens->has($letter->id) ? 'Ella la abrió '.\Illuminate\Support\Carbon::parse($opens[$letter->id])->diffForHumans() : 'Aún no la abre' }}{{ $letter->is_active ? '' : ' · oculta' }}</p>
                    <div class="mt-auto flex gap-1 pt-3">
                        <a href="{{ route('admin.love.letters', ['editar' => $letter->id]) }}" class="btn btn-sm bg-white/70 hover:bg-white">Editar</a>
                        <form method="POST" action="{{ route('admin.love.letters.destroy', $letter) }}" data-confirm="¿Eliminar esta carta?">@csrf @method('DELETE')<button class="btn btn-sm bg-white/40 hover:bg-white/70">Eliminar</button></form>
                    </div>
                </article>
            @empty
                <div class="card p-8 text-center text-sm text-slate-500 sm:col-span-2">Aún no hay cartas. Escribe la primera →</div>
            @endforelse
        </section>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <form method="POST" action="{{ $l->exists ? route('admin.love.letters.update', $l) : route('admin.love.letters.store') }}" enctype="multipart/form-data" class="card space-y-4 p-5">
                @csrf
                @if ($l->exists) @method('PUT') @endif
                <h2 class="font-bold text-navy-900">{{ $l->exists ? 'Editar carta' : 'Nueva carta ✉️' }}</h2>
                <div>
                    <label for="title" class="label">Título del sobre</label>
                    <input id="title" name="title" value="{{ old('title', $l->title) }}" required class="input" placeholder="Ábrela cuando estés cansada">
                    <x-input-error field="title" />
                </div>
                <div>
                    <label for="unlock_milestone" class="label">¿Cuándo se puede abrir?</label>
                    <select id="unlock_milestone" name="unlock_milestone" class="input">
                        <option value="">Cuando ella quiera</option>
                        @foreach ($milestones as $key => $label)
                            <option value="{{ $key }}" @selected(old('unlock_milestone', $l->unlock_milestone) === $key)>Al lograr: {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="body" class="label">Carta</label>
                    <textarea id="body" name="body" rows="10" required class="input" placeholder="Escribe desde el corazón…">{{ old('body', $l->body) }}</textarea>
                    <p class="help">Empieza con su nombre y termina con tu firma automáticamente.</p>
                    <x-input-error field="body" />
                </div>
                <div>
                    <label for="image" class="label">Foto o GIF <span class="font-normal text-slate-400">(opcional)</span></label>
                    @if ($l->exists && $l->hasImage())
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ route('foryou.letter.image', $l) }}" alt="Imagen actual de la carta" class="size-16 rounded-lg object-cover ring-1 ring-rose-200">
                            <label class="flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="remove_image" value="1" class="size-4 rounded border-slate-300"> Quitar imagen</label>
                        </div>
                    @endif
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="input">
                    <p class="help">JPG, PNG, WEBP o GIF animado, hasta 10 MB. Aparece dentro de la carta.</p>
                    <x-input-error field="image" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="color" class="label">Color del sobre</label>
                        <select id="color" name="color" class="input">
                            @foreach (\App\Models\Letter::COLORS as $key => [$label])
                                <option value="{{ $key }}" @selected(old('color', $l->color) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sort_order" class="label">Orden</label>
                        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $l->sort_order) }}" class="input">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $l->is_active ?? true)) class="size-4 rounded border-slate-300 text-rose-500"> Visible para ella
                </label>
                <div class="flex gap-2">
                    <button class="btn flex-1 bg-rose-500 text-white hover:bg-rose-600">Guardar</button>
                    @if ($l->exists)<a href="{{ route('admin.love.letters') }}" class="btn btn-ghost">Cancelar</a>@endif
                </div>
            </form>
        </aside>
    </div>
</x-layouts.admin>
