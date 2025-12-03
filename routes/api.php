<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\ModoDualController;
use App\Http\Controllers\RegistroSeguroController;
use App\Http\Controllers\SecureFileController;

// Rutas públicas
Route::get('/health', [AuthController::class, 'healthCheck']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/register-solicitud', [AuthController::class, 'registerSolicitud']);
Route::get('/confirm-email/{token}', [AuthController::class, 'confirmEmail']);
Route::post('/verify-2fa', [AuthController::class, 'verify2FA']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/set-password/{token}', [AuthController::class, 'setPassword']);
Route::post('/check-email-exists', [AuthController::class, 'checkEmailExists']);
Route::post('/check-dni-exists', [AuthController::class, 'checkDniExists']);
Route::post('/check-phone-exists', [AuthController::class, 'checkPhoneExists']);
Route::post('/busqueda-rapida', [BusquedaController::class, 'busquedaRapida'])->middleware('risk.analysis');
Route::post('/verificar-dni-registro', [BusquedaController::class, 'verificarDniRegistro']);
Route::get('/confirm-email/{token}', [AuthController::class, 'confirmEmail']);
Route::post('/verify-2fa', [AuthController::class, 'verify2FA']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/set-password/{token}', [AuthController::class, 'setPassword']);
Route::get('/verify-email/{token}', [AuthController::class, 'verifyEmail']);

// Endpoint de descarga pública (validada por token)
Route::get('/download-document/{token}', [BusquedaController::class, 'downloadDocument']);



// Rutas del sistema de registro seguro (aislado)
Route::prefix('registro-seguro')->group(function () {
    Route::post('/solicitud', [RegistroSeguroController::class, 'crearSolicitud']);
});

// Rutas admin para DNIs pendientes (nuevo sistema integrado)
Route::prefix('admin/dnis-pendientes')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'listarDnisPendientes']);
    Route::get('/{id}', [AdminController::class, 'verDetallesDniPendiente']);
    Route::post('/{id}/aprobar', [AdminController::class, 'aprobarDniPendiente']);
    Route::post('/{id}/rechazar', [AdminController::class, 'rechazarDniPendiente']);
});

// Ruta para servir archivos de DNI de forma segura (protegida)
Route::get('/secure-files/dni-photos/{filename}', [SecureFileController::class, 'serveDniPhoto'])->middleware('auth:sanctum');
Route::get('/secure-files/solicitudes/{filename}', [SecureFileController::class, 'serveSolicitudDocument'])->middleware('auth:sanctum');

// Ruta firmada temporal para ver archivos (para abrir en nueva pestaña sin token Bearer)
Route::get('/signed-files/solicitudes/{filename}', [SecureFileController::class, 'serveSignedSolicitudDocument'])->name('files.signed')->middleware('signed');

// Ruta para generar tokens de API (para clientes no-SPA)
Route::post('/token', [AuthController::class, 'createToken']);

if (config('app.debug')) {
    // Endpoint para verificar cuentas manualmente (solo para desarrollo)
    Route::get('/debug-verify-user/{email}', function (Request $request, $email) {
        $user = \App\Models\User::where('email', $email)->first();
        
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Usuario no encontrado']);
        }
        
        if ($user->verificado) {
            return response()->json(['success' => false, 'error' => 'Usuario ya verificado']);
        }
        
        $user->update([
            'verificado' => true,
            'email_verified_at' => now(),
            'verification_token' => null
        ]);
        
        return response()->json([
            'success' => true, 
            'message' => 'Usuario verificado exitosamente'
        ]);
    });

    // Endpoint de prueba para debuggear registro
    Route::post('/debug-register', function (Request $request) {
        \Log::info('Debug register request:', $request->all());
        
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'email' => 'required|email|unique:users',
            'telefono' => 'required|string|max:15',
            'password' => 'required|string|min:8|confirmed',
            'foto_dni' => 'required|image|max:5120',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos de registro inválidos',
                'errors' => $validator->errors(),
                'received_data' => $request->all()
            ], 422);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Validación exitosa'
        ]);
    });
}

// Health checks
Route::get('/health', function () {
    return response()->json([
        'status' => 'online',
        'timestamp' => now()->toISOString(),
        'service' => 'Registro Civil Nacional API'
    ]);
});

Route::get('/test-db', function () {
    try {
        DB::connection()->getPdo();
        return response()->json([
            'success' => true,
            'message' => 'Conexión a BD exitosa',
            'database' => DB::connection()->getDatabaseName()
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => 'Error de conexión: ' . $e->getMessage()
        ], 500);
    }
});

// Rutas protegidas con JWT
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::get('/user/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh-token', [AuthController::class, 'refreshToken']);

    // 2FA
    Route::post('/user/enable-2fa', [AuthController::class, 'enableTwoFactorAuth']);
    Route::post('/user/confirm-2fa', [AuthController::class, 'confirmTwoFactorAuth']);
    Route::post('/user/disable-2fa', [AuthController::class, 'disableTwoFactorAuth']);

    // Búsqueda avanzada
        Route::get('/user/search-attempts-left', [BusquedaController::class, 'getSearchAttemptsLeft']);
        Route::get('/user/mis-documentos', [BusquedaController::class, 'getMisDocumentos']);
        Route::post('/user/verify-password', [AuthController::class, 'verifyPassword']);
        Route::post('/user/change-password', [AuthController::class, 'changePassword']);
        Route::post('/user/change-email', [AuthController::class, 'changeEmail']);
         Route::post('/busqueda-avanzada', [BusquedaController::class, 'busquedaAvanzada']);

         // Rutas para flujo de pago
         Route::post('/iniciar-pago', [BusquedaController::class, 'iniciarPago']);
         Route::post('/seleccionar-metodo-pago', [BusquedaController::class, 'seleccionarMetodoPago']);
         Route::post('/confirmar-pago', [BusquedaController::class, 'confirmarPago']);

    // Sistema de descargas
    Route::post('/solicitar-descarga', [AuthController::class, 'solicitarDescarga']);
    Route::post('/procesar-pago', [AuthController::class, 'procesarPago']);

    // Dashboard usuario
    Route::get('/dashboard/user', [AuthController::class, 'userDashboard']);
    
    // Ruta para que el frontend determine ruta basada en roles (única ruta)
    Route::get('/frontend-route', [AuthController::class, 'getFrontendRoute']);

    // Rutas del modo dual
    Route::post('/cambiar-modo', [ModoDualController::class, 'cambiarModo']);
    Route::get('/modo-actual', [ModoDualController::class, 'obtenerModoActual']);
    Route::get('/datos-usuario', [ModoDualController::class, 'obtenerDatosUsuario']);

    // Rutas de administración - requieren modo admin
    Route::middleware(['admin', 'modo_dual:admin'])->group(function () {
        Route::get('/dashboard/admin', [AdminController::class, 'dashboard']);
        Route::get('/admin/users', [AdminController::class, 'listUsers']);
        Route::get('/admin/usuarios-completados', [AdminController::class, 'listUsuariosCompletados']);
        Route::get('/admin/auditoria', [AdminController::class, 'auditoria']);
        Route::post('/admin/create-user', [AdminController::class, 'createUser']);
        Route::post('/admin/create-registro-nacimiento', [AdminController::class, 'createRegistroNacimiento']);
        Route::post('/admin/create-registro-matrimonio', [AdminController::class, 'createRegistroMatrimonio']);
        Route::post('/admin/create-registro-defuncion', [AdminController::class, 'createRegistroDefuncion']);
        Route::post('/admin/create-registro-atencion', [AdminController::class, 'createRegistroAtencion']);

        // Rutas CRUD para registros existentes - con auditoría de seguridad
        Route::get('/registros-nacimiento', [\App\Http\Controllers\RegistroController::class, 'getAllNacimientos'])->middleware('log.registro.actions');
        Route::get('/registros-nacimiento/{id}', [\App\Http\Controllers\RegistroController::class, 'getNacimiento'])->middleware('log.registro.actions');
        Route::put('/registros-nacimiento/{id}', [\App\Http\Controllers\RegistroController::class, 'updateNacimiento'])->middleware('log.registro.actions');
        Route::delete('/registros-nacimiento/{id}', [\App\Http\Controllers\RegistroController::class, 'deleteNacimiento'])->middleware('log.registro.actions');

        Route::get('/registros-matrimonio', [\App\Http\Controllers\RegistroController::class, 'getAllMatrimonios'])->middleware('log.registro.actions');
        Route::get('/registros-matrimonio/{id}', [\App\Http\Controllers\RegistroController::class, 'getMatrimonio'])->middleware('log.registro.actions');
        Route::put('/registros-matrimonio/{id}', [\App\Http\Controllers\RegistroController::class, 'updateMatrimonio'])->middleware('log.registro.actions');
        Route::delete('/registros-matrimonio/{id}', [\App\Http\Controllers\RegistroController::class, 'deleteMatrimonio'])->middleware('log.registro.actions');

        Route::get('/registros-defuncion', [\App\Http\Controllers\RegistroController::class, 'getAllDefunciones'])->middleware('log.registro.actions');
        Route::get('/registros-defuncion/{id}', [\App\Http\Controllers\RegistroController::class, 'getDefuncion'])->middleware('log.registro.actions');
        Route::put('/registros-defuncion/{id}', [\App\Http\Controllers\RegistroController::class, 'updateDefuncion'])->middleware('log.registro.actions');
        Route::delete('/registros-defuncion/{id}', [\App\Http\Controllers\RegistroController::class, 'deleteDefuncion'])->middleware('log.registro.actions');

        Route::get('/registros-atencion', [\App\Http\Controllers\RegistroController::class, 'getAllAtenciones'])->middleware('log.registro.actions');
        Route::get('/registros-atencion/{id}', [\App\Http\Controllers\RegistroController::class, 'getAtencion'])->middleware('log.registro.actions');
        Route::put('/registros-atencion/{id}', [\App\Http\Controllers\RegistroController::class, 'updateAtencion'])->middleware('log.registro.actions');
        Route::delete('/registros-atencion/{id}', [\App\Http\Controllers\RegistroController::class, 'deleteAtencion'])->middleware('log.registro.actions');

        // Solo admin principal
        Route::middleware(['admin.principal'])->group(function () {
            Route::get('/admin/list-admins', [AdminController::class, 'listAdmins']);
            Route::post('/admin/create-admin-secundario', [AdminController::class, 'createAdminSecundario']);
            Route::post('/admin/request-recovery', [AdminController::class, 'requestAdminRecovery']);

            // Nuevas rutas para asignar admin secundario
            Route::post('/admin/search-users', [AdminController::class, 'searchUsers']);
            Route::post('/admin/assign-admin-secundario', [AdminController::class, 'assignAdminSecundario']);

            // Nuevas rutas para sistema de activación de permisos
            Route::post('/admin/activar-permisos', [AdminController::class, 'activarPermisosAdmin']);
            Route::get('/admin/buscar-usuario-activacion', [AdminController::class, 'buscarUsuarioParaActivacion']);
            Route::get('/admin/usuarios-elegibles', [AdminController::class, 'listarUsuariosElegibles']);
        });

        Route::middleware(['admin.principal'])->group(function () {
            Route::get('/admin/ips-activas', [AdminController::class, 'getIpsActivas']);
            Route::get('/admin/ips-bloqueadas', [AdminController::class, 'getIpsBloqueadas']);
            Route::get('/admin/historial-ip/{ip}', [AdminController::class, 'getHistorialPorIp']);
            Route::post('/admin/bloquear-ip', [AdminController::class, 'bloquearIp']);
            Route::post('/admin/desbloquear-ip', [AdminController::class, 'desbloquearIp']);
        });
        
        // Rutas para eventos de seguridad
        Route::middleware(['admin'])->group(function () {
            Route::get('/admin/eventos-seguridad', function () {
                $eventoSeguridadService = app(\App\Services\EventoSeguridadService::class);
                $eventos = $eventoSeguridadService->obtenerEventosRecientes(request()->get('limite', 50));
                
                return response()->json([
                    'success' => true,
                    'data' => $eventos
                ]);
            });
            
            Route::get('/admin/eventos-seguridad/no-resueltos', function () {
                $eventoSeguridadService = app(\App\Services\EventoSeguridadService::class);
                $eventos = $eventoSeguridadService->obtenerEventosNoResueltos();
                
                return response()->json([
                    'success' => true,
                    'data' => $eventos
                ]);
            });
            
            Route::post('/admin/eventos-seguridad/{eventoId}/resolver', function ($eventoId) {
                $user = request()->user();
                $eventoSeguridadService = app(\App\Services\EventoSeguridadService::class);
                
                $resultado = $eventoSeguridadService->marcarComoResuelto($eventoId, $user->id);
                
                if ($resultado) {
                    return response()->json([
                        'success' => true,
                        'mensaje' => 'Evento marcado como resuelto'
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'error' => 'No se pudo marcar el evento como resuelto'
                    ], 404);
                }
            });
        });

        // Solo admin secundario
        Route::middleware(['admin.secundario'])->group(function () {
            Route::post('/admin/vote-recovery', [AdminController::class, 'voteAdminRecovery']);
        });
    });
});
