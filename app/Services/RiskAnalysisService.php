<?php

namespace App\Services;

use App\Models\RiskAnalysis;
use App\Models\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Services\AdvancedLoggerService;

class RiskAnalysisService
{
    private const MAX_RISK_SCORE = 20;
    private const BLOCK_THRESHOLD = 15;
    private const WARNING_THRESHOLD = 10;
    
    // Puntos de riesgo
    private const POINTS_NEW_IP = 1;
    private const POINTS_FAST_REQUESTS = 3;
    private const POINTS_FAILED_SEARCHES = 2;
    private const POINTS_PATTERN_DETECTED = 5;
    private const POINTS_PROXY_VPN = 5;
    private const POINTS_DATACENTER = 3;
    private const POINTS_SEQUENTIAL_DNI = 8;
    private const POINTS_HIGH_VOLUME = 4;
    private const POINTS_AUTOMATED_BEHAVIOR = 6;

    public function analyzeRequest(Request $request, bool $wasSuccessful = true): array
    {
        $ip = $request->ip();
        $userAgent = $request->userAgent();
        $user = $request->user();
        
        // Obtener o crear registro de análisis de riesgo
        $riskRecord = RiskAnalysis::firstOrCreate(
            ['ip_address' => $ip],
            [
                'user_agent' => $userAgent,
                'user_id' => $user?->id,
                'last_activity' => now(),
                'total_requests' => 0,
                'failed_attempts' => 0,
            ]
        );
        
        // Calcular puntaje de riesgo
        $riskScore = $this->calculateRiskScore($request, $riskRecord, $wasSuccessful);
        
        // Actualizar el registro
        $riskRecord->update([
            'risk_score' => $riskScore,
            'last_activity' => now(),
            'total_requests' => $riskRecord->total_requests + 1,
            'failed_attempts' => $wasSuccessful ? $riskRecord->failed_attempts : $riskRecord->failed_attempts + 1,
            'user_agent' => $userAgent,
            'user_id' => $user?->id,
        ]);
        
        // Determinar el nivel de riesgo
        $riskLevel = $this->determineRiskLevel($riskScore);
        
        // Aplicar medidas de seguridad si es necesario
        $this->applySecurityMeasures($riskRecord, $riskLevel);
        
        // Registrar en auditoría si es riesgo alto
        if ($riskLevel === 'HIGH' || $riskLevel === 'CRITICAL') {
            $this->logHighRiskActivity($riskRecord, $riskLevel, $userAgent);
        }
        
        // Registrar evento de riesgo en el sistema avanzado de logs
        if ($riskLevel !== 'LOW') {
            $advancedLogger = app(\App\Services\AdvancedLoggerService::class);
            $advancedLogger->logRiskEvent(
                'REQUEST_ANALYSIS',
                "Análisis de riesgo para IP: {$ip}",
                $riskLevel,
                $ip,
                $user?->id,
                [
                    'risk_score' => $riskScore,
                    'was_successful' => $wasSuccessful,
                    'user_agent' => $userAgent,
                    'is_blocked' => $riskRecord->is_blocked,
                    'previous_attempts' => $riskRecord->failed_attempts
                ]
            );
        }
        
        return [
            'risk_score' => $riskScore,
            'risk_level' => $riskLevel,
            'is_blocked' => $riskRecord->is_blocked,
            'block_reason' => $riskRecord->block_reason,
            'block_expires_at' => $riskRecord->block_expires_at,
            'measures_applied' => $this->getAppliedMeasures($riskRecord)
        ];
    }
    
    private function calculateRiskScore(Request $request, RiskAnalysis $riskRecord, bool $wasSuccessful): int
    {
        $score = $riskRecord->risk_score; // Mantener puntaje acumulado
        
        // Punto por ser nueva IP (en las primeras 24h)
        if ($riskRecord->created_at->diffInHours(now()) < 24 && $riskRecord->total_requests < 5) {
            $score += self::POINTS_NEW_IP;
        }
        
        // Puntos por búsquedas rápidas (más de 5 por minuto)
        if ($this->hasHighFrequency($riskRecord)) {
            $score += self::POINTS_FAST_REQUESTS;
        }
        
        // Puntos por búsquedas fallidas consecutivas
        if (!$wasSuccessful) {
            $score += self::POINTS_FAILED_SEARCHES;
        }
        
        // Puntos por patrones sospechosos
        if ($this->detectsSequentialPattern($request)) {
            $score += self::POINTS_SEQUENTIAL_DNI;
        }
        
        // Puntos por volumen alto
        if ($this->hasHighVolume($riskRecord)) {
            $score += self::POINTS_HIGH_VOLUME;
        }
        
        // Puntos por comportamiento automatizado (tiempos muy regulares)
        if ($this->detectsAutomatedBehavior($riskRecord)) {
            $score += self::POINTS_AUTOMATED_BEHAVIOR;
        }
        
        // Puntos por proxy/VPN
        if ($this->isProxyOrVpn($request->ip())) {
            $score += self::POINTS_PROXY_VPN;
        }
        
        // Puntos por datacenter IP
        if ($this->isDatacenterIP($request->ip())) {
            $score += self::POINTS_DATACENTER;
        }
        
        return min($score, self::MAX_RISK_SCORE); // Limitar al máximo
    }
    
    private function hasHighFrequency(RiskAnalysis $riskRecord): bool
    {
        // Verificar si ha hecho más de 5 solicitudes en el último minuto
        $recentRequests = $riskRecord->where('ip_address', $riskRecord->ip_address)
                                   ->where('created_at', '>', now()->subMinute())
                                   ->count();
        return $recentRequests > 5;
    }
    
    private function hasHighVolume(RiskAnalysis $riskRecord): bool
    {
        // Verificar si ha hecho más de 50 solicitudes en la última hora
        return $riskRecord->total_requests > 50;
    }
    
    private function detectsSequentialPattern(Request $request): bool
    {
        // Detectar patrones como 12345678, 12345679, 12345680
        $dni = $request->input('dni');
        if (!$dni || strlen($dni) !== 8 || !is_numeric($dni)) {
            return false;
        }
        
        // Aquí iría la lógica para detectar si esta DNI forma parte de un patrón secuencial
        // con búsquedas anteriores de la misma IP
        return false; // Placeholder, se implementaría con lógica más compleja
    }
    
    private function detectsAutomatedBehavior(RiskAnalysis $riskRecord): bool
    {
        // Detectar si las solicitudes tienen tiempos muy regulares (indicativo de automatización)
        // Esta lógica se implementaría con análisis de tiempos entre solicitudes
        return false; // Placeholder
    }
    
    private function isProxyOrVpn(string $ip): bool
    {
        // En un entorno real, usaríamos un servicio como IPinfo, MaxMind, etc.
        // Por ahora, esta es una implementación de ejemplo
        // Puedes integrar servicios como IPQualityScore, Incapsula, etc.
        return false; // Placeholder
    }
    
    private function isDatacenterIP(string $ip): bool
    {
        // Detectar si la IP es de un datacenter conocido
        // También se integraría con servicios de IP geolocalización
        return false; // Placeholder
    }
    
    private function determineRiskLevel(int $riskScore): string
    {
        if ($riskScore >= 16) return 'CRITICAL';
        if ($riskScore >= 11) return 'HIGH';
        if ($riskScore >= 6) return 'MEDIUM';
        return 'LOW';
    }
    
    private function applySecurityMeasures(RiskAnalysis $riskRecord, string $riskLevel): void
    {
        switch ($riskLevel) {
            case 'CRITICAL':
                if (!$riskRecord->is_blocked) {
                    $riskRecord->update([
                        'is_blocked' => true,
                        'block_reason' => 'Riesgo crítico detectado',
                        'block_expires_at' => now()->addHours(24)
                    ]);
                }
                break;
                
            case 'HIGH':
                if (!$riskRecord->is_blocked) {
                    $riskRecord->update([
                        'is_blocked' => true,
                        'block_reason' => 'Riesgo alto detectado',
                        'block_expires_at' => now()->addHours(2)
                    ]);
                }
                break;
                
            case 'MEDIUM':
                // Aplicar medidas suaves: CAPTCHA, pausas, etc.
                break;
                
            default:
                // No hacer nada para riesgo bajo
                break;
        }
    }
    
    private function logHighRiskActivity(RiskAnalysis $riskRecord, string $riskLevel, ?string $userAgent = null): void
    {
        Auditoria::crearRegistro([
            'accion' => 'ALERTA_SEGURIDAD',
            'descripcion' => "Riesgo {$riskLevel} detectado para IP: {$riskRecord->ip_address}",
            'tabla_afectada' => 'risk_analysis',
            'registro_id' => $riskRecord->id,
            'ip_address' => $riskRecord->ip_address,
            'user_agent' => $userAgent ?? $riskRecord->user_agent ?? 'Unknown',
            'user_id' => $riskRecord->user_id,
            'datos_nuevos' => [
                'risk_score' => $riskRecord->risk_score,
                'risk_level' => $riskLevel,
                'is_blocked' => $riskRecord->is_blocked,
                'block_reason' => $riskRecord->block_reason
            ]
        ]);
    }
    
    private function getAppliedMeasures(RiskAnalysis $riskRecord): array
    {
        $measures = [];
        
        if ($riskRecord->is_blocked) {
            $measures[] = [
                'type' => 'BLOCK',
                'reason' => $riskRecord->block_reason,
                'expires_at' => $riskRecord->block_expires_at
            ];
        }
        
        return $measures;
    }
    
    public function isAllowedToSearch(string $ip): bool
    {
        $riskRecord = RiskAnalysis::where('ip_address', $ip)->first();
        
        if (!$riskRecord) {
            return true; // Nueva IP está permitida
        }
        
        // Permitir si no está bloqueado o si el bloqueo expiró
        return !$riskRecord->is_blocked || 
               ($riskRecord->block_expires_at && $riskRecord->block_expires_at->isPast());
    }
    
    public function getRiskInfo(string $ip): ?array
    {
        $riskRecord = RiskAnalysis::where('ip_address', $ip)->first();
        
        if (!$riskRecord) {
            return null;
        }
        
        return [
            'risk_score' => $riskRecord->risk_score,
            'risk_level' => $this->determineRiskLevel($riskRecord->risk_score),
            'is_blocked' => $riskRecord->is_blocked,
            'block_reason' => $riskRecord->block_reason,
            'block_expires_at' => $riskRecord->block_expires_at,
            'total_requests' => $riskRecord->total_requests,
            'failed_attempts' => $riskRecord->failed_attempts
        ];
    }
}