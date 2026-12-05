<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
        ]);

        $users = User::query()
            ->withCount('answers')
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('name', "%{$t}%")->orWhereLike('email', "%{$t}%")))
            ->when($filters['role'] ?? null, fn ($q, $r) => $q->where('role', $r))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters, 'roles' => Role::options()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user()) && ($data['role'] !== Role::Admin->value || ! $data['is_active'])) {
            return back()->with('error', 'No puedes quitarte tu propio rol de administrador ni suspender tu cuenta.');
        }

        $user->role = Role::from($data['role']);
        $user->is_active = (bool) $data['is_active'];
        $changes = Audit::diff($user);
        $user->save();

        if ($changes) {
            Audit::record('usuario.actualizar', $user, $user->email, $changes);
        }

        return back()->with('success', "Cuenta de {$user->name} actualizada.");
    }

    /** Pone una contraseña nueva, por si ella olvida la suya (no depende del correo). */
    public function password(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::defaults()],
        ], [], ['password' => 'contraseña nueva']);

        $user->password = $data['password'];
        $user->save();
        Audit::record('usuario.contrasena', $user, "Contraseña cambiada por el administrador para {$user->email}.");

        return back()->with('success', "Listo: {$user->name} ya puede entrar con la contraseña nueva. Recuérdale cambiarla en su perfil.");
    }
}
