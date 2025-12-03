<?php

// Script para probar el login y capturar errores
require __DIR__ . '/vendor/autoload.php';

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

try {
    // Simular una petición de login
    $request = new Request();
    $request->merge([
        'email' => 'admin@registrocivil.gob',
        'password' => 'Admin123!'
    ]);

    echo "Probando login...\n";
    
    // Buscar usuario
    $user = User::where('email', 'admin@registrocivil.gob')->first();
    
    if (!$user) {
        echo "Usuario no encontrado\n";
        exit;
    }
    
    echo "Usuario encontrado: " . $user->email . "\n";
    echo "Tipo: " . $user->tipo . "\n";
    
    // Verificar contraseña
    if (Hash::check('Admin123!', $user->password)) {
        echo "Contraseña correcta\n";
    } else {
        echo "Contraseña incorrecta\n";
    }
    
    // Verificar si está bloqueado
    if ($user->isLocked()) {
        echo "Usuario está bloqueado\n";
    } else {
        echo "Usuario no está bloqueado\n";
    }
    
    // Verificar si tiene 2FA
    if ($user->hasTwoFactorEnabled()) {
        echo "Usuario tiene 2FA activado\n";
    } else {
        echo "Usuario no tiene 2FA activado\n";
    }
    
    // Probar formato de respuesta
    $authController = new \App\Http\Controllers\AuthController();
    
    echo "\nProbando método formatUserResponse...\n";
    $response = $authController->formatUserResponse($user);
    echo "Respuesta formateada: " . json_encode($response) . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}