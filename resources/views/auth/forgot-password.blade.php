<x-layouts.guest title="Recuperar contraseña" heading="Recupera tu contraseña" subheading="Escribe tu correo y te enviaremos un enlace para crear una nueva contraseña.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="label">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
            <x-input-error field="email" />
        </div>
        <button class="btn btn-primary w-full py-3">Enviar enlace</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-semibold text-turq-700 hover:underline">← Volver a ingresar</a>
    </p>
</x-layouts.guest>
