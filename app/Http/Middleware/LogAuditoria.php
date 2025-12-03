<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Log;
use Closure;
use App\Models\Auditoria;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAuditoria
{
    public function handle(Request $request, Closure $next, string $accion = null): Response
    {
        $response = $next($request);

        // Registrar solo acciones importantes
        $accionesAuditables = [
            'LOGIN', 'LOGOUT', 'REGISTER', 'CREATE_USER', 'CREATE_ADMIN_SECUNDARIO',
            'BUSQUEDA_AVANZADA', 'SOLICITUD_DESCARGA', 'PAGO_PROCESADO'
        ];

        $ruta = $request->route()->getName();
        $user = $request->user();

        if (in_array($accion, $accionesAuditables) && $user) {
            try {
                // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
                $descripcion = "Acción: {$accion} - Ruta: {$ruta}";
                $eventoDuplicado = Auditoria::where('user_id', $user->id)
                    ->where('accion', $accion)
                    ->where('descripcion', $descripcion)
                    ->where('ip_address', $request->ip())
                    ->where('created_at', '>', now()->subSeconds(2))
                    ->first();

                if (!$eventoDuplicado) {
                    Auditoria::create([
                        'accion' => $accion,
                        'descripcion' => $descripcion,
                        'tabla_afectada' => null,
                        'registro_id' => null,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'user_id' => $user->id,
                        'datos_anteriores' => null,
                        'datos_nuevos' => $this->sanitizeData($request->all())
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error en middleware LogAuditoria: ' . $e->getMessage());
            }
        }

        return $response;
    }

    private function sanitizeData(array $data): array
    {
        // Enmascarar datos sensibles
        $sensitiveFields = ['password', 'token', 'two_factor_secret', 'dni', 'telefono'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '****';
            }
        }

        return $data;
    }
}
