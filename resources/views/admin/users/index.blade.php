<x-layouts.admin title="Usuarios" heading="Usuarios">
    <form method="GET" class="mb-6 flex flex-wrap gap-3" data-autosubmit>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nombre o correo" class="input max-w-xs" aria-label="Buscar">
        <select name="role" class="input w-auto" aria-label="Rol">
            <option value="">Todos los roles</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(($filters['role'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-secondary">Buscar</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th class="hidden md:table-cell">Actividad</th>
                    <th>Rol y estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <p class="font-medium text-navy-900">{{ $u->name }}</p>
                            <p class="text-xs text-slate-500">{{ $u->email }}</p>
                            @unless ($u->is_active)
                                <x-badge color="bg-rose-50 text-rose-700 ring-rose-200" class="mt-1">Suspendida</x-badge>
                            @endunless
                        </td>
                        <td class="hidden text-xs text-slate-500 md:table-cell">
                            {{ $u->answers_count }} respuestas<br>
                            Registro: {{ $u->created_at->format('d/m/Y') }}<br>
                            Última actividad: {{ $u->last_active_at?->diffForHumans() ?? '—' }}
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                @csrf @method('PUT')
                                <select name="role" class="input w-auto py-1.5 text-xs" aria-label="Rol de {{ $u->name }}">
                                    @foreach ($roles as $value => $label)
                                        <option value="{{ $value }}" @selected($u->role->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select name="is_active" class="input w-auto py-1.5 text-xs" aria-label="Estado de {{ $u->name }}">
                                    <option value="1" @selected($u->is_active)>Activa</option>
                                    <option value="0" @selected(! $u->is_active)>Suspendida</option>
                                </select>
                                <button class="btn btn-secondary btn-sm">Guardar</button>
                            </form>
                            <details class="mt-2 text-xs">
                                <summary class="cursor-pointer text-slate-500 hover:text-navy-900">Cambiar contraseña</summary>
                                <form method="POST" action="{{ route('admin.users.password', $u) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                    @csrf @method('PUT')
                                    <input type="text" name="password" required minlength="8" autocomplete="off" class="input w-48 py-1.5 text-xs" placeholder="Contraseña nueva" aria-label="Contraseña nueva para {{ $u->name }}">
                                    <button class="btn btn-secondary btn-sm">Guardar contraseña</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-10 text-center text-slate-500">No se encontraron usuarios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
</x-layouts.admin>
