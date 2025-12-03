<?php

namespace App\Services;

use App\Models\EventoSeguridad;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class EventoSeguridadService
{
    /**
     * Registrar un evento de seguridad
     */
    public function registrarEvento(string $tipo, string $descripcion, ?int $userId = null, ?string $ipAddress = null, ?string $userAgent = null): EventoSeguridad
    {
        try {
            $evento = EventoSeguridad::create([
                'tipo_evento' => $tipo,
                'descripcion' => $descripcion,
                'ip_address' => $ipAddress ?? request()->ip(),
                'user_agent' => $userAgent ?? request()->userAgent(),
                'user_id' => $userId,
                'resuelto' => false,
                'created_at' => now(),
            ]);

            // Log del evento
            Log::channel('security')->warning("Evento de seguridad: {$tipo} - {$descripcion}", [
                'evento_id' => $evento->id,
                'user_id' => $userId,
                'ip' => $ipAddress,
            ]);

            return $evento;
        } catch (\Exception $e) {
            Log::error('Error al registrar evento de seguridad: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Obtener eventos recientes
     */
    public function obtenerEventosRecientes(int $limite = 50): array
    {
        try {
            return EventoSeguridad::with(['user'])
                ->orderBy('created_at', 'desc')
                ->limit($limite)
                ->get()
                ->map(function ($evento) {
                    return [
                        'id' => $evento->id,
                        'tipo_evento' => $evento->tipo_evento,
                        'descripcion' => $evento->descripcion,
                        'ip_address' => $evento->ip_address,
                        'user_agent' => $evento->user_agent,
                        'user_id' => $evento->user_id,
                        'user_email' => $evento->user ? $evento->user->email : null,
                        'resuelto' => $evento->resuelto,
                        'fecha_resolucion' => $evento->fecha_resolucion,
                        'resuelto_por' => $evento->resuelto_por,
                        'created_at' => $evento->created_at->toISOString(),
                        'updated_at' => $evento->updated_at->toISOString(),
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Error al obtener eventos recientes: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener eventos no resueltos
     */
    public function obtenerEventosNoResueltos(): array
    {
        try {
            return EventoSeguridad::with(['user'])
                ->where('resuelto', false)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($evento) {
                    return [
                        'id' => $evento->id,
                        'tipo_evento' => $evento->tipo_evento,
                        'descripcion' => $evento->descripcion,
                        'ip_address' => $evento->ip_address,
                        'user_agent' => $evento->user_agent,
                        'user_id' => $evento->user_id,
                        'user_email' => $evento->user ? $evento->user->email : null,
                        'resuelto' => $evento->resuelto,
                        'created_at' => $evento->created_at->toISOString(),
                        'updated_at' => $evento->updated_at->toISOString(),
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Error al obtener eventos no resueltos: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Marcar evento como resuelto
     */
    public function marcarComoResuelto(int $eventoId, int $resueltoPor): bool
    {
        try {
            $evento = EventoSeguridad::find($eventoId);
            
            if (!$evento) {
                return false;
            }

            $evento->update([
                'resuelto' => true,
                'fecha_resolucion' => now(),
                'resuelto_por' => $resueltoPor,
            ]);

            Log::info("Evento de seguridad {$eventoId} marcado como resuelto por usuario {$resueltoPor}");
            
            return true;
        } catch (\Exception $e) {
            Log::error('Error al marcar evento como resuelto: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtener estadísticas de seguridad
     */
    public function obtenerEstadisticas(): array
    {
        try {
            $ultimos7Dias = Carbon::now()->subDays(7);
            
            return [
                'total_eventos' => EventoSeguridad::count(),
                'eventos_ultima_semana' => EventoSeguridad::where('created_at', '>=', $ultimos7Dias)->count(),
                'eventos_no_resueltos' => EventoSeguridad::where('resuelto', false)->count(),
                'tipos_mas_comunes' => EventoSeguridad::select('tipo_evento')
                    ->selectRaw('COUNT(*) as count')
                    ->groupBy('tipo_evento')
                    ->orderByDesc('count')
                    ->limit(5)
                    ->get()
                    ->toArray(),
                'ips_con_mas_eventos' => EventoSeguridad::select('ip_address')
                    ->selectRaw('COUNT(*) as count')
                    ->groupBy('ip_address')
                    ->orderByDesc('count')
                    ->limit(5)
                    ->get()
                    ->toArray(),
            ];
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de seguridad: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Limpiar eventos antiguos
     */
    public function limpiarEventosAntiguos(int $dias = 90): int
    {
        try {
            $fechaLimite = Carbon::now()->subDays($dias);
            $eliminados = EventoSeguridad::where('created_at', '<', $fechaLimite)->delete();
            
            Log::info("Se eliminaron {$eliminados} eventos de seguridad antiguos (más de {$dias} días)");
            
            return $eliminados;
        } catch (\Exception $e) {
            Log::error('Error al limpiar eventos antiguos: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Detectar patrones sospechosos
     */
    public function detectarPatronesSospechosos(): array
    {
        try {
            $patrones = [];
            
            // Múltiples intentos de login fallidos desde la misma IP
            $intentosFallidos = EventoSeguridad::where('tipo_evento', 'LOGIN_FAILED')
                ->where('created_at', '>=', Carbon::now()->subHours(1))
                ->select('ip_address')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('ip_address')
                ->having('count', '>=', 5)
                ->get();
            
            foreach ($intentosFallidos as $intento) {
                $patrones[] = [
                    'tipo' => 'MULTIPLES_LOGIN_FALLIDOS',
                    'descripcion' => "Múltiples intentos de login fallidos desde IP {$intento->ip_address}",
                    'ip_address' => $intento->ip_address,
                    'count' => $intento->count,
                ];
            }
            
            // Cambios de contraseña sospechosos
            $cambiosSospechosos = EventoSeguridad::where('tipo_evento', 'PASSWORD_CHANGE')
                ->where('created_at', '>=', Carbon::now()->subHours(24))
                ->select('user_id')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('user_id')
                ->having('count', '>=', 3)
                ->get();
            
            foreach ($cambiosSospechosos as $cambio) {
                $user = User::find($cambio->user_id);
                $patrones[] = [
                    'tipo' => 'MULTIPLES_CAMBIOS_PASSWORD',
                    'descripcion' => "Múltiples cambios de contraseña para usuario {$user?->email}",
                    'user_id' => $cambio->user_id,
                    'count' => $cambio->count,
                ];
            }
            
            return $patrones;
        } catch (\Exception $e) {
            Log::error('Error al detectar patrones sospechosos: ' . $e->getMessage());
            return [];
        }
    }
}