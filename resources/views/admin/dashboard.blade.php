<x-layouts.admin title="Resumen" heading="Resumen">
    <x-slot:actions>
        <a href="{{ route('admin.import.index') }}" class="btn btn-secondary">Importar CSV</a>
        <a href="{{ route('admin.questions.create') }}" class="btn btn-primary">+ Nueva pregunta</a>
    </x-slot:actions>

    @php $cheersWaiting = \App\Models\CheerMessage::whereNull('replied_at')->count(); @endphp
    @if ($cheersWaiting)
        <a href="{{ route('admin.love.together') }}" class="mb-6 flex items-center justify-between gap-4 rounded-2xl bg-rose-50 p-4 ring-1 ring-rose-200 hover:bg-rose-100">
            <span class="text-sm font-medium text-rose-800">💗 Ella te pidió ánimos {{ $cheersWaiting === 1 ? 'una vez' : $cheersWaiting.' veces' }} y está esperando tu respuesta.</span>
            <span class="text-sm font-semibold text-rose-700">Responder →</span>
        </a>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Preguntas', $stats['questions'], route('admin.questions.index')],
            ['Publicadas', $stats['published'], route('admin.questions.index', ['publication' => 'publicada'])],
            ['En revisión', $stats['in_review'], route('admin.questions.index', ['editorial' => 'en_revision'])],
            ['Borradores', $stats['drafts'], route('admin.questions.index', ['editorial' => 'borrador'])],
        ] as [$label, $value, $url])
            <a href="{{ $url }}" class="card p-5 transition hover:ring-turq-300">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $label }}</p>
                <p class="mt-2 num text-3xl font-medium text-navy-900">{{ number_format($value) }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Estudiantes</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ number_format($stats['students']) }}</p>
            <p class="text-xs text-slate-500">{{ $stats['active_week'] }} activos en 7 días</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Respuestas (7 días)</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ number_format($stats['answers_week']) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Con explicación</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $stats['with_explanation_pct'] }} %</p>
            <x-progress :value="$stats['with_explanation_pct']" class="mt-3" />
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Con fuente</p>
            <p class="mt-2 num text-3xl font-medium text-navy-900">{{ $stats['with_source_pct'] }} %</p>
            <x-progress :value="$stats['with_source_pct']" class="mt-3" />
        </div>
    </div>

    @if ($areaPerformance->isNotEmpty())
        <section class="card mt-6 p-6">
            <h2 class="text-lg font-bold text-navy-900">Rendimiento de los estudiantes por área</h2>
            <p class="text-xs text-slate-500">Últimos 30 días, de menor a mayor porcentaje de aciertos. Útil para decidir qué contenido reforzar o revisar.</p>
            <div class="mt-4 grid gap-x-8 gap-y-3 md:grid-cols-2">
                @foreach ($areaPerformance as $row)
                    <div>
                        <div class="mb-1 flex justify-between gap-3 text-sm">
                            <span class="text-slate-700">{{ $row->name }}</span>
                            <span class="text-xs text-slate-500"><strong class="text-slate-800">{{ $row->accuracy }} %</strong> · {{ $row->answered }} resp. · {{ $row->students }} est.</span>
                        </div>
                        <x-progress :value="$row->accuracy" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <h2 class="text-lg font-bold text-navy-900">Preguntas con más fallos</h2>
            <p class="text-xs text-slate-500">Con al menos 5 respuestas. Un porcentaje de error muy alto puede indicar un problema de redacción o de clave.</p>
            @forelse ($hardest as $q)
                @php $pct = $q->answers_count ? round($q->wrong_count * 100 / $q->answers_count) : 0; @endphp
                <a href="{{ route('admin.questions.show', $q) }}" class="mt-4 block text-sm hover:text-turq-700">
                    <div class="flex justify-between gap-3">
                        <span class="line-clamp-1">{{ $q->shortStatement(80) }}</span>
                        <span class="shrink-0 font-semibold text-rose-600">{{ $pct }} % error</span>
                    </div>
                </a>
            @empty
                <p class="mt-4 text-sm text-slate-500">Aún no hay suficientes respuestas.</p>
            @endforelse
        </section>

        <section class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-navy-900">Actividad administrativa</h2>
                <a href="{{ route('admin.audit') }}" class="text-xs font-medium text-turq-700 hover:underline">Ver todo</a>
            </div>
            @forelse ($recentLogs as $log)
                <div class="mt-4 text-sm">
                    <p><span class="font-medium text-navy-900">{{ $log->user?->name ?? 'Sistema' }}</span> · <code class="text-xs text-slate-500">{{ $log->action }}</code></p>
                    @if ($log->description)<p class="line-clamp-1 text-slate-500">{{ $log->description }}</p>@endif
                    <p class="text-xs text-slate-400">{{ $log->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="mt-4 text-sm text-slate-500">Sin actividad registrada.</p>
            @endforelse
        </section>
    </div>
</x-layouts.admin>
