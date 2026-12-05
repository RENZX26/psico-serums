<x-layouts.admin :title="$deck->title" :heading="$deck->title">
    <x-slot:actions>
        <a href="{{ route('admin.decks.edit', $deck) }}" class="btn btn-secondary">Editar mazo</a>
        @if ($deck->is_published)
            <form method="POST" action="{{ route('admin.decks.unpublish', $deck) }}">@csrf<button class="btn btn-secondary">Despublicar</button></form>
        @else
            <form method="POST" action="{{ route('admin.decks.publish', $deck) }}">@csrf<button class="btn btn-accent">Publicar mazo</button></form>
        @endif
        <a href="{{ route('admin.decks.cards.create', $deck) }}" class="btn btn-primary">+ Tarjeta</a>
    </x-slot:actions>

    <div class="-mt-4 mb-6 flex flex-wrap items-center gap-3 text-sm text-slate-500">
        @if ($deck->is_published)
            <x-badge color="bg-teal-50 text-teal-700 ring-teal-200">Publicado</x-badge>
        @else
            <x-badge>No publicado</x-badge>
        @endif
        <span>{{ $deck->area?->name ?? 'Varias áreas' }}{{ $deck->topic ? ' › '.$deck->topic->name : '' }}</span>
        @if ($deck->cards()->where('status', \App\Models\Flashcard::UNPUBLISHED)->exists())
            <form method="POST" action="{{ route('admin.decks.publish-cards', $deck) }}" data-confirm="¿Publicar todas las tarjetas no publicadas de este mazo? Hazlo solo si ya las revisaste.">
                @csrf
                <button class="text-sm font-medium text-turq-700 underline">Publicar todas las no publicadas</button>
            </form>
        @endif
    </div>

    <nav class="mb-4 flex flex-wrap gap-1 text-sm">
        @foreach (['' => 'Todas'] + \App\Models\Flashcard::STATUSES as $key => $label)
            <a href="{{ route('admin.decks.show', ['deck' => $deck] + ($key ? ['estado' => $key] : [])) }}"
               @class(['rounded-lg px-3 py-1.5', 'bg-navy-900 text-white' => ($status ?? '') === $key, 'text-slate-600 hover:bg-slate-100' => ($status ?? '') !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Frente / reverso</th>
                    <th class="hidden lg:table-cell">Tema</th>
                    <th>Estado</th>
                    <th><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($cards as $card)
                    <tr>
                        <td class="max-w-lg">
                            <p class="font-medium text-navy-900">{{ $card->shortFront(120) }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($card->back, 140) }}</p>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $card->difficulty->label() }} · {{ $card->reviews_count }} repasos
                                @if ($card->tags) · {{ implode(', ', $card->tags) }} @endif
                                @if ($card->question) · <a href="{{ route('admin.questions.show', $card->question_id) }}" class="text-turq-700 underline">pregunta vinculada</a> @endif
                            </p>
                        </td>
                        <td class="hidden text-xs lg:table-cell">{{ $card->topic?->name ?? '—' }}</td>
                        <td><x-badge :color="$card->statusBadge()">{{ \App\Models\Flashcard::STATUSES[$card->status] }}</x-badge></td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.decks.cards.edit', [$deck, $card]) }}" class="btn btn-ghost btn-sm">Editar</a>
                            @foreach (\App\Models\Flashcard::STATUSES as $value => $label)
                                @continue($value === $card->status)
                                <form method="POST" action="{{ route('admin.decks.cards.status', [$deck, $card]) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $value }}">
                                    <button class="btn btn-ghost btn-sm">{{ ['publicada' => 'Publicar', 'no_publicada' => 'Despublicar', 'archivada' => 'Archivar'][$value] }}</button>
                                </form>
                            @endforeach
                            <form method="POST" action="{{ route('admin.decks.cards.destroy', [$deck, $card]) }}" class="inline" data-confirm="¿Eliminar esta tarjeta? Si tiene repasos se archivará.">
                                @csrf @method('DELETE')
                                <button class="btn btn-ghost btn-sm text-rose-600" aria-label="Eliminar">✕</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-slate-500">Este mazo no tiene tarjetas{{ $status ? ' con ese estado' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $cards->links() }}</div>

    @unless ($deck->cards()->exists())
        <form method="POST" action="{{ route('admin.decks.destroy', $deck) }}" class="mt-6" data-confirm="¿Eliminar este mazo vacío?">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Eliminar mazo</button>
        </form>
    @endunless
</x-layouts.admin>
