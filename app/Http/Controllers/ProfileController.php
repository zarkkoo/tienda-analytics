<?php

namespace App\Http\Controllers;

use App\Models\Analytic;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $user->fill($data);
        $changed = array_keys($user->getDirty());
        $user->save();

        Analytics::track(Analytic::USER_UPDATE, meta: ['fields' => $changed]);

        return back()->with('success', 'Datos actualizados.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);

        Analytics::track(Analytic::USER_UPDATE, meta: ['fields' => ['password']]);

        return back()->with('success', 'Contraseña actualizada.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Se registra antes de borrar; user_id quedará a null, así que guardamos el id en meta.
        Analytics::track(Analytic::USER_DELETE, meta: ['deleted_user_id' => $user->id, 'orders' => $user->orders()->count()]);

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('products.index')->with('success', 'Tu cuenta se ha eliminado.');
    }
}
