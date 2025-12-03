<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\EncryptionService;

class RegistroDefuncion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registro_defunciones';

    protected $fillable = [
        'digitador', 'anio', 'n_libro', 'n_folio', 
        'fch_defuncion', 'fch_inscripcion',
        'dni_difunto', 'nom_difunto', 'edad_difunto',
        'observacion', 'documento_path', 'hash_verificacion', 'activo'
    ];

    protected $casts = [
        'fch_nac_difunto' => 'date',
        'fch_defuncion' => 'date',
        'fch_inscripcion' => 'date',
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
    public function setNomDifuntoAttribute($value) { 
        $this->attributes['nom_difunto'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomDifuntoAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }

    // === ENMASCARAMIENTO ===
    public function getDniDifuntoEnmascaradoAttribute(): string {
        return substr($this->dni_difunto, 0, 2) . '****' . substr($this->dni_difunto, -2);
    }

    // === HASH VERIFICACIÓN ===
    protected static function booted()
    {
        static::creating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->nom_difunto . 
                $registro->dni_difunto . 
                $registro->fch_defuncion->format('Y-m-d')
            );
        });
        static::updating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->nom_difunto . 
                $registro->dni_difunto . 
                $registro->fch_defuncion->format('Y-m-d')
            );
        });
    }

    public function verificarIntegridad(): bool
    {
        return hash('sha256', 
            $this->nom_difunto . 
            $this->dni_difunto . 
            $this->fch_defuncion->format('Y-m-d')
        ) === $this->hash_verificacion;
    }
}