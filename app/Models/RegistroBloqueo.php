<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistroBloqueo extends Model
{
    use HasFactory;

    protected $table = 'registro_bloqueos';

    protected $fillable = [
        'ip',
        'user_agent_hash',
        'nivel_suspension',
        'intentos_en_nivel',
        'intentos_aleatorios',
        'ciclo_bloqueo_1h',
        'sancion_hasta',
        'bloqueo_1h_hasta',
        'bloqueo_permanente',
        'acumulacion_total',
        'ultima_actividad',
        'en_periodo_de_prueba',
        'intentos_de_prueba',
    ];

    protected $casts = [
        'sancion_hasta' => 'datetime',
        'bloqueo_1h_hasta' => 'datetime',
        'ultima_actividad' => 'datetime',
        'bloqueo_permanente' => 'boolean',
        'nivel_suspension' => 'integer',
        'intentos_en_nivel' => 'integer',
        'intentos_aleatorios' => 'integer',
        'ciclo_bloqueo_1h' => 'integer',
        'acumulacion_total' => 'integer',
        'en_periodo_de_prueba' => 'boolean',
        'intentos_de_prueba' => 'integer',
    ];

    /**
     * Verifica si la IP está bloqueada actualmente
     */
    public function estaBloqueada(): bool
    {
        if ($this->bloqueo_permanente) {
            return true;
        }

        if ($this->bloqueo_1h_hasta && $this->bloqueo_1h_hasta->isFuture()) {
            return true;
        }

        if ($this->sancion_hasta && $this->sancion_hasta->isFuture()) {
            return true;
        }

        return false;
    }

    /**
     * Verifica si la IP está actualmente en sanción temporal
     */
    public function estaSancionado(): bool
    {
        return $this->sancion_hasta && $this->sancion_hasta->isFuture();
    }

    /**
     * Verifica si la IP está en bloqueo temporal de 1 hora
     */
    public function estaBloqueado1h(): bool
    {
        return $this->bloqueo_1h_hasta && $this->bloqueo_1h_hasta->isFuture();
    }

    /**
     * Calcula el tiempo restante de una sanción
     */
    public function tiempoRestanteSancion(): ?int
    {
        if ($this->sancion_hasta && $this->sancion_hasta->isFuture()) {
            return now()->diffInMinutes($this->sancion_hasta);
        }
        return null;
    }

    /**
     * Calcula el tiempo restante de un bloqueo de 1 hora
     */
    public function tiempoRestanteBloqueo1h(): ?int
    {
        if ($this->bloqueo_1h_hasta && $this->bloqueo_1h_hasta->isFuture()) {
            return now()->diffInMinutes($this->bloqueo_1h_hasta);
        }
        return null;
    }
}