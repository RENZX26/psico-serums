<x-layouts.admin title="Flashcards" heading="Mazos de flashcards">
    <x-slot:actions>
        <a href="{{ route('admin.flashcards.import') }}" class="btn btn-secondary">Importar CSV</a>
        <a href="{{ route('admin.decks.create') }}" class="btn btn-primary">+ Nuevo mazo</a>
    </x-slot:actions>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Mazo</th>
                    <th class="hidden md:table-cell">Área</th>
                    <th class="text-right">Tarjetas</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($decks as $deck)
                    <tr>
                        <td>
                            <a href="{{ route('admin.decks.show', $deck) }}" class="font-medium text-navy-900 hover:text-turq-700">{{ $deck->title }}</a>
                            @if ($deck->description)<p class="line-clamp-1 text-xs text-slate-500">{{ $deck->description }}</p>@endif
                        </td>
                        <td class="hidden text-xs md:table-cell">{{ $deck->area?->name ?? 'Varias' }}</td>
                        <td class="text-right text-xs">{{ $deck->published_cards_count }} <span class="text-slate-400">/ {{ $deck->cards_count }}</span></td>
                        <td>
                            @if ($deck->is_published)
                                <x-badge color="bg-teal-50 text-teal-700 ring-teal-200">Publicado</x-badge>
                            @else
                                <x-badge>No publicado</x-badge>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-slate-500">Aún no hay mazos. Crea uno o importa tarjetas desde CSV.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $decks->links() }}</div>
</x-layouts.admin>
