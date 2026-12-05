<x-layouts.guest title="Ingresar" heading="Bienvenido/a de nuevo" subheading="Ingresa para continuar con tu preparación.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   @class(['input', 'input-error' => $errors->has('email')])>
            <x-input-error field="email" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="label">Contraseña</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-medium text-turq-700 hover:underline">¿La olvidaste?</a>
            </div>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            <x-input-error field="password" />
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-turq-600 focus:ring-turq-500">
            Mantener la sesión iniciada
        </label>

        <button class="btn btn-primary w-full py-3">Ingresar</button>
    </form>

    @if (\App\Support\Love::registrationOpen())
        <p class="mt-8 text-center text-sm text-slate-500">
            ¿No tienes cuenta? <a href="{{ route('register') }}" class="font-semibold text-turq-700 hover:underline">Créala aquí</a>
        </p>
    @endif
</x-layouts.guest>
