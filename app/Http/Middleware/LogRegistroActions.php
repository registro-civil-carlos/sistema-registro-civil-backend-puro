<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Auditoria;

class LogRegistroActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        $user = $request->user();
        $accion = '';
        
        // Determinar la acción según el método HTTP y la ruta
        if ($request->isMethod('get')) {
            if (str_contains($request->path(), '/{id}')) {
                $accion = 'VER_REGISTRO';
            } else {
                $accion = 'LISTAR_REGISTROS';
            }
        } elseif ($request->isMethod('post')) {
            $accion = 'CREAR_REGISTRO';
        } elseif ($request->isMethod('put')) {
            $accion = 'ACTUALIZAR_REGISTRO';
        } elseif ($request->isMethod('delete')) {
            $accion = 'ELIMINAR_REGISTRO';
        }
        
        // Registrar en auditoría
        if ($user && !empty($accion)) {
            $descripcion = $accion . ' en ' . $request->path();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $eventoDuplicado = Auditoria::where('user_id', $user->id)
                ->where('accion', $accion)
                ->where('descripcion', $descripcion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                Auditoria::crearRegistro([
                    'accion' => $accion,
                    'descripcion' => $descripcion,
                    'tabla_afectada' => $this->getTablaAfectada($request),
                    'registro_id' => $this->getRegistroId($request),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $user->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => $request->all()
                ]);
            }
        }
        
        return $response;
    }
    
    private function getTablaAfectada(Request $request)
    {
        $path = $request->path();
        
        if (str_contains($path, 'nacimiento')) {
            return 'registro_nacimientos';
        } elseif (str_contains($path, 'matrimonio')) {
            return 'registro_matrimonios';
        } elseif (str_contains($path, 'defuncion')) {
            return 'registro_defunciones';
        } elseif (str_contains($path, 'atencion')) {
            return 'registro_atenciones';
        }
        
        return 'desconocida';
    }
    
    private function getRegistroId(Request $request)
    {
        // Extraer ID del path o de los parámetros
        $pathParts = explode('/', $request->path());
        
        foreach ($pathParts as $part) {
            if (is_numeric($part) && $part > 0) {
                return (int)$part;
            }
        }
        
        return null;
    }
}