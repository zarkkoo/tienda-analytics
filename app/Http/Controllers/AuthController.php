<?php

namespace App\Http\Controllers;

use App\Models\Analytic;
use App\Models\User;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        Analytics::track(Analytic::USER_REGISTER);

        return redirect()->route('products.index')->with('success', '¡Cuenta creada! Bienvenido/a, '.$user->name.'.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            Analytics::track(Analytic::USER_LOGIN_FAILED, meta: ['email' => $credentials['email']]);

            return back()->withErrors(['email' => 'Las credenciales no son correctas.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        Analytics::track(Analytic::USER_LOGIN);

        return redirect()->intended(route('products.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Analytics::track(Analytic::USER_LOGOUT);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('products.index');
    }
}
