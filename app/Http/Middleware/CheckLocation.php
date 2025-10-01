<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckLocation
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        
        // Si el usuario no tiene sede asignada y no es admin, redirigir a ubicación
        if ($user && !$user->sede_id && $user->role !== 'admin') {
            return redirect('/ubicacion');
        }

        return $next($request);
    }
}