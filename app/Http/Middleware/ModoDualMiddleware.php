<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ModoDualMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$modosPermitidos): Response
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        // Si no se especifican modos permitidos, solo verificar autenticación
        if (empty($modosPermitidos)) {
            return $next($request);
        }

        // Verificar si el modo actual está permitido
        $modoActual = $user->modo_activo;
        
        if (!in_array($modoActual, $modosPermitidos)) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso no permitido en este modo',
                'mensaje' => "Actualmente estás en modo {$modoActual}",
                'modos_permitidos' => $modosPermitidos,
                'modo_actual' => $modoActual
            ], 403);
        }

        // Verificar si el usuario está intentando operaciones no permitidas
        $accion = $this->determinarAccion($request);
        if ($this->esAccionProhibida($user, $accion)) {
            return response()->json([
                'success' => false,
                'error' => 'Acción prohibida',
                'accion' => $accion
            ], 403);
        }

        return $next($request);
    }
    
    private function determinarAccion(Request $request)
    {
        // Lógica para determinar qué tipo de acción está intentando
        $path = $request->path();
        $method = $request->method();
        
        // Ejemplo de lógica
        if (str_contains($path, 'admin') || str_contains($path, 'dashboard/admin')) {
            return 'ACCESO_ADMIN';
        }
        
        return 'ACCESO_CIUDADANO';
    }
    
    private function esAccionProhibida($user, $accion)
    {
        // Lógica para determinar si la acción está prohibida en el modo actual
        if ($user->isModoCiudadano() && $accion === 'ACCESO_ADMIN') {
            return true;
        }
        
        return false;
    }
}