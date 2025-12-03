<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\EncryptionService;

class RegistroAtencion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registro_atenciones';

    protected $fillable = [
        'anio', 'n', 'fecha', 'trabajador', 'n_trabajador',
        'solicitante', 'dni_ruc', 'expediente', 'recibo',
        'estado', 'documento_path', 'hash_verificacion', 'activo'
    ];

    protected $casts = [
        'fch_registro' => 'date',
        'fecha_atencion' => 'date',
        'activo' => 'boolean',
    ];

    protected $encryptionService;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
    }

    private function getEncryptionService()
    {
        if (!$this->encryptionService) {
            $this->encryptionService = new EncryptionService();
        }
        return $this->encryptionService;
    }

    // === CIFRADO ===
    public function setSolicitanteAttribute($value) { 
        $this->attributes['solicitante'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getSolicitanteAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    
    // === ENMASCARAMIENTO ===
    public function getDniRucEnmascaradoAttribute(): string {
        return substr($this->dni_ruc, 0, 2) . '****' . substr($this->dni_ruc, -2);
    }

    // === HASH VERIFICACIÓN ===
    protected static function booted()
    {
        static::creating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->solicitante . 
                $registro->dni_ruc . 
                $registro->fecha->format('Y-m-d')
            );
        });
        static::updating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->solicitante . 
                $registro->dni_ruc . 
                $registro->fecha->format('Y-m-d')
            );
        });
    }

    public function verificarIntegridad(): bool
    {
        return hash('sha256', 
            $this->solicitante . 
            $this->dni_ruc . 
            $this->fecha->format('Y-m-d')
        ) === $this->hash_verificacion;
    }
}