<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BasicAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!session('authenticated')) {
            // Appel JavaScript (Sync) : une erreur claire plutôt que la page de connexion
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Connexion requise.'], 401);
            }

            return redirect('/login');
        }

        return $next($request);
    }
}
