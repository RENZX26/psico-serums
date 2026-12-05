<x-layouts.admin title="Importar flashcards" heading="Importar flashcards desde CSV">
    <x-slot:actions>
        <a href="{{ route('admin.flashcards.import.template') }}" class="btn btn-secondary">Descargar plantilla</a>
    </x-slot:actions>

    @if (! $report)
        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('admin.flashcards.import.preview') }}" enctype="multipart/form-data" class="card space-y-5 p-6 lg:col-span-2">
                @csrf
                <div>
                    <label for="file" class="label">Archivo CSV</label>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required
                           class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-navy-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                    <x-input-error field="file" />
                </div>
                <p class="text-sm text-slate-500">Primero se valida el archivo y verás un reporte. Nada se guarda hasta que confirmes.</p>
                <button class="btn btn-primary">Validar archivo</button>
            </form>
            <aside class="card p-6 text-sm text-slate-600">
                <h2 class="font-bold text-navy-900">Formato</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5">
                    <li>Excel: <em>Guardar como → CSV UTF-8</em>. Separador <code>;</code> o <code>,</code>.</li>
                    <li>Obligatorias: <code>mazo, area, frente, reverso</code>.</li>
                    <li>Opcionales: <code>tema, dificultad, etiquetas, fuente</code>.</li>
                    <li>Los mazos, temas y fuentes que no existan se crean. El área debe existir.</li>
                    <li>Las tarjetas entran como <em>No publicadas</em>.</li>
                </ul>
            </aside>
        </div>
    @else
        @php
            $errorCount = count($report['errors']);
            $warningCount = count($report['warnings']);
            $rowCount = count($report['rows']);
        @endphp
        <div class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-slate-500">Archivo: <strong class="text-slate-800">{{ $report['filename'] ?? 'CSV' }}</strong></p>
                    <p class="mt-1 text-lg font-bold text-navy-900">
                        {{ $rowCount }} filas ·
                        <span class="{{ $errorCount ? 'text-rose-600' : 'text-emerald-600' }}">{{ $errorCount }} con errores</span> ·
                        <span class="{{ $warningCount ? 'text-amber-600' : 'text-slate-500' }}">{{ $warningCount }} con advertencias</span>
                    </p>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.flashcards.import.cancel') }}">@csrf<button class="btn btn-ghost">{{ $errorCount ? 'Subir otro archivo' : 'Cancelar' }}</button></form>
                    @if (! $errorCount && $rowCount)
                        <form method="POST" action="{{ route('admin.flashcards.import.confirm') }}">@csrf<button class="btn btn-accent">Importar {{ $rowCount }} tarjetas</button></form>
                    @endif
                </div>
            </div>
            @if ($report['new_decks'] || $report['new_topics'])
                <div class="mt-4 rounded-lg bg-sky-50 p-3 text-sm text-sky-900">
                    @if ($report['new_decks'])<p>Mazos nuevos: {{ implode(', ', $report['new_decks']) }}</p>@endif
                    @if ($report['new_topics'])<p>Temas nuevos: {{ implode(', ', $report['new_topics']) }}</p>@endif
                </div>
            @endif
        </div>

        @if ($errorCount || $warningCount)
            <div class="table-wrap mt-6">
                <table class="table">
                    <thead><tr><th class="w-20">Fila</th><th>Detalle</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['errors'] as $line => $messages)
                            <tr><td class="font-mono text-xs">{{ $line ?: '—' }}</td><td>@foreach ($messages as $m)<p class="text-rose-700">✗ {{ $m }}</p>@endforeach</td></tr>
                        @endforeach
                        @foreach ($report['warnings'] as $line => $messages)
                            <tr><td class="font-mono text-xs">{{ $line }}</td><td>@foreach ($messages as $m)<p class="text-amber-700">⚠ {{ $m }}</p>@endforeach</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (! $errorCount && $rowCount)
            <div class="table-wrap mt-6">
                <table class="table">
                    <thead><tr><th>Fila</th><th>Mazo</th><th>Frente</th><th>Reverso</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (array_slice($report['rows'], 0, 50) as $row)
                            <tr>
                                <td class="font-mono text-xs">{{ $row['line'] }}</td>
                                <td class="text-xs">{{ $row['mazo'] }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row['front'], 80) }}</td>
                                <td class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($row['back'], 80) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</x-layouts.admin>
