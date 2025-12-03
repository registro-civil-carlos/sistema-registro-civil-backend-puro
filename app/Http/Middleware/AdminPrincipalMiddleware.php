<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminPrincipalMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->tipo === 'admin_principal') {
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'error' => 'Acceso denegado. Se requiere rol de administrador principal.'
        ], 403);
    }
}