<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\EncryptionService;

class RegistroMatrimonio extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registro_matrimonios';

    protected $fillable = [
        'digitador', 'anio', 'n_libro', 'n_folio', 'fch_inscripcion',
        'dni_novio', 'nom_novio', 'edad_novio',
        'dni_novia', 'nom_novia', 'edad_novia',
        'fch_matrimonio', 'observacion', 
        'documento_path', 'hash_verificacion', 'activo'
    ];

    protected $casts = [
        'fch_matrimonio' => 'date',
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
    public function setNomNovioAttribute($value) { 
        $this->attributes['nom_novio'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomNovioAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    public function setNomNoviaAttribute($value) { 
        $this->attributes['nom_novia'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomNoviaAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    
    // === ENMASCARAMIENTO ===
    public function getDniNovioEnmascaradoAttribute(): string {
        return substr($this->dni_novio, 0, 2) . '****' . substr($this->dni_novio, -2);
    }
    
    public function getDniNoviaEnmascaradoAttribute(): string {
        return substr($this->dni_novia, 0, 2) . '****' . substr($this->dni_novia, -2);
    }

    // === HASH VERIFICACIÓN ===
    protected static function booted()
    {
        static::creating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->nom_novio . 
                $registro->dni_novio . 
                $registro->nom_novia . 
                $registro->dni_novia . 
                $registro->fch_matrimonio->format('Y-m-d')
            );
        });
        static::updating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', 
                $registro->nom_novio . 
                $registro->dni_novio . 
                $registro->nom_novia . 
                $registro->dni_novia . 
                $registro->fch_matrimonio->format('Y-m-d')
            );
        });
    }

    public function verificarIntegridad(): bool
    {
        return hash('sha256', 
            $this->nom_novio . 
            $this->dni_novio . 
            $this->nom_novia . 
            $this->dni_novia . 
            $this->fch_matrimonio->format('Y-m-d')
        ) === $this->hash_verificacion;
    }
}