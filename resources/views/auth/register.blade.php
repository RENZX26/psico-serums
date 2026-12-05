<x-layouts.guest title="Crear cuenta" heading="Crea tu cuenta" subheading="Tu espacio para prepararte, paso a paso.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="label">Nombre completo</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                   @class(['input', 'input-error' => $errors->has('name')])>
            <x-input-error field="name" />
        </div>

        <div>
            <label for="email" class="label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                   @class(['input', 'input-error' => $errors->has('email')])>
            <x-input-error field="email" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="label">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       @class(['input', 'input-error' => $errors->has('password')])>
            </div>
            <div>
                <label for="password_confirmation" class="label">Repite la contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
        </div>
        <p class="help -mt-3">Mínimo 8 caracteres, con letras y números.</p>
        <x-input-error field="password" class="-mt-3" />

        <label class="flex items-start gap-2 text-sm text-slate-600">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 size-4 rounded border-slate-300 text-turq-600 focus:ring-turq-500">
            <span>Acepto los términos de uso y la política de privacidad. Solo usaremos tus datos para tu cuenta y tu progreso.</span>
        </label>
        <x-input-error field="terms" class="-mt-3" />

        <button class="btn btn-primary w-full py-3">Crear cuenta</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        ¿Ya tienes cuenta? <a href="{{ route('login') }}" class="font-semibold text-turq-700 hover:underline">Ingresa</a>
    </p>
</x-layouts.guest>
