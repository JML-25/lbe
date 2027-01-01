<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $login            = (string) $request->string('login');
        $password         = (string) $request->string('password');
        $expectedLogin    = (string) config('app.auth_login');
        $expectedPassword = (string) config('app.auth_password');

        // Un .env incomplet ne doit jamais ouvrir le site
        $configured = $expectedLogin !== '' && $expectedPassword !== '';

        if ($configured &&
            hash_equals($expectedLogin, $login) &&
            hash_equals($expectedPassword, $password)) {
            $request->session()->regenerate();
            session(['authenticated' => true]);
            return redirect('/');
        }

        return back()->with('error', 'Identifiants incorrects.');
    }

    public function logout()
    {
        session()->forget('authenticated');
        return redirect('/login');
    }
}
