<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use App\Models\Auditoria;

class AdvancedLoggerService
{
    public function logSecurityEvent(string $accion, string $descripcion, ?int $userId = null, ?string $ip = null, ?string $userAgent = null, array $datosAdicionales = []): void
    {
        // Registrar en el archivo de logs
        Log::channel('security')->info($accion, [
            'descripcion' => $descripcion,
            'user_id' => $userId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'datos_adicionales' => $datosAdicionales,
            'timestamp' => now()->toISOString()
        ]);

        // Registrar en la tabla de auditoría
        Auditoria::crearRegistro([
            'accion' => $accion,
            'descripcion' => $descripcion,
            'tabla_afectada' => 'security_logs',
            'registro_id' => null,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'user_id' => $userId,
            'datos_anteriores' => null,
            'datos_nuevos' => $datosAdicionales,
        ]);
    }

    public function logApiCall(string $endpoint, string $method, int $responseCode, float $executionTime, ?int $userId = null, ?string $ip = null, array $requestData = []): void
    {
        Log::channel('api')->info('API Call', [
            'endpoint' => $endpoint,
            'method' => $method,
            'response_code' => $responseCode,
            'execution_time' => $executionTime,
            'user_id' => $userId,
            'ip' => $ip,
            'request_data' => $this->sanitizeRequestData($requestData),
            'timestamp' => now()->toISOString()
        ]);
    }

    public function logRiskEvent(string $tipo, string $descripcion, string $nivel, string $ip, ?int $userId = null, array $detalles = []): void
    {
        Log::channel('risk')->warning('Risk Event', [
            'tipo' => $tipo,
            'descripcion' => $descripcion,
            'nivel' => $nivel,
            'ip' => $ip,
            'user_id' => $userId,
            'detalles' => $detalles,
            'timestamp' => now()->toISOString()
        ]);

        // Registrar en auditoría si es necesario
        Auditoria::crearRegistro([
            'accion' => "RISK_{$tipo}",
            'descripcion' => $descripcion,
            'tabla_afectada' => 'risk_analysis',
            'registro_id' => null,
            'ip_address' => $ip,
            'user_agent' => $detalles['user_agent'] ?? 'Unknown',
            'user_id' => $userId,
            'datos_anteriores' => null,
            'datos_nuevos' => $detalles,
        ]);
    }

    private function sanitizeRequestData(array $data): array
    {
        $sensitiveFields = ['password', 'token', 'two_factor_code', 'dni', 'telefono', 'email'];
        
        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***REDACTED***';
            }
        }
        
        return $data;
    }

    public function logSystemEvent(string $categoria, string $evento, string $detalle, ?int $userId = null, ?string $ip = null): void
    {
        $logData = [
            'categoria' => $categoria,
            'evento' => $evento,
            'detalle' => $detalle,
            'user_id' => $userId,
            'ip' => $ip,
            'timestamp' => now()->toISOString()
        ];

        Log::channel('system')->info($evento, $logData);
    }
}