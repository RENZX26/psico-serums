<x-layouts.admin title="Importar preguntas" heading="Importar preguntas desde CSV">
    <x-slot:actions>
        <a href="{{ route('admin.import.template') }}" class="btn btn-secondary">Descargar plantilla</a>
    </x-slot:actions>

    @if (! $report)
        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('admin.import.preview') }}" enctype="multipart/form-data" class="card space-y-5 p-6 lg:col-span-2">
                @csrf
                <div>
                    <label for="file" class="label">Archivo CSV</label>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required
                           class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-navy-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-800">
                    <x-input-error field="file" />
                </div>
                <p class="text-sm text-slate-500">Primero se valida todo el archivo y verás un reporte. Nada se guarda hasta que confirmes.</p>
                <button class="btn btn-primary">Validar archivo</button>
            </form>

            <aside class="card p-6 text-sm text-slate-600">
                <h2 class="font-bold text-navy-900">Formato</h2>
                <ul class="mt-3 list-disc space-y-1.5 pl-5">
                    <li>Desde Excel: <em>Archivo → Guardar como → CSV UTF-8</em>. Se acepta separador <code>;</code> o <code>,</code>.</li>
                    <li>Columnas obligatorias: <code>area, tema, dificultad, enunciado, a, b, correcta, explicacion</code>.</li>
                    <li>Opcionales: <code>subtema, c, d, e, fuente, procedencia</code>.</li>
                    <li>El <strong>área</strong> debe existir. Los temas, subtemas y fuentes que no existan se crearán.</li>
                    <li><strong>dificultad</strong>: básico, intermedio o avanzado. <strong>correcta</strong>: la letra (A–E).</li>
                    <li>Las preguntas entran como <em>En revisión</em> y <em>No publicadas</em>, y se marcan «Sin verificar».</li>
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
                        {{ $rowCount }} {{ $rowCount === 1 ? 'fila' : 'filas' }} leídas ·
                        <span class="{{ $errorCount ? 'text-rose-600' : 'text-emerald-600' }}">{{ $errorCount }} con errores</span> ·
                        <span class="{{ $warningCount ? 'text-amber-600' : 'text-slate-500' }}">{{ $warningCount }} con advertencias</span>
                    </p>
                </div>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.import.cancel') }}">
                        @csrf
                        <button class="btn btn-ghost">{{ $errorCount ? 'Subir otro archivo' : 'Cancelar' }}</button>
                    </form>
                    @if (! $errorCount && $rowCount)
                        <form method="POST" action="{{ route('admin.import.confirm') }}">
                            @csrf
                            <button class="btn btn-accent">Importar {{ $rowCount }} preguntas</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($errorCount)
                <p class="mt-4 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">Corrige los errores en el archivo y vuelve a subirlo. No se importó nada.</p>
            @endif

            @if ($report['new_topics'] || $report['new_sources'])
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @if ($report['new_topics'])
                        <div class="rounded-lg bg-sky-50 p-3 text-sm text-sky-900">
                            <p class="font-semibold">Se crearán {{ count($report['new_topics']) }} temas o subtemas:</p>
                            <ul class="mt-1 list-disc pl-5 text-xs">@foreach ($report['new_topics'] as $t)<li>{{ $t }}</li>@endforeach</ul>
                        </div>
                    @endif
                    @if ($report['new_sources'])
                        <div class="rounded-lg bg-sky-50 p-3 text-sm text-sky-900">
                            <p class="font-semibold">Se crearán {{ count($report['new_sources']) }} fuentes:</p>
                            <ul class="mt-1 list-disc pl-5 text-xs">@foreach ($report['new_sources'] as $s)<li>{{ $s }}</li>@endforeach</ul>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        @if ($errorCount || $warningCount)
            <div class="table-wrap mt-6">
                <table class="table">
                    <thead><tr><th class="w-20">Fila</th><th>Detalle</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['errors'] as $line => $messages)
                            <tr>
                                <td class="font-mono text-xs">{{ $line ?: '—' }}</td>
                                <td>@foreach ($messages as $m)<p class="text-rose-700">✗ {{ $m }}</p>@endforeach</td>
                            </tr>
                        @endforeach
                        @foreach ($report['warnings'] as $line => $messages)
                            <tr>
                                <td class="font-mono text-xs">{{ $line }}</td>
                                <td>@foreach ($messages as $m)<p class="text-amber-700">⚠ {{ $m }}</p>@endforeach</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (! $errorCount && $rowCount)
            <h2 class="mt-8 mb-3 font-bold text-navy-900">Vista previa</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Fila</th><th>Enunciado</th><th>Tema</th><th>Clave</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (array_slice($report['rows'], 0, 50) as $row)
                            <tr>
                                <td class="font-mono text-xs">{{ $row['line'] }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row['statement'], 120) }}</td>
                                <td class="text-xs">{{ $row['tema'] }}{{ $row['subtema'] ? ' › '.$row['subtema'] : '' }}</td>
                                <td class="font-bold">{{ $row['correct'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rowCount > 50)
                <p class="mt-2 text-xs text-slate-500">Mostrando las primeras 50 de {{ $rowCount }} filas.</p>
            @endif
        @endif
    @endif
</x-layouts.admin>
