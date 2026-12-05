<x-layouts.admin title="Preguntas" heading="Banco de preguntas">
    <x-slot:actions>
        <a href="{{ route('admin.import.index') }}" class="btn btn-secondary">Importar CSV</a>
        <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">+ Nueva pregunta</a>
    </x-slot:actions>

    <div class="mb-4 flex flex-wrap gap-2 text-xs">
        @foreach (\App\Enums\PublicationStatus::cases() as $status)
            <a href="{{ route('admin.questions.index', ['publication' => $status->value]) }}"
               @class(['badge', $status->badge(), 'ring-2!' => ($filters['publication'] ?? null) === $status->value])>
                {{ $status->label() }}: {{ $counts[$status->value] ?? 0 }}
            </a>
        @endforeach
    </div>

    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5" data-autosubmit>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Buscar enunciado o UUID" class="input lg:col-span-2" aria-label="Buscar">
        <select name="area" class="input" aria-label="Área">
            <option value="">Todas las áreas</option>
            @foreach ($areas as $area)
                <option value="{{ $area->id }}" @selected(($filters['area'] ?? null) == $area->id)>{{ $area->name }}</option>
            @endforeach
        </select>
        <select name="editorial" class="input" aria-label="Estado editorial">
            <option value="">Estado editorial</option>
            @foreach (\App\Enums\EditorialStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected(($filters['editorial'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="publication" class="input" aria-label="Publicación">
            <option value="">Publicación</option>
            @foreach (\App\Enums\PublicationStatus::options() as $value => $label)
                <option value="{{ $value }}" @selected(($filters['publication'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($filters)
            <a href="{{ route('admin.questions.index') }}" class="text-sm text-slate-500 hover:text-slate-800 sm:col-span-2 lg:col-span-5">Limpiar filtros</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Pregunta</th>
                    <th class="hidden lg:table-cell">Área / tema</th>
                    <th>Estado</th>
                    <th class="hidden text-right sm:table-cell">Resp.</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($questions as $question)
                    <tr>
                        <td class="max-w-xl">
                            <a href="{{ route('admin.questions.show', $question) }}" class="font-medium text-navy-900 hover:text-turq-700">{{ $question->shortStatement(140) }}</a>
                            <p class="mt-1 text-xs text-slate-500">
                                Clave: <strong>{{ $question->correctAlternative?->label ?? '—' }}</strong>
                                · {{ $question->difficulty->label() }} · v{{ $question->version }}
                            </p>
                        </td>
                        <td class="hidden text-xs lg:table-cell">
                            <p class="font-medium text-slate-700">{{ $question->area->name }}</p>
                            <p class="text-slate-500">{{ $question->topic->name }}</p>
                        </td>
                        <td>
                            <div class="flex flex-col items-start gap-1">
                                <x-badge :color="$question->editorial_status->badge()">{{ $question->editorial_status->label() }}</x-badge>
                                <x-badge :color="$question->publication_status->badge()">{{ $question->publication_status->label() }}</x-badge>
                            </div>
                        </td>
                        <td class="hidden text-right sm:table-cell">{{ $question->answers_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-slate-500">No hay preguntas con estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $questions->links() }}</div>
</x-layouts.admin>
