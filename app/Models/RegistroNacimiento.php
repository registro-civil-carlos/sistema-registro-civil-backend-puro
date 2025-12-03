<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\EncryptionService;

class RegistroNacimiento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'registro_nacimientos';

    protected $fillable = [
        'digitador', 'anio', 'n_libro', 'n_folio', 'fch_inscripcion',
        'nom_nac', 'dni_nac', 'edad_nac', 'fch_nac',
        'nom_padre', 'dni_padre', 'edad_padre',
        'nom_madre', 'dni_madre', 'edad_madre',
        'representante', 'dni_representante', 'edad_representante',
        'observacion', 'documento_path', 'hash_verificacion', 'activo'
    ];

    protected $casts = [
        'fch_nac' => 'date',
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
    public function setNomNacAttribute($value) { 
        $this->attributes['nom_nac'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomNacAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    public function setNomPadreAttribute($value) { 
        $this->attributes['nom_padre'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomPadreAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    public function setNomMadreAttribute($value) { 
        $this->attributes['nom_madre'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getNomMadreAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    
    // === CIFRADO REPRESENTANTE ===
    public function setRepresentanteAttribute($value) { 
        $this->attributes['representante'] = $this->getEncryptionService()->encrypt($value, 'name'); 
    }
    public function getRepresentanteAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }
    public function setDniRepresentanteAttribute($value) { 
        $this->attributes['dni_representante'] = $this->getEncryptionService()->encrypt($value, 'dni'); 
    }
    public function getDniRepresentanteAttribute($value) { 
        if (!$value) return '';
        try {
            return $this->getEncryptionService()->decrypt($value);
        } catch (\Exception $e) {
            return '******';
        }
    }

    // === ENMASCARAMIENTO ===
    public function getDniNacEnmascaradoAttribute(): string {
        return substr($this->dni_nac, 0, 2) . '****' . substr($this->dni_nac, -2);
    }

    // === HASH VERIFICACIÓN ===
    protected static function booted()
    {
        static::creating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', $registro->nom_nac . $registro->dni_nac . $registro->fch_nac->format('Y-m-d') . ($registro->representante ?? ''));
        });
        static::updating(function ($registro) {
            $registro->hash_verificacion = hash('sha256', $registro->nom_nac . $registro->dni_nac . $registro->fch_nac->format('Y-m-d') . ($registro->representante ?? ''));
        });
    }

    public function verificarIntegridad(): bool
    {
        return hash('sha256', $this->nom_nac . $this->dni_nac . $this->fch_nac->format('Y-m-d') . ($this->representante ?? '')) === $this->hash_verificacion;
    }
}
