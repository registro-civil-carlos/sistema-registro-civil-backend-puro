<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoSeguridad extends Model
{
    use HasFactory;

    protected $table = 'eventos_seguridad';

    protected $fillable = [
        'tipo_evento',
        'descripcion',
        'ip_address',
        'user_agent',
        'user_id',
        'resuelto',
        'fecha_resolucion',
        'resuelto_por',
    ];

    protected $casts = [
        'resuelto' => 'boolean',
        'fecha_resolucion' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relación con el usuario
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación con el usuario que resolvió el evento
     */
    public function resueltoPorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    /**
     * Scope para eventos no resueltos
     */
    public function scopeNoResueltos($query)
    {
        return $query->where('resuelto', false);
    }

    /**
     * Scope para eventos resueltos
     */
    public function scopeResueltos($query)
    {
        return $query->where('resuelto', true);
    }

    /**
     * Scope para eventos por tipo
     */
    public function scopePorTipo($query, string $tipo)
    {
        return $query->where('tipo_evento', $tipo);
    }

    /**
     * Scope para eventos recientes
     */
    public function scopeRecientes($query, int $dias = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($dias));
    }

    /**
     * Obtener descripción formateada del tipo de evento
     */
    public function getTipoDescripcionAttribute(): string
    {
        return match($this->tipo_evento) {
            'LOGIN_FAILED' => 'Intento de login fallido',
            'LOGIN_BLOCKED' => 'Cuenta bloqueada',
            'MULTIPLE_LOGIN_ATTEMPTS' => 'Múltiples intentos de login',
            'PASSWORD_CHANGE' => 'Cambio de contraseña',
            '2FA_FAILED' => 'Fallo en autenticación 2FA',
            '2FA_ENABLED' => '2FA habilitado',
            '2FA_DISABLED' => '2FA deshabilitado',
            'SUSPICIOUS_ACTIVITY' => 'Actividad sospechosa',
            'IP_BLOCKED' => 'IP bloqueada',
            'UNAUTHORIZED_ACCESS' => 'Acceso no autorizado',
            'RATE_LIMIT_EXCEEDED' => 'Límite de velocidad excedido',
            'DATA_BREACH_ATTEMPT' => 'Intento de brecha de datos',
            'PRIVILEGE_ESCALATION' => 'Escalada de privilegios',
            default => $this->tipo_evento,
        };
    }

    /**
     * Verificar si el evento es crítico
     */
    public function esCritico(): bool
    {
        $eventosCriticos = [
            'DATA_BREACH_ATTEMPT',
            'PRIVILEGE_ESCALATION',
            'MULTIPLE_LOGIN_ATTEMPTS',
            'SUSPICIOUS_ACTIVITY',
        ];

        return in_array($this->tipo_evento, $eventosCriticos);
    }

    /**
     * Obtener duración hasta resolución
     */
    public function getDuracionResolucionAttribute(): ?string
    {
        if (!$this->resuelto || !$this->fecha_resolucion) {
            return null;
        }

        $duracion = $this->created_at->diff($this->fecha_resolucion);
        
        if ($duracion->days > 0) {
            return $duracion->days . ' días';
        } elseif ($duracion->h > 0) {
            return $duracion->h . ' horas';
        } elseif ($duracion->i > 0) {
            return $duracion->i . ' minutos';
        } else {
            return $duracion->s . ' segundos';
        }
    }
}