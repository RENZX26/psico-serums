<x-layouts.admin title="Fuentes" heading="Fuentes y procedencia">
    <x-slot:actions>
        <a href="{{ route('admin.sources.create') }}" class="btn btn-primary">+ Nueva fuente</a>
    </x-slot:actions>

    <p class="-mt-4 mb-6 max-w-3xl text-sm text-slate-500">
        Registra de dónde viene cada pregunta y sus condiciones de uso. Una pregunta solo puede presentarse como oficial si tiene una fuente que lo compruebe.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Fuente</th>
                    <th>Tipo</th>
                    <th class="hidden md:table-cell">Condiciones de uso</th>
                    <th class="text-right">Preguntas</th>
                    <th><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sources as $source)
                    <tr>
                        <td>
                            <p class="font-medium text-navy-900">{{ $source->title }}</p>
                            <p class="text-xs text-slate-500">{{ collect([$source->author, $source->year])->filter()->implode(' · ') }}</p>
                            @if ($source->url)
                                <a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-turq-700 hover:underline">Enlace ↗</a>
                            @endif
                        </td>
                        <td class="text-xs">{{ $source->type->label() }}</td>
                        <td class="hidden max-w-xs text-xs text-slate-500 md:table-cell">{{ \Illuminate\Support\Str::limit($source->usage_rights ?? '', 90) ?: '—' }}</td>
                        <td class="text-right">{{ $source->questions_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.sources.edit', $source) }}" class="btn btn-ghost btn-sm">Editar</a>
                            @if ($source->questions_count === 0)
                                <form method="POST" action="{{ route('admin.sources.destroy', $source) }}" class="inline" data-confirm="¿Eliminar esta fuente?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm text-rose-600">Eliminar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-slate-500">No hay fuentes registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $sources->links() }}</div>
</x-layouts.admin>
