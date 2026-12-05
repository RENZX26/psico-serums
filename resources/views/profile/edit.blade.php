<x-layouts.app title="Mi perfil">
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Mi perfil</h1>
            <p class="mt-1 text-slate-500">Cuenta: {{ $user->role->label() }}</p>
        </div>

        <section class="card p-6">
            <h2 class="text-lg font-bold text-navy-900">Datos y preferencias de estudio</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')
                <div>
                    <label for="name" class="label">Nombre</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input">
                    <x-input-error field="name" />
                </div>
                <div>
                    <label for="email" class="label">Correo</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input">
                    <x-input-error field="email" />
                </div>
                <div>
                    <label for="weekly_goal" class="label">Meta semanal de preguntas</label>
                    <input id="weekly_goal" name="weekly_goal" type="number" min="5" max="2000" value="{{ old('weekly_goal', $user->weekly_goal) }}" required class="input w-40">
                    <p class="help">Cuántas preguntas quieres resolver cada semana (de lunes a domingo).</p>
                    <x-input-error field="weekly_goal" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="exam_date" class="label">Fecha en que rendirás el examen <span class="font-normal text-slate-400">(opcional)</span></label>
                        <input id="exam_date" name="exam_date" type="date" value="{{ old('exam_date', $user->exam_date?->format('Y-m-d')) }}" class="input">
                        <p class="help">Con ella calculamos el ritmo para cubrir el banco a tiempo.</p>
                        <x-input-error field="exam_date" />
                    </div>
                    <div>
                        <label for="study_days" class="label">Días de estudio por semana</label>
                        <select id="study_days" name="study_days" class="input">
                            @foreach (range(1, 7) as $d)
                                <option value="{{ $d }}" @selected((int) old('study_days', $user->study_days ?? 5) === $d)>{{ $d }} {{ $d === 1 ? 'día' : 'días' }}</option>
                            @endforeach
                        </select>
                        <x-input-error field="study_days" />
                    </div>
                </div>
                <button class="btn btn-primary">Guardar</button>
            </form>
        </section>

        <section class="card p-6">
            <h2 class="text-lg font-bold text-navy-900">Cambiar contraseña</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-5">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="label">Contraseña actual</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
                    <x-input-error field="current_password" bag="password" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">Nueva contraseña</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Repítela</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                </div>
                <x-input-error field="password" bag="password" />
                <button class="btn btn-secondary">Actualizar contraseña</button>
            </form>
        </section>
    </div>
</x-layouts.app>
