<x-layouts.guest title="Nueva contraseña" heading="Crea una nueva contraseña">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="username" class="input">
            <x-input-error field="email" />
        </div>
        <div>
            <label for="password" class="label">Nueva contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
            <p class="help">Mínimo 8 caracteres, con letras y números.</p>
            <x-input-error field="password" />
        </div>
        <div>
            <label for="password_confirmation" class="label">Repite la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>

        <button class="btn btn-primary w-full py-3">Guardar contraseña</button>
    </form>
</x-layouts.guest>
