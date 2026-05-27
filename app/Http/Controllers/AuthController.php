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
        $login    = $request->input('login');
        $password = $request->input('password');

        if ($login    === config('app.auth_login') &&
            $password === config('app.auth_password')) {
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
