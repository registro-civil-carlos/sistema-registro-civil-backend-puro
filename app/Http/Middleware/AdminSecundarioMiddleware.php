<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSecundarioMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isAdminSecundario()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado. Se requieren privilegios de administrador secundario.'
            ], 403);
        }

        return $next($request);
    }
}
