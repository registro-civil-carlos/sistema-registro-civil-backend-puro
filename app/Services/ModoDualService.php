<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\Auditoria;
use Illuminate\Http\Request;

class ModoDualService
{
    public function cambiarModo(string $nuevoModo)
    {
        $user = Auth::user();
        
        if (!$user) {
            throw new \Exception('Usuario no autenticado');
        }

        if (!$this->validarCambioModo($user, $nuevoModo)) {
            throw new \Exception('Cambio de modo no permitido');
        }
        
        $modoAnterior = $user->modo_activo;
        
        // Actualizar el modo
        $user->update(['modo_activo' => $nuevoModo]);
        
        // Registrar el cambio
        $this->registrarCambioModo($user, $modoAnterior, $nuevoModo);
        
        return [
            'success' => true,
            'mensaje' => 'Modo cambiado exitosamente',
            'modo_anterior' => $modoAnterior,
            'nuevo_modo' => $nuevoModo
        ];
    }
    
    private function validarCambioModo($user, $nuevoModo)
    {
        // Validaciones estrictas para el cambio de modo
        if ($user->modo_activo === $nuevoModo) {
            return false; // Ya está en ese modo
        }
        
        // Validar si tiene permiso para el nuevo modo
        if ($nuevoModo === 'admin' && !$this->tienePermisosAdmin($user)) {
            return false;
        }
        
        // Validar si hay operaciones activas que impidan el cambio
        if ($this->hayOperacionesActivas($user)) {
            return false;
        }
        
        return true;
    }
    
    private function tienePermisosAdmin($user)
    {
        return in_array($user->tipo, ['admin_secundario', 'admin_principal']);
    }
    
    private function hayOperacionesActivas($user)
    {
        // Lógica para verificar si hay operaciones activas
        // que impidan el cambio de modo
        // Por ejemplo, si hay un proceso de login/logout en curso
        return false; // Implementación específica según necesidad
    }
    
    private function registrarCambioModo($user, $anterior, $nuevo)
    {
        Auditoria::create([
            'accion' => 'CAMBIO_MODO_USUARIO',
            'descripcion' => "Usuario cambió de modo {$anterior} a {$nuevo}",
            'tabla_afectada' => 'users',
            'registro_id' => $user->id,
            'user_id' => $user->id,
            'ip_address' => request()->ip() ?? 'IP_DESCONOCIDA',
            'user_agent' => request()->userAgent() ?? 'Desconocido',
        ]);
    }
    
    public function asignarIdAdmin(User $user): string
    {
        if ($user->tipo === 'usuario') {
            // Los usuarios normales no deben tener id_admin
            return '';
        }
        
        // Verificar si ya tiene un id_admin asignado
        if ($user->id_admin) {
            return $user->id_admin;
        }
        
        // Generar un nuevo id_admin único
        $idAdmin = $user->generarIdAdmin();
        
        $user->update(['id_admin' => $idAdmin]);
        
        return $idAdmin;
    }
    
    public function vincularAdminSecundario(User $adminSecundario, User $adminPrincipal): bool
    {
        // Validar que el admin principal sea realmente un admin principal
        if (!$adminPrincipal->isAdminPrincipal()) {
            throw new \Exception('El usuario no es un admin principal');
        }
        
        // Validar que el admin secundario sea realmente un admin secundario
        if (!$adminSecundario->isAdminSecundario()) {
            throw new \Exception('El usuario no es un admin secundario');
        }
        
        // Vincular el admin secundario al principal
        $adminSecundario->update([
            'vinculado' => 'si',
            'admin_principal_id' => $adminPrincipal->id
        ]);
        
        $this->registrarVinculacion($adminSecundario, $adminPrincipal);
        
        return true;
    }
    
    private function registrarVinculacion(User $adminSecundario, User $adminPrincipal)
    {
        Auditoria::create([
            'accion' => 'VINCULACION_ADMIN',
            'descripcion' => "Admin secundario {$adminSecundario->id} vinculado al admin principal {$adminPrincipal->id}",
            'tabla_afectada' => 'users',
            'registro_id' => $adminSecundario->id,
            'user_id' => $adminPrincipal->id, // El que realizó la acción
            'ip_address' => request()->ip() ?? 'IP_DESCONOCIDA',
            'user_agent' => request()->userAgent() ?? 'Desconocido',
        ]);
    }
    
    public function generarEmailAdmin(User $user): string
    {
        if (!$user->id_admin) {
            throw new \Exception('El usuario no tiene ID de admin asignado');
        }
        
        return $user->id_admin . '@registrocivil.pe';
    }
}