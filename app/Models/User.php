<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\EncryptionService;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'dni',
        'dni_hash',
        'email',
        'telefono',
        'password',
        'tipo',
        'modo_activo',
        'id_admin',
        'vinculado',
        'admin_principal_id',
        'foto_dni_path',
        'datos_registro_path',
        'verificado',
        'verification_token',
        'estado_registro',
        'login_attempts',
        'locked_until',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'verificado' => 'boolean',
            'login_attempts' => 'integer',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'verification_token',
        'dni_hash',
        'id_admin',
        'datos_registro_path',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'locked_until' => 'datetime',
        'verificado' => 'boolean',
        'login_attempts' => 'integer',
        'two_factor_confirmed_at' => 'datetime',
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

    // === TIPOS DE USUARIO ===
    public function isAdminPrincipal(): bool
    {
        return $this->tipo === 'admin_principal';
    }

    public function isAdminSecundario(): bool
    {
        return $this->tipo === 'admin_secundario';
    }

    public function isUsuario(): bool
    {
        return $this->tipo === 'usuario';
    }

    public function isAdmin(): bool
    {
        return $this->isAdminPrincipal() || $this->isAdminSecundario();
    }

    // === SEGURIDAD: BLOQUEO POR INTENTOS ===
    public function incrementLoginAttempts(): void
    {
        $this->login_attempts = $this->login_attempts + 1;
        if ($this->login_attempts >= config('auth.max_attempts', 5)) {
            $this->locked_until = now()->addMinutes(config('auth.lockout_time', 15));
        }
        $this->save();
    }

    public function resetLoginAttempts(): void
    {
        $this->update([
            'login_attempts' => 0,
            'locked_until' => null,
        ]);
    }

    public function isLocked(): bool
    {
        return $this->locked_until && $this->locked_until->isFuture();
    }

    // === 2FA REAL CON GOOGLE AUTHENTICATOR ===
    public function generateTwoFactorSecret(): string
    {
        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey(32);

        $this->update([
            'two_factor_secret' => $this->getEncryptionService()->encrypt($secret, '2fa'),
            'two_factor_recovery_codes' => $this->getEncryptionService()->encrypt($this->generateRecoveryCodesForStorage(), 'recovery'),
        ]);

        return $secret;
    }

    private function generateRecoveryCodesForStorage(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(5))); // 10 caracteres
        }
        return $codes;
    }

    public function getTwoFactorSecret(): string
    {
        if (!$this->two_factor_secret) return '';
        
        try {
            return $this->getEncryptionService()->decrypt($this->two_factor_secret);
        } catch (\Exception $e) {
            return '';
        }
    }

    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(5))); // 10 caracteres
        }
        return $codes;
    }

    public function getRecoveryCodes(): array
    {
        if (!$this->two_factor_recovery_codes) {
            return [];
        }
        
        try {
            return json_decode($this->getEncryptionService()->decrypt($this->two_factor_recovery_codes), true) ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && !is_null($this->two_factor_confirmed_at);
    }

    public function verifyTwoFactorCode(string $code): bool
    {
        if (!$this->hasTwoFactorEnabled()) {
            return false;
        }

        $google2fa = new Google2FA();
        $secret = $this->getTwoFactorSecret();

        // Verificar código actual y códigos de ventana
        return $google2fa->verifyKey($secret, $code, 2); // 2 ventanas de 30 segundos
    }

    public function verifyRecoveryCode(string $code): bool
    {
        $codes = $this->getRecoveryCodes();
        $index = array_search($code, $codes);

        if ($index !== false) {
            // Remover código usado
            unset($codes[$index]);
            $this->update([
                'two_factor_recovery_codes' => $this->getEncryptionService()->encrypt(array_values($codes), 'recovery')
            ]);
            return true;
        }

        return false;
    }

    public function confirmTwoFactorAuth(): void
    {
        $this->update(['two_factor_confirmed_at' => now()]);
    }

    public function disableTwoFactorAuth(): void
    {
        $this->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    // === CIFRADO DE DATOS SENSIBLES ===
    public function setDniAttribute($value)
    {
        // Sanitizar DNI (texto plano para búsquedas)
        $this->attributes['dni'] = trim($value);
        // Mantener dni_hash por compatibilidad, pero no usarlo para búsquedas nuevas
        $this->attributes['dni_hash'] = hash('sha256', $value . config('app.key'));
    }

    // Método para comparar DNI en texto plano (para búsquedas)
    public function compareDni($inputDni): bool
    {
        // Comparar directamente con el DNI almacenado en texto plano
        return $this->dni === trim($inputDni);
    }

    public function getDniAttribute($value)
    {
        // DNI ahora se almacena en texto plano
        return $value ?? '';
    }



    // === ENMASCARAMIENTO PARA LOGS ===
    public function getDniEnmascaradoAttribute(): string
    {
        $dni = $this->dni;
        return strlen($dni) === 8 ? substr($dni, 0, 2) . '****' . substr($dni, -2) : '********';
    }

    // === RELACIONES ===
    public function adminRecoveryTokens()
    {
        return $this->hasMany(\App\Models\AdminRecoveryToken::class, 'admin_principal_id');
    }

    public function auditorias()
    {
        return $this->hasMany(\App\Models\Auditoria::class);
    }

    // === MODO DUAL ===
    public function isModoAdmin(): bool
    {
        return $this->modo_activo === 'admin';
    }

    public function isModoCiudadano(): bool
    {
        return $this->modo_activo === 'ciudadano';
    }

    // === RELACIONES PARA ADMIN VINCULADO ===
    public function adminPrincipal()
    {
        return $this->belongsTo(User::class, 'admin_principal_id');
    }

    public function adminsVinculados()
    {
        return $this->hasMany(User::class, 'admin_principal_id');
    }

    // === GENERACIÓN DE ID ADMIN ÚNICO ===
    public function generarIdAdmin(): string
    {
        do {
            $idAdmin = str_pad(random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
        } while (self::where('id_admin', $idAdmin)->exists());
        
        return $idAdmin;
    }

    // === MÉTODO PARA CAMBIAR MODO ===
    public function cambiarModo(string $nuevoModo): bool
    {
        if (!in_array($nuevoModo, ['ciudadano', 'admin'])) {
            return false;
        }

        // Validar si el cambio es permitido basado en tipo de usuario
        if ($nuevoModo === 'admin' && !$this->isAdmin()) {
            return false;
        }

        $this->update(['modo_activo' => $nuevoModo]);
        return true;
    }

    // === NUEVOS MÉTODOS PARA SISTEMA INTEGRADO ===

    /**
     * Verificar si el usuario puede ser activado como administrador
     * según las reglas del nuevo sistema integrado
     */
    public function puedeSerActivadoComoAdmin(): bool
    {
        return $this->tipo === 'usuario' && 
               $this->verificado && 
               !$this->isAdmin() &&
               !is_null($this->email_verified_at);
    }

    /**
     * Activar permisos de administrador (método del modelo)
     */
    public function activarComoAdminSecundario(): bool
    {
        if (!$this->puedeSerActivadoComoAdmin()) {
            return false;
        }

        return $this->update([
            'tipo' => 'admin_secundario',
            'modo_activo' => 'ciudadano', // Siempre inicia en modo ciudadano
        ]);
    }

    /**
     * Verificar si el usuario está en proceso de registro seguro
     */
    public function estaEnRegistroSeguro(): bool
    {
        return in_array($this->estado ?? '', ['pendiente_verificacion', 'pendiente_aprobacion']);
    }

    /**
     * Obtener el estado del usuario según el nuevo sistema
     */
    public function getEstadoIntegradoAttribute(): string
    {
        if ($this->isAdmin()) {
            return $this->tipo;
        }

        if (!$this->verificado) {
            return 'no_verificado';
        }

        if ($this->estaEnRegistroSeguro()) {
            return $this->estado;
        }

        return 'verificado';
    }

    /**
     * Verificar si el DNI existe en registros de nacimiento
     * Integración con el sistema de registro seguro
     */
    public function verificarDniEnRegistros(): bool
    {
        if (!$this->dni) {
            return false;
        }

        return \App\Models\RegistroNacimiento::where('dni_nac', $this->dni)
                                            ->where('activo', true)
                                            ->exists();
    }

    /**
     * Obtener información del registro de nacimiento asociado
     */
    public function getRegistroNacimientoAsociado()
    {
        if (!$this->dni) {
            return null;
        }

        return \App\Models\RegistroNacimiento::where('dni_nac', $this->dni)
                                            ->where('activo', true)
                                            ->first();
    }
}
