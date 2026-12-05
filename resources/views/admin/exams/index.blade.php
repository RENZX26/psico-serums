<x-layouts.admin title="Exámenes" heading="Exámenes y convocatorias">
    <x-slot:actions>
        <a href="{{ route('admin.exams.create') }}" class="btn btn-primary">+ Nueva evaluación</a>
    </x-slot:actions>

    <p class="-mt-4 mb-6 max-w-3xl text-sm text-slate-500">
        Registra la procedencia y el estado de verificación de cada evaluación. No presentes una evaluación como oficial sin una fuente que lo compruebe,
        y carga documentos solo cuando tengas autorización.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Evaluación</th>
                    <th class="hidden md:table-cell">Verificación</th>
                    <th class="text-right">Preguntas</th>
                    <th class="hidden text-right sm:table-cell">Intentos</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($exams as $exam)
                    <tr>
                        <td>
                            <a href="{{ route('admin.exams.show', $exam) }}" class="font-medium text-navy-900 hover:text-turq-700">{{ $exam->title }}</a>
                            <p class="text-xs text-slate-500">{{ collect([$exam->year, $exam->call, $exam->document_type->label()])->filter()->implode(' · ') }}</p>
                        </td>
                        <td class="hidden md:table-cell"><x-badge :color="$exam->verification_status->badge()">{{ $exam->verification_status->label() }}</x-badge></td>
                        <td class="text-right text-xs">{{ $exam->published_questions_count }} <span class="text-slate-400">/ {{ $exam->questions_count }}</span></td>
                        <td class="hidden text-right sm:table-cell">{{ $exam->attempts_count }}</td>
                        <td>
                            @if ($exam->is_published)
                                <x-badge color="bg-teal-50 text-teal-700 ring-teal-200">Publicada</x-badge>
                            @else
                                <x-badge>No publicada</x-badge>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-slate-500">Aún no hay evaluaciones registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $exams->links() }}</div>
</x-layouts.admin>
