<x-layouts.admin title="Áreas y temas" heading="Áreas y temas">
    <x-slot:actions>
        <a href="{{ route('admin.topics.create') }}" class="btn btn-secondary">+ Tema</a>
        <a href="{{ route('admin.areas.create') }}" class="btn btn-primary">+ Área</a>
    </x-slot:actions>

    <p class="-mt-4 mb-6 max-w-3xl text-sm text-slate-500">
        Organización de trabajo inicial. Contrástala con el temario oficial vigente del SERUMS para Psicología antes de cargar contenido definitivo.
    </p>

    <div class="space-y-4">
        @forelse ($areas as $area)
            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-navy-50 text-xs font-bold text-navy-700">{{ $area->sort_order }}</span>
                        <div>
                            <h2 class="font-bold text-navy-900">{{ $area->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $area->questions_count }} preguntas · {{ $area->rootTopics->count() }} temas</p>
                        </div>
                        @unless ($area->is_active)
                            <x-badge>Inactiva</x-badge>
                        @endunless
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.topics.create', ['area' => $area->id]) }}" class="btn btn-ghost btn-sm">+ Tema</a>
                        <a href="{{ route('admin.areas.edit', $area) }}" class="btn btn-secondary btn-sm">Editar</a>
                        <form method="POST" action="{{ route('admin.areas.destroy', $area) }}" data-confirm="¿Eliminar el área «{{ $area->name }}»?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    </div>
                </div>

                @if ($area->rootTopics->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($area->rootTopics as $topic)
                            <li class="px-5 py-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-slate-800">{{ $topic->name }} <span class="text-xs font-normal text-slate-400">· {{ $topic->questions_count }} preg.</span></p>
                                    <div class="flex gap-1">
                                        <a href="{{ route('admin.topics.create', ['area' => $area->id, 'parent' => $topic->id]) }}" class="btn btn-ghost btn-sm">+ Subtema</a>
                                        <a href="{{ route('admin.topics.edit', $topic) }}" class="btn btn-ghost btn-sm">Editar</a>
                                        <form method="POST" action="{{ route('admin.topics.destroy', $topic) }}" data-confirm="¿Eliminar el tema «{{ $topic->name }}»?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm text-rose-600">Eliminar</button>
                                        </form>
                                    </div>
                                </div>
                                @if ($topic->children->isNotEmpty())
                                    <ul class="mt-2 ml-4 space-y-1 border-l-2 border-turq-100 pl-4">
                                        @foreach ($topic->children as $sub)
                                            <li class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600">
                                                <span>{{ $sub->name }} <span class="text-xs text-slate-400">· {{ $sub->questions_count }} preg.</span></span>
                                                <span class="flex gap-1">
                                                    <a href="{{ route('admin.topics.edit', $sub) }}" class="btn btn-ghost btn-sm">Editar</a>
                                                    <form method="POST" action="{{ route('admin.topics.destroy', $sub) }}" data-confirm="¿Eliminar el subtema «{{ $sub->name }}»?">
                                                        @csrf @method('DELETE')
                                                        <button class="btn btn-ghost btn-sm text-rose-600">Eliminar</button>
                                                    </form>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @empty
            <div class="card p-10 text-center text-slate-500">No hay áreas. Ejecuta <code>php artisan db:seed</code> o crea la primera.</div>
        @endforelse
    </div>
</x-layouts.admin>
