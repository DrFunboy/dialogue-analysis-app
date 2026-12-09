<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class SessionController
{
    public function show(): View
    {
        return view('app', ['page' => [
            'view' => 'login',
            'email' => old('email', ''),
            'authError' => session('errors')?->first() ?? '',
        ]]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Введите рабочую почту.',
            'email.email' => 'Проверьте адрес электронной почты.',
            'password.required' => 'Введите пароль.',
        ]);

        if (!Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Неверная почта или пароль.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dialogues.index', absolute: false));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
