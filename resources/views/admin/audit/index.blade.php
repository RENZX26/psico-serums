<x-layouts.admin title="Auditoría" heading="Historial de auditoría">
    <form method="GET" class="mb-6 flex gap-3" data-autosubmit>
        <select name="action" class="input w-auto" aria-label="Acción">
            <option value="">Todas las acciones</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Usuario</th>
                    <th>Acción</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-xs whitespace-nowrap text-slate-500">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td class="text-xs">{{ $log->user?->name ?? 'Sistema' }}<br><span class="text-slate-400">{{ $log->ip_address }}</span></td>
                        <td><code class="text-xs">{{ $log->action }}</code></td>
                        <td class="max-w-md text-xs">
                            @if ($log->description)<p>{{ $log->description }}</p>@endif
                            @if ($log->changes)
                                <details class="mt-1">
                                    <summary class="cursor-pointer text-turq-700">Ver cambios</summary>
                                    <pre class="mt-1 overflow-x-auto rounded bg-slate-50 p-2 text-[11px] whitespace-pre-wrap">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-slate-500">Sin registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $logs->links() }}</div>
</x-layouts.admin>
