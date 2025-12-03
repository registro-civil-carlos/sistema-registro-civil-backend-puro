<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Auditoria;
use App\Models\DniPendiente;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Rules\PasswordPolicy;

class AuthController extends Controller
{
    public function __construct()
    {
        //
    }

    public function register(Request $request): JsonResponse
    {
        // Usar regla compartida de contraseñas
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'email' => 'required|email|unique:users',
            'telefono' => 'required|string|max:15|regex:/^[0-9+\\-\\s\\(\\)]+$/',
            'password' => ['required','string','min:12','confirmed', new PasswordPolicy()],
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'register');
        }

        try {
            DB::beginTransaction();

            $dniHash = hash('sha256', $request->dni);

            // VERIFICACIÓN DE UNICIDAD (sin revelar información)
            if (User::where('dni_hash', $dniHash)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Su solicitud ha sido recibida correctamente. Por favor revise su email para continuar.'
                ]);
            }

            // PASO 1: Verificar si DNI existe en registros de nacimiento (PROCESO INTERNO)
            $registroNacimiento = \App\Models\RegistroNacimiento::where('dni_nac', $request->dni)->first();

            if ($registroNacimiento && $registroNacimiento->activo) {
                // DNI EXISTE: Crear usuario con datos del registro
                $datosRegistroTxt = $this->generarDatosRegistroTxt($registroNacimiento);
                $rutaDatosTxt = $this->guardarDatosRegistroTxt($datosRegistroTxt, $request->dni);

                $user = User::create([
                    'dni' => $request->dni,
                    'dni_hash' => $dniHash,
                    'email' => $request->email,
                    'telefono' => $request->telefono,
                    'password' => Hash::make($request->password),
                    'tipo' => 'usuario',
                    'modo_activo' => 'ciudadano',
                    'estado_registro' => 'pendiente_verificacion',
                    'verificado' => false,
                    'verification_token' => Str::random(60),
                    'datos_registro_path' => $rutaDatosTxt,
                ]);

                $this->logAuditoria($user->id, 'REGISTER_AUTO', 'Usuario registrado automáticamente con DNI existente: ' . $request->dni, $request);

                DB::commit();

                // ENVIAR EMAIL DE BIENVENIDA (PASO 4A)
                $this->enviarEmailBienvenida($user, $registroNacimiento);

                return response()->json([
                    'success' => true,
                    'message' => 'Su solicitud ha sido recibida correctamente. Por favor revise su email para continuar.',
                    'tipo_registro' => 'automatico'
                ]);

            } else {
                // DNI NO EXISTE: Crear solicitud pendiente para revisión admin
                $dniPendiente = \App\Models\DniPendiente::create([
                    'dni_hash' => $dniHash,
                    'email' => $request->email,
                    'telefono' => $request->telefono,
                    'datos_completos' => [
                        'dni' => $request->dni,
                        'email' => $request->email,
                        'telefono' => $request->telefono,
                        'password' => Hash::make($request->password),
                    ],
                    'estado' => 'pendiente',
                    'fecha_solicitud' => now(),
                    'expires_at' => now()->addMinutes(15),
                ]);

                $this->logAuditoria(null, 'REGISTER_MANUAL', 'Solicitud de registro manual para DNI no existente: ' . $request->dni, $request);

                DB::commit();

                // ENVIAR EMAIL DE REVISIÓN (PASO 4B)
                $this->enviarEmailRevision($request);

                return response()->json([
                    'success' => true,
                    'message' => 'Su solicitud ha sido recibida correctamente. Por favor revise su email para continuar.',
                    'tipo_registro' => 'manual'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return \App\Services\SecureErrorService::handleException($e, 'register');
        }
    }

    private function generarDatosRegistroTxt($registroNacimiento): string
    {
        $txt = "DATOS DE REGISTRO DE NACIMIENTO\n";
        $txt .= "=====================================\n";
        $txt .= "FECHA DE INSCRIPCIÓN: " . $registroNacimiento->fch_inscripcion . "\n";
        $txt .= "NOMBRE COMPLETO: " . $registroNacimiento->nom_nac . "\n";
        $txt .= "DNI: " . $registroNacimiento->dni_nac . "\n";
        $txt .= "FECHA DE NACIMIENTO: " . $registroNacimiento->fch_nac . "\n";
        $txt .= "EDAD: " . $registroNacimiento->edad_nac . "\n";
        $txt .= "NOMBRE DEL PADRE: " . $registroNacimiento->nom_padre . "\n";
        $txt .= "DNI DEL PADRE: " . $registroNacimiento->dni_padre . "\n";
        $txt .= "EDAD DEL PADRE: " . $registroNacimiento->edad_padre . "\n";
        $txt .= "NOMBRE DE LA MADRE: " . $registroNacimiento->nom_madre . "\n";
        $txt .= "DNI DE LA MADRE: " . $registroNacimiento->dni_madre . "\n";
        $txt .= "EDAD DE LA MADRE: " . $registroNacimiento->edad_madre . "\n";
        
        if ($registroNacimiento->representante) {
            $txt .= "REPRESENTANTE: " . $registroNacimiento->representante . "\n";
            $txt .= "DNI REPRESENTANTE: " . $registroNacimiento->dni_representante . "\n";
            $txt .= "EDAD REPRESENTANTE: " . $registroNacimiento->edad_representante . "\n";
        }
        
        $txt .= "OBSERVACIONES: " . ($registroNacimiento->observacion ?? 'N/A') . "\n";
        $txt .= "DOCUMENTO ORIGINAL: " . ($registroNacimiento->documento_path ?? 'N/A') . "\n";
        $txt .= "HASH DE VERIFICACIÓN: " . $registroNacimiento->hash_verificacion . "\n";
        $txt .= "=====================================\n";
        $txt .= "GENERADO AUTOMÁTICAMENTE EL: " . now()->format('Y-m-d H:i:s') . "\n";
        
        return $txt;
    }

    private function guardarDatosRegistroTxt($contenido, $dni): string
    {
        $nombreArchivo = 'datos_registro_' . $dni . '_' . time() . '.txt';
        $ruta = storage_path('app/datos_registros/' . $nombreArchivo);

        // Crear directorio si no existe
        if (!is_dir(dirname($ruta))) {
            mkdir(dirname($ruta), 0755, true);
        }

        file_put_contents($ruta, $contenido);

        return 'datos_registros/' . $nombreArchivo;
    }

    public function registerSolicitud(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'nombre' => 'required|string|max:100|regex:/^[a-zA-Z\sáéíóúÁÉÍÓÚñÑ]+$/',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:15|regex:/^[0-9+\-\s\(\)]+$/',
            'documento_pdf' => 'nullable|file|mimes:pdf|max:5120', // 5MB
            'documento_frontal' => 'nullable|image|max:5120',
            'documento_reverso' => 'nullable|image|max:5120',
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'register_solicitud');
        }

        // Validar que se suba al menos un documento
        if (!$request->hasFile('documento_pdf') && (!$request->hasFile('documento_frontal') || !$request->hasFile('documento_reverso'))) {
            return response()->json([
                'success' => false,
                'message' => 'Debe subir el documento de identidad (PDF o frontal + reverso)'
            ]);
        }

        try {
            DB::beginTransaction();

            $dniHash = hash('sha256', $request->dni);

            // Verificar si DNI ya tiene cuenta aprobada
            if (\App\Models\User::where('dni_hash', $dniHash)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => '',
                    'redirect_to_login' => true
                ]);
            }

            // Verificar si email ya está registrado
            if (\App\Models\User::where('email', $request->email)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El gmail ya ha sido utilizado. Por favor utilizar otro gmail.'
                ]);
            }

            // Verificar si teléfono ya está registrado
            if (\App\Models\User::where('telefono', $request->telefono)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El numero telefonico ya es utilizado. Por favor optar por otro numero telefonico.'
                ]);
            }

            // Verificar si ya hay solicitud pendiente para este DNI
            $solicitudExistente = DniPendiente::where('dni_hash', $dniHash)
                ->whereIn('estado', ['pendiente_confirmacion', 'pendiente_aprobacion', 'en_revision'])
                ->first();

            if ($solicitudExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una solicitud pendiente para este DNI. Revise su email para continuar el proceso.'
                ]);
            }

            // Guardar documentos
            $documentoPaths = $this->guardarDocumentos($request);

            // Generar token único para confirmación
            $tokenConfirmacion = Str::random(64);

            // Crear solicitud en dni_pendientes
            Log::info('Creando solicitud en dni_pendientes', [
                'dni_hash' => $dniHash,
                'email' => $request->email,
                'estado' => 'pendiente_confirmacion'
            ]);

            DniPendiente::create([
                'dni_hash' => $dniHash,
                'nombre' => $request->nombre,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'estado' => 'pendiente_confirmacion',
                'fecha_solicitud' => now(),
                'expires_at' => now()->addMinutes(15), // 15 minutos para confirmar
                'datos_completos' => json_encode([
                    'dni' => $request->dni, // Guardar DNI real en JSON cifrado
                    'nombre' => $request->nombre,
                    'email' => $request->email,
                    'telefono' => $request->telefono
                ]),
                'documento_frontal_path' => $documentoPaths['frontal'] ?? null,
                'documento_reverso_path' => $documentoPaths['reverso'] ?? null,
                'documento_pdf_path' => $documentoPaths['pdf'] ?? null,
                'token_confirmacion' => $tokenConfirmacion
            ]);

            DB::commit();

            // Enviar email de confirmación (temporalmente deshabilitado para pruebas)
            try {
                $this->enviarEmailConfirmacion($request->email, $tokenConfirmacion);
            } catch (\Exception $e) {
                Log::warning('Error al enviar email de confirmación: ' . $e->getMessage());
                // No fallar el registro por error de email
            }

            return response()->json([
                'success' => true,
                'message' => 'Su solicitud ha sido enviada correctamente. Recibirá un email de confirmación en los próximos minutos.',
                'debug_token' => $tokenConfirmacion // Para pruebas, mostrar el token
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en registerSolicitud: ' . $e->getMessage());
            return \App\Services\SecureErrorService::handleException($e, 'register_solicitud');
        }
    }

    private function guardarDocumentos(Request $request): array
    {
        $paths = [];

        try {
            // Crear directorio seguro si no existe
            $baseDir = storage_path('app/documentos_solicitudes');
            if (!is_dir($baseDir)) {
                if (!mkdir($baseDir, 0755, true)) {
                    throw new \Exception('No se pudo crear el directorio para documentos');
                }
            }

            if ($request->hasFile('documento_pdf')) {
                $file = $request->file('documento_pdf');
                if (!$file->isValid()) {
                    throw new \Exception('El archivo PDF no es válido');
                }
                $filename = 'pdf_' . time() . '_' . Str::random(10) . '.pdf';
                $file->move($baseDir, $filename);
                $paths['pdf'] = 'documentos_solicitudes/' . $filename;
            }

            if ($request->hasFile('documento_frontal')) {
                $file = $request->file('documento_frontal');
                if (!$file->isValid()) {
                    throw new \Exception('El archivo frontal no es válido');
                }
                $filename = 'frontal_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $file->move($baseDir, $filename);
                $paths['frontal'] = 'documentos_solicitudes/' . $filename;
            }

            if ($request->hasFile('documento_reverso')) {
                $file = $request->file('documento_reverso');
                if (!$file->isValid()) {
                    throw new \Exception('El archivo reverso no es válido');
                }
                $filename = 'reverso_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                $file->move($baseDir, $filename);
                $paths['reverso'] = 'documentos_solicitudes/' . $filename;
            }

        } catch (\Exception $e) {
            Log::error('Error al guardar documentos: ' . $e->getMessage());
            throw $e;
        }

        return $paths;
    }

    private function enviarEmailConfirmacion(string $email, string $token): void
    {
        $confirmUrl = config('app.url') . '/confirm-email/' . $token;

        // Usar configuración de email más simple
        config(['mail.from.address' => 'noreply@sistemarc.gob.pe']);
        config(['mail.from.name' => 'Sistema Nacional de Registro Civil']);

        Mail::send('emails.confirm_request', ['confirmUrl' => $confirmUrl], function ($message) use ($email) {
            $message->to($email)
                    ->subject('Confirme su solicitud de registro - Sistema Nacional de Registro Civil');
        });
    }

    public function healthCheck(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString(),
            'message' => 'API is running'
        ]);
    }

    public function confirmEmail(Request $request, string $token)
    {
        try {
            $solicitud = DniPendiente::where('token_confirmacion', $token)
                ->where('estado', 'pendiente_confirmacion')
                ->where('expires_at', '>', now())
                ->first();

            if (!$solicitud) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Enlace de confirmación inválido o expirado.'
                    ]);
                }
                return view('emails.confirmation', [
                    'success' => false,
                    'message' => 'Enlace de confirmación inválido o expirado.'
                ]);
            }

            $solicitud->update([
                'estado' => 'pendiente_aprobacion',
                'token_confirmacion' => null // Limpiar token usado
            ]);

            // Notificar a admins sobre nueva solicitud pendiente
            $this->notificarAdminsNuevaSolicitud($solicitud);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Email confirmado correctamente. Su solicitud está pendiente de aprobación por un administrador.'
                ]);
            }

            return view('emails.confirmation', [
                'success' => true,
                'message' => 'Verificación exitosa. Por favor, espere unos minutos mientras un administrador valida su solicitud. Recibirá un correo cuando esté listo.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error en confirmEmail: ' . $e->getMessage());
            if ($request->expectsJson()) {
                return \App\Services\SecureErrorService::handleException($e, 'confirm_email');
            }
            return view('emails.confirmation', [
                'success' => false,
                'message' => 'Error interno del servidor. Por favor, contacte al soporte.'
            ]);
        }
    }

    private function notificarAdminsNuevaSolicitud($solicitud): void
    {
        $admins = \App\Models\User::whereIn('tipo', ['admin_principal', 'admin_secundario'])->get();

        foreach ($admins as $admin) {
            try {
                Mail::raw("Nueva solicitud de registro pendiente de aprobación.\n\nDNI Hash: {$solicitud->dni_hash}\nEmail: {$solicitud->email}\nFecha: {$solicitud->fecha_solicitud}\n\nAcceda al panel de administración para revisar.", function ($message) use ($admin) {
                    $message->to($admin->email)
                            ->subject('Nueva solicitud de registro pendiente - Sistema Nacional de Registro Civil');
                });
            } catch (\Exception $e) {
                Log::warning('Error al notificar admin: ' . $e->getMessage());
            }
        }
    }

    public function setPassword(Request $request, string $token): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'password' => ['required','string','min:12','confirmed', new PasswordPolicy()],
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'set_password');
        }

        try {
            $solicitud = DniPendiente::where('token_confirmacion', $token)
                ->where('estado', 'aprobado')
                ->where('expires_at', '>', now())
                ->first();

            if (!$solicitud) {
                return response()->json([
                    'success' => false,
                    'message' => 'Enlace inválido o expirado. Solicite una nueva aprobación si es necesario.'
                ]);
            }

            $datos = $solicitud->datos_completos;

            // Asegurar que datos sea un array (decodificar si es string)
            if (is_string($datos)) {
                $datos = json_decode($datos, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    Log::error('Error decodificando datos_completos primera vez: ' . json_last_error_msg());
                    return response()->json([
                        'success' => false,
                        'message' => 'Datos de solicitud inválidos.'
                    ]);
                }
            }
            // Manejar doble codificación si es necesario
            if (is_string($datos)) {
                $datos = json_decode($datos, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    Log::error('Error decodificando datos_completos segunda vez: ' . json_last_error_msg());
                    return response()->json([
                        'success' => false,
                        'message' => 'Datos de solicitud inválidos.'
                    ]);
                }
            }

            // Verificar que $datos sea un array válido
            if (!is_array($datos) || !isset($datos['dni'], $datos['email'], $datos['telefono'])) {
                Log::error('datos_completos no es array válido o faltan campos requeridos', ['datos' => $datos]);
                return response()->json([
                    'success' => false,
                    'message' => 'Datos de solicitud incompletos.'
                ]);
            }

            // Validar que los campos no estén vacíos
            if (empty(trim($datos['dni'])) || empty(trim($datos['email'])) || !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                Log::error('Campos requeridos inválidos en datos_completos', ['datos' => $datos]);
                return response()->json([
                    'success' => false,
                    'message' => 'Datos de solicitud inválidos.'
                ]);
            }

            // Verificar que no exista ya un usuario con el mismo DNI
            $dniHash = hash('sha256', $datos['dni']);
            
            Log::info('Intentando crear usuario final', [
                'dni_hash' => $dniHash,
                'email' => $datos['email'],
                'telefono_raw' => $datos['telefono'] ?? 'N/A',
                'telefono_final' => $datos['telefono'] ?? '000000000',
                'datos_completos' => $datos
            ]);

            if (\App\Models\User::where('dni_hash', $dniHash)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una cuenta registrada con este DNI.',
                    'redirect_to_login' => true
                ]);
            }

            DB::beginTransaction();

            // Crear usuario definitivo
            $user = \App\Models\User::create([
                'dni' => $datos['dni'],
                'dni_hash' => $dniHash,
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? '000000000', // Fallback por si acaso, aunque debería existir
                'password' => Hash::make($request->password),
                'tipo' => 'usuario',
                'modo_activo' => 'ciudadano',
                'verificado' => true,
                'email_verified_at' => now(),
            ]);

            // Actualizar solicitud como completada
            $solicitud->update([
                'estado' => 'completado',
                'token_confirmacion' => null,
                // No actualizamos expires_at a null porque la columna no lo permite
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Contraseña establecida correctamente. Ya puede iniciar sesión.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error en setPassword: ' . $e->getMessage());
            return \App\Services\SecureErrorService::handleException($e, 'set_password');
        }
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max:255', // Puede ser email o teléfono
            'password' => 'required|string|min:8|max:255',
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'auth');
        }

        $identifier = $request->input('identifier');
        $password = $request->input('password');

        // Buscar usuario por email o teléfono
        $user = User::where('email', $identifier)
                    ->orWhere('telefono', $identifier)
                    ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            if ($user) {
                $user->incrementLoginAttempts();
                $this->logAuditoria($user->id, 'LOGIN_FAILED', 'Intento fallido de login', $request);
            }
            return response()->json(['success' => false, 'error' => 'Las credenciales proporcionadas son incorrectas.'], 401);
        }

        if ($user->isLocked()) {
            $this->logAuditoria($user->id, 'LOGIN_BLOCKED', 'Cuenta bloqueada temporalmente', $request);
            return response()->json(['success' => false, 'error' => 'Cuenta bloqueada temporalmente'], 423);
        }

        if (!$user->verificado) {
            return response()->json(['success' => false, 'error' => 'Cuenta no verificada. Por favor verifique su email.', 'requires_verification' => true], 403);
        }

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put('2fa_user_id', $user->id);
            return response()->json(['success' => true, 'requires_2fa' => true]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->resetLoginAttempts();
        $this->logAuditoria($user->id, 'LOGIN_SUCCESS', 'Login exitoso', $request);

        return response()->json([
            'success' => true,
            'user' => $this->formatUserResponse($user)
        ]);
    }

    public function verify2FA(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string|max=255', // Puede ser email o teléfono
            'two_factor_code' => 'required|string|size=6',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos', 'errors' => $validator->errors()], 422);
        }

        $userId = $request->session()->get('2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user || ($user->email !== $request->identifier && $user->telefono !== $request->identifier)) {
            return response()->json(['success' => false, 'error' => 'Sesión de 2FA inválida o usuario no encontrado'], 401);
        }

        $userId = $request->session()->get('2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user || $user->email !== $request->email) {
            return response()->json(['success' => false, 'error' => 'Sesión de 2FA inválida o usuario no encontrado'], 401);
        }

        if ($user->verifyTwoFactorCode($request->two_factor_code)) {
            $request->session()->forget('2fa_user_id');
            Auth::login($user);
            $request->session()->regenerate();
            $user->resetLoginAttempts();
            $this->logAuditoria($user->id, '2FA_VERIFIED', '2FA verificado exitosamente', $request);

            return response()->json([
                'success' => true,
                'user' => $this->formatUserResponse($user)
            ]);
        }

        $user->incrementLoginAttempts();
        $this->logAuditoria($user->id, '2FA_FAILED', 'Código 2FA incorrecto', $request);
        return response()->json(['success' => false, 'error' => 'Código incorrecto'], 401);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'forgot_password');
        }

        $user = User::where('email', $request->email)->where('verificado', true)->first();

        // Siempre responder lo mismo para no confirmar existencia
        if ($user) {
            $token = Str::random(60);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $request->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now(),
                ]
            );

            try {
                Mail::to($request->email)->send(new \App\Mail\PasswordResetMail($user, $token));
            } catch (\Exception $e) {
                Log::error('Error enviando email de reset password: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Si el correo está registrado, recibirá un enlace para restablecer su contraseña.'
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
            'token' => 'required|string',
            'password' => ['required', 'string', 'min:8', 'max:255', new \App\Rules\PasswordPolicy()],
            'password_confirmation' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'reset_password');
        }

        $resetRecord = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('created_at', '>', now()->subMinutes(15))
            ->first();

        if (!$resetRecord || !Hash::check($request->token, $resetRecord->token)) {
            return response()->json(['success' => false, 'error' => 'Token inválido o expirado'], 400);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Usuario no encontrado'], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        $this->logAuditoria($user->id, 'PASSWORD_RESET', 'Contraseña restablecida exitosamente', $request);

        return response()->json([
            'success' => true,
            'message' => 'Contraseña restablecida exitosamente. Puede iniciar sesión con su nueva contraseña.'
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $this->logAuditoria(Auth::id(), 'LOGOUT', 'Logout exitoso', $request);

        return response()->json(['success' => true, 'message' => 'Sesión cerrada exitosamente']);
    }

    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => $this->formatUserResponse($request->user())
        ]);
    }

    // ... (Se mantienen los otros métodos como enableTwoFactorAuth, etc., ya que no usan JWT)

    private function formatUserResponse(User $user): array
    {
        return [
            'id' => $user->id,
            'dni' => $user->dni,
            'email' => $user->email,
            'tipo' => $user->tipo,
            'tipo_display' => $this->getTipoDisplay($user->tipo),
            'has_2fa' => $user->hasTwoFactorEnabled(),
            'is_admin_principal' => $user->isAdminPrincipal(),
            'is_admin_secundario' => $user->isAdminSecundario(),
            'verificado' => $user->verificado,
        ];
    }

    // MÉTODOS DE EMAIL SEGÚN ESPECIFICACIÓN TXT
    
    private function enviarEmailBienvenida($user, $registroNacimiento = null)
    {
        try {
            $nombre = $registroNacimiento ? $registroNacimiento->nom_nac : $user->email;
            
            $details = [
                'nombre' => $nombre,
                'email' => $user->email,
                'verification_url' => url("/verify-email/{$user->verification_token}"),
                'dni' => $user->dni,
                'tipo_registro' => 'automatico'
            ];
            
            Mail::to($user->email)->send(new \App\Mail\EmailVerification($user, $details['verification_url'], $details));
            
            $this->logAuditoria($user->id, 'EMAIL_SENT', 'Email de bienvenida enviado para registro automático', [
                'email' => $user->email,
                'tipo' => 'bienvenida_automatico'
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error al enviar email de bienvenida: ' . $e->getMessage());
        }
    }

    private function enviarEmailRevision($request)
    {
        try {
            $details = [
                'email' => $request->email,
                'dni' => $request->dni,
                'telefono' => $request->telefono,
                'tipo_registro' => 'manual',
                'fecha_solicitud' => now()->format('Y-m-d H:i:s')
            ];
            
            Mail::to($request->email)->send(new \App\Mail\RevisionSolicitud($details));
            
            $this->logAuditoria(null, 'EMAIL_SENT', 'Email de revisión enviado para registro manual', [
                'email' => $request->email,
                'dni' => $request->dni,
                'tipo' => 'revision_manual'
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error al enviar email de revisión: ' . $e->getMessage());
        }
    }

    // El resto de los métodos de ayuda y de la clase se mantienen igual
    public function enableTwoFactorAuth(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'error' => 'La autenticación en dos pasos ya está activada'
            ], 400);
        }

        try {
            $secret = $user->generateTwoFactorSecret();
            $google2fa = new Google2FA();

            $qrCodeUrl = $google2fa->getQRCodeUrl(
                config('app.name'),
                $user->email,
                $secret
            );

            $this->logAuditoria($user->id, '2FA_ENABLED', '2FA habilitado - QR generado', $request);

            return response()->json([
                'success' => true,
                'secret' => $secret,
                'qr_code_url' => $qrCodeUrl,
                'recovery_codes' => $user->getRecoveryCodes(),
                'message' => 'Escanea el código QR con tu aplicación autenticadora'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al habilitar 2FA: ' . $e->getMessage()
            ], 500);
        }
    }

    public function confirmTwoFactorAuth(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Código inválido'
            ], 422);
        }

        $user = $request->user();

        if ($user->verifyTwoFactorCode($request->code)) {
            $user->confirmTwoFactorAuth();

            $this->logAuditoria($user->id, '2FA_CONFIRMED', '2FA confirmado exitosamente', $request);

            return response()->json([
                'success' => true,
                'message' => 'Autenticación en dos pasos activada correctamente',
                'recovery_codes' => $user->getRecoveryCodes()
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'Código de verificación incorrecto'
        ], 401);
    }

    public function disableTwoFactorAuth(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->hasTwoFactorEnabled()) {
            return response()->json([
                'success' => false,
                'error' => 'La autenticación en dos pasos no está activada'
            ], 400);
        }

        $user->disableTwoFactorAuth();

        $this->logAuditoria($user->id, '2FA_DISABLED', '2FA deshabilitado', $request);

        return response()->json([
            'success' => true,
            'message' => 'Autenticación en dos pasos desactivada correctamente'
        ]);
    }

    public function verifyEmail(Request $request, $token): JsonResponse
    {
        $user = User::where('verification_token', $token)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => 'Token de verificación inválido'
            ], 404);
        }

        $user->update([
            'verificado' => true,
            'email_verified_at' => now(),
            'verification_token' => null
        ]);

        $this->logAuditoria($user->id, 'EMAIL_VERIFIED', 'Email verificado exitosamente', $request);

        return response()->json([
            'success' => true,
            'message' => 'Email verificado exitosamente. Ya puede iniciar sesión.'
        ]);
    }

    private function getTipoDisplay(string $tipo): string
    {
        switch ($tipo) {
            case 'usuario':
                return 'Usuario Normal';
            case 'admin_secundario':
                return 'Administrador Secundario';
            case 'admin_principal':
                return 'Administrador Principal';
            default:
                return $tipo;
        }
    }

    private function logAuditoria($userId, $accion, $descripcion, Request $request): void
    {
        if (!$userId) return;
        try {
            Auditoria::create([
                'accion' => $accion,
                'descripcion' => $descripcion,
                'tabla_afectada' => 'users',
                'registro_id' => $userId,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() ?? 'Desconocido',
                'user_id' => $userId,
            ]);

            // Registrar también en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSystemEvent(
                'AUDITORIA_AUTH',
                $accion,
                $descripcion,
                $userId,
                $request->ip()
            );
        } catch (\Exception $e) {
            Log::error('Error en auditoría: ' . $e->getMessage());
            // Registrar en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSecurityEvent(
                'ERROR_AUDITORIA',
                'Error al registrar auditoría: ' . $e->getMessage(),
                $userId,
                $request->ip(),
                $request->userAgent()
            );
        }
    }

    public function createToken(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['success' => false, 'error' => 'Credenciales incorrectas'], 401);
        }

        $token = $user->createToken($request->device_name);

        $this->logAuditoria($user->id, 'TOKEN_CREATED', 'Token de API creado para ' . $request->device_name, $request);

        return response()->json([
            'success' => true,
            'token' => $token->plainTextToken,
        ]);
    }

    public function getFrontendRoute(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => 'Usuario no autenticado'
            ], 401);
        }

        // POR SEGURIDAD: Todos los usuarios inician en modo ciudadano por defecto
        // El cambio a modo admin debe ser explícito por parte del usuario
        $route = '/user/dashboard';

        return response()->json([
            'success' => true,
            'route' => $route,
            'user' => [
                'id' => $user->id,
                'dni' => $user->dni,
                'email' => $user->email,
                'tipo' => $user->tipo,
                'tipo_display' => $this->getTipoDisplay($user->tipo),
                'has_2fa' => $user->hasTwoFactorEnabled(),
                'is_admin_principal' => $user->isAdminPrincipal(),
                'is_admin_secundario' => $user->isAdminSecundario(),
                'verificado' => $user->verificado,
                'modo_activo' => $user->modo_activo ?? 'ciudadano', // Asegurar que tenga un modo definido
                'puede_ser_admin' => $user->isAdmin() // Si puede cambiar a modo admin
            ]
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Usuario no autenticado'], 401);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => ['required', 'string', 'min:12', 'confirmed', new PasswordPolicy()],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos'], 422);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['success' => false, 'error' => 'Contraseña actual incorrecta'], 400);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        // Log de auditoría
        Auditoria::create([
            'usuario_id' => $user->id,
            'accion' => 'CAMBIO_CONTRASEÑA',
            'descripcion' => 'Usuario cambió su contraseña',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(['success' => true, 'message' => 'Contraseña cambiada exitosamente']);
    }

    public function changeEmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Usuario no autenticado'], 401);
        }

        $validator = Validator::make($request->all(), [
            'new_email' => 'required|email|unique:users,email,' . $user->id,
            'confirm_email' => 'required|email|same:new_email',
            'current_password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()->first()], 422);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['success' => false, 'error' => 'Contraseña incorrecta'], 400);
        }

        $oldEmail = $user->email;
        $user->update(['email' => $request->new_email, 'email_verified_at' => null]);

        // Generar token de verificación para el nuevo email
        $verificationToken = Str::random(64);
        $user->update(['verification_token' => $verificationToken]);

        // Enviar email de verificación al nuevo email
        try {
            Mail::send('emails.verify-new-email', [
                'user' => $user,
                'token' => $verificationToken
            ], function ($message) use ($user) {
                $message->to($user->email)->subject('Verifica tu nuevo email - Registro Civil');
            });
        } catch (\Exception $e) {
            Log::error('Error sending verification email: ' . $e->getMessage());
        }

        // Log de auditoría
        Auditoria::create([
            'usuario_id' => $user->id,
            'accion' => 'CAMBIO_EMAIL',
            'descripcion' => "Email cambiado de {$oldEmail} a {$request->new_email}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json(['success' => true, 'message' => 'Email cambiado. Revisa tu nuevo email para verificar.']);
    }

    public function verifyPassword(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Usuario no autenticado'], 401);
        }

        $validator = Validator::make($request->all(), [
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()->first()], 422);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['success' => false, 'error' => 'Contraseña incorrecta'], 400);
        }

        return response()->json(['success' => true, 'message' => 'Contraseña verificada']);
    }

    public function checkEmailExists(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Email inválido'], 422);
        }

        $exists = User::where('email', $request->email)->exists();

        return response()->json([
            'success' => true,
            'exists' => $exists,
            'message' => $exists ? 'El gmail ya ha sido utilizado.' : 'Email disponible.'
        ]);
    }

    public function checkDniExists(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'DNI inválido'], 422);
        }

        $dniHash = hash('sha256', $request->dni);
        $exists = User::where('dni_hash', $dniHash)->exists();

        return response()->json([
            'success' => true,
            'exists' => $exists,
            'message' => $exists ? 'Ya existe una cuenta registrada con este DNI.' : 'DNI disponible.'
        ]);
    }

    public function checkPhoneExists(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'telefono' => 'required|string|regex:/^[0-9+\-\s\(\)]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Teléfono inválido'], 422);
        }

        $exists = User::where('telefono', $request->telefono)->exists();

        return response()->json([
            'success' => true,
            'exists' => $exists,
            'message' => $exists ? 'El numero telefonico ya es utilizado.' : 'Teléfono disponible.'
        ]);
    }


}