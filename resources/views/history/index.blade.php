<x-layouts.app title="Historial">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Historial de respuestas</h1>
            <p class="mt-1 text-slate-500">Cada respuesta guarda la pregunta tal como la viste en ese momento.</p>
        </div>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-3" data-autosubmit>
        <select name="result" class="input w-auto" aria-label="Resultado">
            <option value="">Todos los resultados</option>
            <option value="correcta" @selected(($filters['result'] ?? null) === 'correcta')>Correctas</option>
            <option value="incorrecta" @selected(($filters['result'] ?? null) === 'incorrecta')>Incorrectas</option>
        </select>
        <select name="area" class="input w-auto" aria-label="Área">
            <option value="">Todas las áreas</option>
            @foreach ($areas as $area)
                <option value="{{ $area->id }}" @selected(($filters['area'] ?? null) == $area->id)>{{ $area->name }}</option>
            @endforeach
        </select>
        <noscript><button class="btn btn-secondary">Filtrar</button></noscript>
    </form>

    @if ($answers->isEmpty())
        <div class="card mt-6 p-10 text-center">
            <p class="font-medium text-navy-900">Todavía no hay respuestas aquí.</p>
            <a href="{{ route('practice.start') }}" class="btn btn-primary mt-4">Resolver una pregunta</a>
        </div>
    @else
        <div class="table-wrap mt-6">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-10"><span class="sr-only">Resultado</span></th>
                        <th>Pregunta</th>
                        <th class="hidden md:table-cell">Área</th>
                        <th class="hidden sm:table-cell">Intento</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($answers as $answer)
                        <tr>
                            <td>
                                <span @class([
                                    'flex size-6 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-emerald-100 text-emerald-700' => $answer->is_correct,
                                    'bg-rose-100 text-rose-700' => ! $answer->is_correct,
                                ])>{{ $answer->is_correct ? '✓' : '✗' }}</span>
                            </td>
                            <td>
                                <a href="{{ route('practice.result', $answer) }}" class="font-medium text-navy-900 hover:text-turq-700">
                                    {{ \Illuminate\Support\Str::limit($answer->question_snapshot['statement'] ?? '', 110) }}
                                </a>
                                <p class="mt-0.5 text-xs text-slate-500">Elegiste {{ $answer->selected_label }}</p>
                            </td>
                            <td class="hidden text-xs md:table-cell">{{ $answer->question_snapshot['area'] ?? '' }}</td>
                            <td class="hidden text-xs sm:table-cell">
                                {{ $answer->isFirstAttempt() ? 'Nueva' : 'Repaso #'.$answer->attempt_number }}
                                @if ($answer->mode === 'simulacro')<span class="block text-turq-700">En simulacro</span>@endif
                            </td>
                            <td class="text-xs whitespace-nowrap text-slate-500">{{ $answer->created_at->translatedFormat('j M, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $answers->links() }}</div>
    @endif
</x-layouts.app>
