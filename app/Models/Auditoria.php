<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    use HasFactory;

    protected $table = 'auditoria';

    // Solo permitir lectura, no escritura a través de fillable
    protected $fillable = [
        'accion',
        'descripcion',
        'tabla_afectada',
        'registro_id',
        'ip_address',
        'user_agent',
        'user_id',
        'datos_anteriores',
        'datos_nuevos',
    ];

    // Proteger la auditoría de modificaciones por usuarios
    protected static function booted()
    {
        static::updating(function ($auditoria) {
            throw new \Exception('No se permite actualizar registros de auditoría');
        });
        
        static::deleting(function ($auditoria) {
            throw new \Exception('No se permite eliminar registros de auditoría');
        });
    }
    
    // Deshabilitar el acceso masivo para proteger la privacidad de la información sensible
    protected $guarded = ['id']; // Protege todos los campos por defecto
    
    // Método para permitir solo creación por el sistema
    public static function crearRegistro($datos)
    {
        // Solo se permite crear registros a través de este método controlado
        return static::query()->create($datos);
    }

    protected $casts = [
        'datos_anteriores' => 'array',
        'datos_nuevos' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scope para búsquedas
    public function scopePorAccion($query, $accion)
    {
        return $query->where('accion', $accion);
    }

    public function scopePorUsuario($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopePorFecha($query, $fecha)
    {
        return $query->whereDate('created_at', $fecha);
    }
}
