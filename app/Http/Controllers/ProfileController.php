<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'weekly_goal' => ['required', 'integer', 'min:5', 'max:2000'],
            'exam_date' => ['nullable', 'date', 'after:today'],
            'study_days' => ['nullable', 'integer', 'min:1', 'max:7'],
        ], [
            'exam_date.after' => 'La fecha del examen debe ser posterior a hoy.',
        ], [
            'exam_date' => 'fecha del examen',
            'study_days' => 'días de estudio',
        ]);

        $data['study_days'] ??= $user->study_days ?? 5;
        $user->fill($data)->save();

        return back()->with('success', 'Tus datos se guardaron.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Tu contraseña fue actualizada.');
    }
}
