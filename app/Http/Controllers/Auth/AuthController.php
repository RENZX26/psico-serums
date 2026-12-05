<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View|RedirectResponse
    {
        if (! \App\Support\Love::registrationOpen()) {
            return redirect()->route('login')->with('info', 'Este es un espacio privado; el registro está cerrado.');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(\App\Support\Love::registrationOpen(), 403, 'El registro está cerrado.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        // El rol nunca se toma del formulario.
        $user->role = Role::Student;
        $user->save();

        // Es un espacio para una sola persona: con su cuenta creada, el registro se cierra solo
        // y su cuenta queda como la que acompaña el panel «Para ella».
        \App\Models\Setting::put(['registration_open' => '0', 'partner_user_id' => (string) $user->id]);
        \App\Support\Audit::record('registro.cerrado', $user, "Se registró {$user->email}; el registro se cerró automáticamente.");

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', '¡Bienvenido/a a PSICO SERUMS! Empieza resolviendo tu primera pregunta.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Máximo 5 intentos por minuto por correo e IP.
        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Demasiados intentos. Inténtalo de nuevo en {$seconds} segundos.",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);
            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        if (! Auth::user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Tu cuenta está suspendida. Escríbenos si crees que es un error.',
            ]);
        }

        $request->session()->regenerate();

        $home = Auth::user()->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($home);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
