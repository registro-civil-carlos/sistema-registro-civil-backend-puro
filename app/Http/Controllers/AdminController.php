<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Auditoria;
use App\Models\RiskAnalysis;
use App\Services\AdvancedLoggerService;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\AdminRecoveryToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Services\RiskAnalysisService;

class AdminController extends Controller
{
    private RiskAnalysisService $riskAnalysisService;

    public function __construct(RiskAnalysisService $riskAnalysisService)
    {
        $this->riskAnalysisService = $riskAnalysisService;
    }
    public function requestAdminRecovery(Request $request)
    {
        $user = $request->user();
        if (!$user->isAdminPrincipal()) {
            return response()->json(['success' => false, 'error' => 'Acceso denegado'], 403);
        }

        $token = Str::random(64);
        $expiracion = now()->addMinutes(20);

        $recovery = AdminRecoveryToken::create([
            'admin_principal_id' => $user->id,
            'token' => $token,
            'expiracion' => $expiracion,
        ]);

        // Enviar email a todos los admin_secundario con enlace a votar
        // ... (simulado)

        $this->logAuditoria($user->id, 'RECUPERACION_ADMIN_SOLICITADA', 'Recuperación de admin principal iniciada', $request);
        return response()->json(['success' => true, 'message' => 'Solicitud de recuperación enviada a administradores secundarios.']);
    }

    public function voteAdminRecovery(Request $request)
    {
        $user = $request->user();
        if (!$user->isAdminSecundario()) {
            return response()->json(['success' => false, 'error' => 'Solo admins secundarios pueden votar'], 403);
        }

        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'voto' => 'required|boolean',
        ]);
        if ($validator->fails()) return response()->json(['success' => false, 'error' => 'Datos inválidos'], 422);

        $recovery = AdminRecoveryToken::where('token', $request->token)->first();
        if (!$recovery || $recovery->isExpirado()) {
            return response()->json(['success' => false, 'error' => 'Token inválido o expirado'], 400);
        }

        if ($recovery->adminYaVoto($user->id)) {
            return response()->json(['success' => false, 'error' => 'Ya ha votado'], 400);
        }

        $recovery->registrarVoto($user->id, $request->voto);
        $this->logAuditoria($user->id, 'VOTO_RECUPERACION_ADMIN', 'Voto emitido: ' . ($request->voto ? 'A favor' : 'En contra'), $request);

        if ($recovery->isAprobado()) {
            // Generar nuevo token de recuperación para el admin principal
            // Enviar email al admin principal con enlace para restablecer contraseña
        }

        return response()->json(['success' => true, 'message' => 'Voto registrado exitosamente']);
    }
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $stats = [
            'total_usuarios' => User::where('tipo', 'usuario')->count(),
            'total_registros' => \App\Models\RegistroNacimiento::where('activo', true)->count() + 
                               \App\Models\RegistroMatrimonio::where('activo', true)->count() + 
                               \App\Models\RegistroDefuncion::where('activo', true)->count() + 
                               \App\Models\RegistroAtencion::where('activo', true)->count(),
            'busquedas_hoy' => Auditoria::where(function($query) {
                $query->where('accion', 'BUSQUEDA_PUBLICA')
                      ->orWhere('accion', 'BUSQUEDA_AVANZADA');
            })
                ->whereDate('created_at', today())
                ->count(),
            'admin_secundarios' => User::where('tipo', 'admin_secundario')->count(),
            'usuarios_pendientes' => \App\Models\DniPendiente::where('estado', 'pendiente_aprobacion')->count(),
        ];

        $actividad_reciente = Auditoria::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($audit) {
                return [
                    'accion' => $audit->accion,
                    'descripcion' => $audit->descripcion,
                    'usuario' => $audit->user ? $audit->user->dni_enmascarado : 'Sistema',
                    'fecha' => $audit->created_at->format('d/m/Y H:i'),
                    'ip' => $audit->ip_address
                ];
            });

        return response()->json([
            'success' => true,
            'user' => [
                'dni' => $user->dni_enmascarado,
                'email' => $user->email,
                'tipo' => $user->tipo,
                'nombre' => 'Administrador del Sistema'
            ],
            'stats' => $stats,
            'actividad_reciente' => $actividad_reciente
        ]);
    }

    public function createUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|unique:users',
            'email' => 'required|email|unique:users',
            'telefono' => 'required|string|max:15',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $password = Str::random(12); // Contraseña temporal

            $user = User::create([
                'dni' => $request->dni,
                'email' => $request->email,
                'telefono' => $request->telefono,
                'password' => Hash::make($password),
                'tipo' => 'usuario',
                'verificado' => true, // Verificado automáticamente por admin
                'email_verified_at' => now(),
            ]);

            // Aquí enviarías el email con las credenciales
            // Mail::to($user->email)->send(new UserCreatedEmail($user, $password));

            $this->logAuditoria($request->user()->id, 'CREATE_USER', 'Usuario creado: ' . $user->dni_enmascarado, $request);

            return response()->json([
                'success' => true,
                'message' => 'Usuario creado exitosamente',
                'user' => [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'password_temporal' => $password // Solo para respuesta, en producción no enviar
                ]
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'CREATE_USER_ERROR', 'Error al crear usuario: ' . $e->getMessage(), $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al crear usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createAdminSecundario(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Solo el admin principal puede crear administradores secundarios'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'metodo' => 'required|in:activar_existente,crear_nuevo',
            'motivo' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            if ($request->metodo === 'activar_existente') {
                // Nuevo método: activar permisos para usuario existente
                return $this->activarPermisosAdmin($request);
            }

            // Método tradicional: crear nuevo admin secundario (solo para casos especiales)
            $dniHash = hash('sha256', $request->dni);
            if (User::where('dni_hash', $dniHash)->exists()) {
                return response()->json([
                    'success' => false, 
                    'error' => 'El DNI ya está registrado. Use el método "activar_existente" para activar permisos.'
                ], 409);
            }

            // Generar correo único para el admin secundario
            $numeroAleatorio = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
            $email = 'admin' . $numeroAleatorio . '@registrocivil.gob';
            
            // Asegurarse de que el correo no exista
            while (User::where('email', $email)->exists()) {
                $numeroAleatorio = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
                $email = 'admin' . $numeroAleatorio . '@registrocivil.gob';
            }

            $user = User::create([
                'dni' => $request->dni,
                'dni_hash' => $dniHash,
                'email' => $email,
                'telefono' => '999999999', // Teléfono por defecto
                'password' => Hash::make('registrocivil123'),
                'tipo' => 'admin_secundario',
                'verificado' => true,
                'verification_token' => null,
                'modo_activo' => 'ciudadano', // Inicia en modo ciudadano
            ]);

            $this->logAuditoria($request->user()->id, 'CREATE_ADMIN_SECUNDARIO_NUEVO', 'Admin secundario creado directamente: ' . $user->dni_enmascarado . ' con email: ' . $email . '. Motivo: ' . $request->motivo, $request);

            return response()->json([
                'success' => true,
                'message' => 'Administrador secundario creado exitosamente',
                'admin' => [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'telefono' => $user->telefono,
                    'tipo' => $user->tipo,
                    'modo_activo' => $user->modo_activo,
                    'password_default' => 'registrocivil123',
                    'nota' => 'El usuario puede cambiar entre modo ciudadano y administrador'
                ]
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'CREATE_ADMIN_SECUNDARIO_ERROR', 'Error al crear admin secundario: ' . $e->getMessage(), $request);
            return \App\Services\SecureErrorService::handleException($e, 'admin');
        }
    }

    public function listUsers(Request $request): JsonResponse
    {
        $tipo = $request->get('tipo', 'usuario');
        $page = $request->get('page', 1);
        $perPage = 15;

        $users = User::where('tipo', $tipo)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                    'verificado' => $user->verificado,
                    'ultimo_login' => $user->last_login_at?->format('d/m/Y H:i'),
                    'creado' => $user->created_at->format('d/m/Y H:i')
                ];
            }),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'total_pages' => $users->lastPage(),
                'total_users' => $users->total()
            ]
        ]);
    }

    /**
     * Listar usuarios con registro completado
     */
    public function listUsuariosCompletados(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $perPage = 15;

        $users = User::where('estado_registro', 'activo')
            ->where('tipo', 'usuario')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                    'verificado' => $user->verificado,
                    'ultimo_login' => $user->last_login_at?->format('d/m/Y H:i'),
                    'creado' => $user->created_at->format('d/m/Y H:i')
                ];
            }),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'total_pages' => $users->lastPage(),
                'total_users' => $users->total()
            ]
        ]);
    }

    public function listAdmins(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Solo el admin principal puede ver la lista de administradores'
            ], 403);
        }

        $tipo = $request->get('tipo', 'admin_secundario');
        $page = $request->get('page', 1);
        $perPage = 15;

        // Incluir también admin principal en la lista
        $query = User::whereIn('tipo', ['admin_principal', 'admin_secundario']);
        
        if ($tipo !== 'todos') {
            $query->where('tipo', $tipo);
        }

        $admins = $query->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'admins' => $admins->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'dni' => $admin->dni_enmascarado,
                    'email' => $admin->email,
                    'tipo' => $admin->tipo,
                    'verificado' => $admin->verificado,
                    'ultimo_login' => $admin->last_login_at?->format('d/m/Y H:i'),
                    'creado' => $admin->created_at->format('d/m/Y H:i')
                ];
            }),
            'pagination' => [
                'current_page' => $admins->currentPage(),
                'total_pages' => $admins->lastPage(),
                'total_admins' => $admins->total()
            ]
        ]);
    }

    public function auditoria(Request $request): JsonResponse
    {
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 10); // Valor por defecto 10 como solicitado
        
        // Limitar los registros por página a un máximo de 20 como solicitado
        $perPage = min($perPage, 20);

        // Obtener los filtros
        $tipoRegistro = $request->get('tipo_registro', '');
        $tipoDocumento = $request->get('tipo_documento', '');
        $fechaDesde = $request->get('fecha_desde', '');
        $fechaHasta = $request->get('fecha_hasta', '');

        $query = Auditoria::with('user');

        // Aplicar filtros
        if ($tipoRegistro) {
            // Usar coincidencia exacta para mayor precisión
            $query->where('accion', $tipoRegistro);
        }

        if ($tipoDocumento) {
            // Buscar coincidencia exacta en la tabla afectada para mayor precisión
            $query->where('tabla_afectada', $tipoDocumento);
        }

        if ($fechaDesde) {
            $query->whereDate('created_at', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $query->whereDate('created_at', '<=', $fechaHasta);
        }

        // Evitar duplicados: agregar distinct si es necesario (aunque normalmente no debería haber duplicados)
        // Si se requiere evitar duplicados específicos, se puede usar:
        // $query->select('auditoria.*')->distinct()
        
        $auditoria = $query->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'auditoria' => $auditoria->map(function ($audit) {
                return [
                    'id' => $audit->id,
                    'accion' => $audit->accion,
                    'descripcion' => $audit->descripcion,
                    'usuario' => $audit->user ? $audit->user->dni_enmascarado : 'Sistema',
                    'ip' => $audit->ip_address,
                    'fecha' => $audit->created_at->format('d/m/Y H:i:s')
                ];
            }),
            'pagination' => [
                'current_page' => $auditoria->currentPage(),
                'total_pages' => $auditoria->lastPage(),
                'total_registros' => $auditoria->total()
            ]
        ]);
    }

    public function createRegistroNacimiento(Request $request)
    {
        // Validaciones
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nom_nac' => 'required|string|max:30',
            'dni_nac' => 'required|string|digits:8|regex:/^[0-9]+$/',
            'fch_nac' => 'required|date',
            'fch_inscripcion' => 'required|date',
            'anio' => 'required|integer|min:1900|max:' . date('Y'),
            'edad_nac' => 'nullable|integer|min:0|max:150',
            'nom_padre' => 'nullable|string|max:30',
            'dni_padre' => 'nullable|string|digits:8|regex:/^[0-9]+$/',
            'edad_padre' => 'nullable|integer|min:15|max:150',
            'nom_madre' => 'nullable|string|max:30',
            'dni_madre' => 'nullable|string|digits:8|regex:/^[0-9]+$/',
            'edad_madre' => 'nullable|integer|min:15|max:150',
            'n_libro' => 'nullable|string|max:50',
            'n_folio' => 'nullable|string|max:50',
            'observacion' => 'nullable|string|max:500',
            'representante' => 'nullable|required_with:dni_representante,edad_representante|string|max:30',
            'dni_representante' => 'nullable|required_with:representante,edad_representante|string|digits:8|regex:/^[0-9]+$/',
            'edad_representante' => 'nullable|required_with:representante,dni_representante|integer|min:18|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        // Validar condiciones de representante
        $edadPadre = $request->input('edad_padre');
        $edadMadre = $request->input('edad_madre');
        $requiereRepresentante = false;

        if ($edadPadre && $edadPadre < 18) {
            $requiereRepresentante = true;
        }

        if ($edadMadre && $edadMadre < 18) {
            $requiereRepresentante = true;
        }

        if ($requiereRepresentante) {
            if (!$request->has('representante') || !$request->has('dni_representante') || !$request->has('edad_representante')) {
                return response()->json([
                    'success' => false,
                    'error' => 'Se requiere un representante legal mayor de edad ya que al menos uno de los padres es menor de 18 años'
                ], 400);
            }

            if ($request->input('edad_representante') < 18) {
                return response()->json([
                    'success' => false,
                    'error' => 'El representante debe ser mayor de edad (18 años o más)'
                ], 400);
            }
        }

        try {
            $registro = \App\Models\RegistroNacimiento::create([
                'digitador' => $request->user()->dni_enmascarado, // Guardar el DNI del admin que crea
                'anio' => $request->anio,
                'n_libro' => $request->n_libro,
                'n_folio' => $request->n_folio,
                'fch_inscripcion' => $request->fch_inscripcion,
                'nom_nac' => $request->nom_nac,
                'dni_nac' => $request->dni_nac,
                'edad_nac' => $request->edad_nac,
                'fch_nac' => $request->fch_nac,
                'nom_padre' => $request->nom_padre,
                'dni_padre' => $request->dni_padre,
                'edad_padre' => $request->edad_padre,
                'nom_madre' => $request->nom_madre,
                'dni_madre' => $request->dni_madre,
                'edad_madre' => $request->edad_madre,
                'representante' => $request->representante,
                'dni_representante' => $request->dni_representante,
                'edad_representante' => $request->edad_representante,
                'observacion' => $request->observacion,
                'activo' => true
            ]);

            $this->logAuditoria($request->user()->id, 'REGISTRO_NACIMIENTO_CREADO', "Registro de nacimiento creado para: {$request->nom_nac}", $request, 'registros_nacimiento');

            return response()->json([
                'success' => true,
                'message' => 'Registro de nacimiento creado exitosamente',
                'registro' => $registro
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'REGISTRO_NACIMIENTO_ERROR', "Error al crear registro de nacimiento: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al crear registro de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createRegistroMatrimonio(Request $request)
    {
        // Validaciones
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nom_novio' => 'required|string|max:30',
            'dni_novio' => 'required|string|digits:8|regex:/^[0-9]+$/',
            'fch_matrimonio' => 'required|date',
            'fch_inscripcion' => 'required|date',
            'anio' => 'required|integer|min:1900|max:' . date('Y'),
            'edad_novio' => 'nullable|integer|min:15|max:150',
            'nom_novia' => 'required|string|max:30',
            'dni_novia' => 'required|string|digits:8|regex:/^[0-9]+$/',
            'edad_novia' => 'nullable|integer|min:15|max:150',
            'n_libro' => 'nullable|string|max:50',
            'n_folio' => 'nullable|string|max:50',
            'observacion' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $registro = \App\Models\RegistroMatrimonio::create([
                'digitador' => $request->user()->dni_enmascarado, // Guardar el DNI del admin que crea
                'anio' => $request->anio,
                'n_libro' => $request->n_libro,
                'n_folio' => $request->n_folio,
                'fch_inscripcion' => $request->fch_inscripcion,
                'fch_matrimonio' => $request->fch_matrimonio,
                'nom_novio' => $request->nom_novio,
                'dni_novio' => $request->dni_novio,
                'edad_novio' => $request->edad_novio,
                'nom_novia' => $request->nom_novia,
                'dni_novia' => $request->dni_novia,
                'edad_novia' => $request->edad_novia,
                'observacion' => $request->observacion,
                'activo' => true
            ]);

            $this->logAuditoria($request->user()->id, 'REGISTRO_MATRIMONIO_CREADO', "Registro de matrimonio creado para: {$request->nom_novio} y {$request->nom_novia}", $request, 'registros_matrimonio');

            return response()->json([
                'success' => true,
                'message' => 'Registro de matrimonio creado exitosamente',
                'registro' => $registro
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'REGISTRO_MATRIMONIO_ERROR', "Error al crear registro de matrimonio: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al crear registro de matrimonio: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createRegistroDefuncion(Request $request)
    {
        // Validaciones
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'nom_difunto' => 'required|string|max:30',
            'dni_difunto' => 'required|string|digits:8|regex:/^[0-9]+$/',
            'fch_defuncion' => 'required|date',
            'fch_inscripcion' => 'required|date',
            'anio' => 'required|integer|min:1900|max:' . date('Y'),
            'edad_difunto' => 'nullable|integer|min:0|max:150',
            'n_libro' => 'nullable|string|max:50',
            'n_folio' => 'nullable|string|max:50',
            'observacion' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $registro = \App\Models\RegistroDefuncion::create([
                'digitador' => $request->user()->dni_enmascarado, // Guardar el DNI del admin que crea
                'anio' => $request->anio,
                'n_libro' => $request->n_libro,
                'n_folio' => $request->n_folio,
                'fch_defuncion' => $request->fch_defuncion,
                'fch_inscripcion' => $request->fch_inscripcion,
                'nom_difunto' => $request->nom_difunto,
                'dni_difunto' => $request->dni_difunto,
                'edad_difunto' => $request->edad_difunto,
                'observacion' => $request->observacion,
                'activo' => true
            ]);

            $this->logAuditoria($request->user()->id, 'REGISTRO_DEFUNCION_CREADO', "Registro de defunción creado para: {$request->nom_difunto}", $request, 'registros_defuncion');

            return response()->json([
                'success' => true,
                'message' => 'Registro de defunción creado exitosamente',
                'registro' => $registro
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'REGISTRO_DEFUNCION_ERROR', "Error al crear registro de defunción: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al crear registro de defunción: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createRegistroAtencion(Request $request)
    {
        // Validaciones
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'solicitante' => 'required|string|max:50',
            'dni_ruc' => 'required|string|regex:/^[0-9]{8}$|^[0-9]{11}$/',
            'anio' => 'required|integer|min:1900|max:' . date('Y'),
            'fecha' => 'required|date',
            'trabajador' => 'nullable|string|max:50',
            'n_trabajador' => 'nullable|string|max:20',
            'expediente' => 'nullable|string|max:50',
            'recibo' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $registro = \App\Models\RegistroAtencion::create([
                'anio' => $request->anio,
                'n' => $request->n,
                'fecha' => $request->fecha,
                'trabajador' => $request->trabajador,
                'n_trabajador' => $request->n_trabajador,
                'solicitante' => $request->solicitante,
                'dni_ruc' => $request->dni_ruc,
                'expediente' => $request->expediente,
                'recibo' => $request->recibo,
                'activo' => true
            ]);

            $this->logAuditoria($request->user()->id, 'REGISTRO_ATENCION_CREADO', "Registro de atención creado para: {$request->solicitante}", $request, 'registros_atencion');

            return response()->json([
                'success' => true,
                'message' => 'Registro de atención creado exitosamente',
                'registro' => $registro
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'REGISTRO_ATENCION_ERROR', "Error al crear registro de atención: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al crear registro de atención: ' . $e->getMessage()
            ], 500);
        }
    }

    private function logAuditoria($userId, $accion, $descripcion, Request $request, $tablaAfectada = null): void
    {
        try {
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $eventoDuplicado = Auditoria::where('user_id', $userId)
                ->where('accion', $accion)
                ->where('descripcion', $descripcion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                Auditoria::create([
                    'accion' => $accion,
                    'descripcion' => $descripcion,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $userId,
                    'tabla_afectada' => $tablaAfectada,
                ]);
                
                // Registrar también en el sistema avanzado de logs
                $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
                $advancedLoggerService->logSystemEvent(
                    'AUDITORIA_ADMIN',
                    $accion,
                    $descripcion,
                    $userId,
                    $request->ip()
                );
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error al registrar auditoría: ' . $e->getMessage());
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

    // --- Gestión de Análisis de Riesgo ---

    public function getIpsActivas(Request $request): JsonResponse
    {
        try {
            // Obtener IPs activas: las que tienen historial pero no están bloqueadas
            $blockedIPs = RiskAnalysis::where('is_blocked', true)
                ->where(function($q) {
                    $q->whereNull('block_expires_at')
                      ->orWhere('block_expires_at', '>', now());
                })
                ->pluck('ip_address')
                ->toArray();

            $ipsActivas = Auditoria::select('ip_address')
                ->selectRaw('MAX(created_at) as ultima_actividad')
                ->selectRaw('COUNT(*) as total_busquedas')
                ->whereNotIn('ip_address', $blockedIPs)
                ->groupBy('ip_address')
                ->orderBy('ultima_actividad', 'desc')
                ->get()
                ->map(function($item) {
                    return [
                        'ip' => $item->ip_address ?? 'unknown',
                        'ultima_actividad' => $item->ultima_actividad ?? now(),
                        'total_busquedas' => $item->total_busquedas ?? 0
                    ];
                });

            return response()->json(['success' => true, 'data' => $ipsActivas]);
        } catch (\Exception $e) {
            \Log::error('Error en getIpsActivas: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Error interno del servidor'], 500);
        }
    }

    public function getIpsBloqueadas(Request $request): JsonResponse
    {
        $ips = RiskAnalysis::where('is_blocked', true)
                           ->where(function($query) {
                               $query->whereNull('block_expires_at')
                                     ->orWhere('block_expires_at', '>', now());
                           })
                           ->orderBy('last_activity', 'desc')
                           ->get();
        return response()->json(['success' => true, 'data' => $ips]);
    }

    public function getHistorialPorIp(Request $request, string $ip): JsonResponse
    {
        // Obtener historial de auditoría para esa IP
        $historial = Auditoria::where('ip_address', $ip)
                              ->orderBy('created_at', 'desc')
                              ->limit(50)
                              ->get();
        return response()->json(['success' => true, 'data' => $historial]);
    }

    public function bloquearIp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ip' => 'required|ip',
            'motivo' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos', 'errors' => $validator->errors()], 422);
        }

        // Crear o actualizar el análisis de riesgo para esta IP con bloqueo manual
        $riskAnalysis = RiskAnalysis::firstOrCreate(
            ['ip_address' => $request->ip],
            [
                'user_agent' => 'Manual Block by Admin',
                'user_id' => $request->user()->id,
                'last_activity' => now(),
            ]
        );
        
        $riskAnalysis->update([
            'is_blocked' => true,
            'block_reason' => $request->motivo,
            'block_expires_at' => null, // Bloqueo manual indefinido
            'risk_score' => 20 // Puntaje máximo
        ]);

        // Registrar en auditoría
        $this->logAuditoria($request->user()->id, 'IP_BLOQUEADA_MANUAL', "IP {$request->ip} bloqueada manualmente: {$request->motivo}", $request);

        return response()->json(['success' => true, 'message' => 'IP bloqueada exitosamente.']);
    }

    public function desbloquearIp(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ip' => 'required|ip',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos', 'errors' => $validator->errors()], 422);
        }

        // Actualizar el análisis de riesgo para quitar el bloqueo
        $riskAnalysis = RiskAnalysis::where('ip_address', $request->ip)->first();
        
        if ($riskAnalysis) {
            $riskAnalysis->update([
                'is_blocked' => false,
                'block_reason' => null,
                'block_expires_at' => null,
                'risk_score' => max(0, $riskAnalysis->risk_score - 5) // Reducir puntaje
            ]);
        }

        // Registrar en auditoría
        $this->logAuditoria($request->user()->id, 'IP_DESBLOQUEADA_MANUAL', "IP {$request->ip} desbloqueada manualmente", $request);

        return response()->json(['success' => true, 'message' => 'IP desbloqueada exitosamente.']);
    }

    // === NUEVO SISTEMA DE ACTIVACIÓN DE PERMISOS ADMIN ===

    /**
     * Activar permisos de administrador para un usuario ya verificado
     * Siguiendo el nuevo sistema de registro seguro y dual
     */
    public function activarPermisosAdmin(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Solo el admin principal puede activar permisos de administrador'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'motivo' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Buscar usuario por DNI usando el hash para seguridad
            $dniHash = hash('sha256', $request->dni);
            $user = User::where('dni_hash', $dniHash)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario no encontrado con el DNI proporcionado'
                ], 404);
            }

            // Verificar que el usuario esté verificado y sea de tipo 'usuario'
            if (!$user->verificado) {
                return response()->json([
                    'success' => false,
                    'error' => 'El usuario debe estar verificado antes de activar permisos de administrador'
                ], 400);
            }

            if ($user->tipo !== 'usuario') {
                return response()->json([
                    'success' => false,
                    'error' => 'Solo se pueden activar permisos para usuarios de tipo "usuario"'
                ], 400);
            }

            if ($user->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'error' => 'El usuario ya tiene permisos de administrador'
                ], 400);
            }

            // Activar permisos de administrador secundario
            $user->update([
                'tipo' => 'admin_secundario',
                'modo_activo' => 'ciudadano', // Inicia en modo ciudadano por defecto
            ]);

            // Registrar en auditoría
            $this->logAuditoria(
                $request->user()->id, 
                'ACTIVAR_PERMISOS_ADMIN', 
                "Permisos de admin activados para usuario: {$user->dni_enmascarado}. Motivo: {$request->motivo}", 
                $request
            );

            return response()->json([
                'success' => true,
                'message' => 'Permisos de administrador activados exitosamente',
                'user' => [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                    'modo_activo' => $user->modo_activo,
                    'mensaje' => 'El usuario ahora puede cambiar entre modo ciudadano y administrador'
                ]
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'ACTIVAR_PERMISOS_ADMIN_ERROR', "Error al activar permisos: {$e->getMessage()}", $request);
            return \App\Services\SecureErrorService::handleException($e, 'admin');
        }
    }

    /**
     * Buscar usuario por DNI para activación de permisos
     * Permite verificar si un usuario es elegible para activación
     */
    public function buscarUsuarioParaActivacion(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'DNI inválido'
            ], 422);
        }

        try {
            $dniHash = hash('sha256', $request->dni);
            $user = User::where('dni_hash', $dniHash)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                    'verificado' => $user->verificado,
                    'modo_activo' => $user->modo_activo,
                    'ultimo_login' => $user->last_login_at?->format('d/m/Y H:i'),
                    'creado' => $user->created_at->format('d/m/Y H:i'),
                    'puede_ser_activado' => $user->tipo === 'usuario' && $user->verificado && !$user->isAdmin()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al buscar usuario'
            ], 500);
        }
    }

    /**
     * Listar usuarios elegibles para activación de permisos admin
     */
    public function listarUsuariosElegibles(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        $page = $request->get('page', 1);
        $perPage = 15;
        $search = $request->get('search', '');

        $query = User::where('tipo', 'usuario')
                    ->where('verificado', true)
                    ->whereNotIn('tipo', ['admin_principal', 'admin_secundario']);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhereHas('auditorias', function($subQ) use ($search) {
                      $subQ->where('descripcion', 'like', "%{$search}%");
                  });
            });
        }

        $users = $query->orderBy('created_at', 'desc')
                      ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'dni' => $user->dni_enmascarado,
                    'email' => $user->email,
                    'tipo' => $user->tipo,
                    'verificado' => $user->verificado,
                    'modo_activo' => $user->modo_activo,
                    'ultimo_login' => $user->last_login_at?->format('d/m/Y H:i'),
                    'creado' => $user->created_at->format('d/m/Y H:i'),
                    'puede_ser_activado' => true
                ];
            }),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'total_pages' => $users->lastPage(),
                'total_users' => $users->total()
            ]
        ]);
    }

    // === ENDPOINTS PARA DNIs PENDIENTES (NUEVO SISTEMA) ===

    /**
     * Listar DNIs pendientes de aprobación según el nuevo sistema integrado
     */
    public function listarDnisPendientes(Request $request): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        $page = $request->get('page', 1);
        $perPage = 15;
        $estado = $request->get('estado', 'todos');

        // Obtener DNIs pendientes de la tabla dni_pendientes
        $query = \App\Models\DniPendiente::query();

        if ($estado !== 'todos') {
            $query->where('estado', $estado);
        }

        // Filtrar por expiración
        $query->where('expires_at', '>', now());

        $pendientes = $query->orderBy('fecha_solicitud', 'asc')
                           ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'pendientes' => $pendientes->map(function ($item) {
                $datos = $item->datos_completos;
                if (is_string($datos)) $datos = json_decode($datos, true);
                
                $dni = $datos['dni'] ?? '****';
                $nombre = $item->nombre ?? ($datos['nombre'] ?? 'Usuario');
                
                return [
                    'id' => $item->id,
                    'nombre' => $nombre,
                    'dni' => substr($dni, 0, 4) . '****',
                    'email' => $item->email,
                    'telefono' => $item->telefono,
                    'fecha_solicitud' => $item->fecha_solicitud->format('d/m/Y H:i'),
                    'tiempo_restante' => $item->expires_at->diffForHumans(now()),
                    'estado' => $item->estado,
                    'expira_en' => $item->expires_at->format('d/m/Y H:i'),
                    'motivo_rechazo' => $item->motivo_rechazo,
                    'requiere_foto_dni' => $item->estado === 'en_revision'
                ];
            }),
            'pagination' => [
                'current_page' => $pendientes->currentPage(),
                'total_pages' => $pendientes->lastPage(),
                'total_pendientes' => $pendientes->total()
            ],
            'estados_disponibles' => [
                'pendiente' => 'Pendiente de procesamiento',
                'en_revision' => 'En revisión (requiere foto DNI)',
                'aprobado' => 'Aprobado',
                'rechazado' => 'Rechazado'
            ]
        ]);
    }

    /**
     * Ver detalles de un DNI pendiente
     */
    public function verDetallesDniPendiente(Request $request, $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        \Illuminate\Support\Facades\Log::info('Ver detalles DNI pendiente ID: ' . $id);

        try {
            $dniPendiente = \App\Models\DniPendiente::findOrFail($id);
            $datos = $dniPendiente->datos_completos;
            if (is_string($datos)) {
                $datos = json_decode($datos, true);
                if (!is_array($datos) && is_string($datos)) {
                    $datos = json_decode($datos, true);
                }
            }

            // Marcar como "en revisión" si está pendiente
            if ($dniPendiente->estado === 'pendiente') {
                $dniPendiente->update(['estado' => 'en_revision']);
            }
            
            // Generar URLs firmadas temporales para documentos (validez 30 minutos)
            // Usamos URL::temporarySignedRoute para generar un link que funciona sin token Bearer
            $documentos = [];
            if ($dniPendiente->documento_pdf_path) {
                $filename = basename($dniPendiente->documento_pdf_path);
                $documentos['pdf'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'files.signed', now()->addMinutes(30), ['filename' => $filename]
                );
            }
            if ($dniPendiente->documento_frontal_path) {
                $filename = basename($dniPendiente->documento_frontal_path);
                $documentos['frontal'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'files.signed', now()->addMinutes(30), ['filename' => $filename]
                );
            }
            if ($dniPendiente->documento_reverso_path) {
                $filename = basename($dniPendiente->documento_reverso_path);
                $documentos['reverso'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'files.signed', now()->addMinutes(30), ['filename' => $filename]
                );
            }

            return response()->json([
                'success' => true,
                'detalles' => [
                    'id' => $dniPendiente->id,
                    'dni' => $datos['dni'] ?? '****',
                    'email' => $dniPendiente->email,
                    'telefono' => $dniPendiente->telefono,
                    'fecha_solicitud' => $dniPendiente->fecha_solicitud->format('d/m/Y H:i'),
                    'expira_en' => $dniPendiente->expires_at->format('d/m/Y H:i'),
                    'estado' => $dniPendiente->estado,
                    'motivo_rechazo' => $dniPendiente->motivo_rechazo,
                    'documentos' => $documentos,
                    'requiere_foto_dni' => $dniPendiente->estado === 'en_revision',
                    'tiempo_restante' => $dniPendiente->expires_at->diffForHumans(now())
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'DNI pendiente no encontrado'
            ], 404);
        }
    }

    /**
     * Aprobar DNI pendiente (integrado con el nuevo sistema)
     */
    public function aprobarDniPendiente(Request $request, $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        try {
            $dniPendiente = \App\Models\DniPendiente::findOrFail($id);

            if ($dniPendiente->estado !== 'pendiente_aprobacion') {
                return response()->json([
                    'success' => false,
                    'error' => 'Esta solicitud no está pendiente de aprobación'
                ], 400);
            }

            $datos = $dniPendiente->datos_completos;
            // Corrección Error 500: Asegurar que datos sea array
            if (is_string($datos)) {
                $datos = json_decode($datos, true);
            }
            if (!is_array($datos)) {
                // Intento de recuperación si el JSON estaba malformado o doblemente codificado
                $datos = json_decode(stripslashes($dniPendiente->datos_completos), true);
            }

            // Verificar que no exista ya un usuario con el mismo DNI
            $dniHash = hash('sha256', $datos['dni']);
            if (\App\Models\User::where('dni_hash', $dniHash)->exists()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Ya existe un usuario con este DNI en el sistema'
                ], 400);
            }

            // Generar token único para establecer contraseña
            $setPasswordToken = \Illuminate\Support\Str::random(64);

            // Actualizar estado del DNI pendiente
            $dniPendiente->update([
                'estado' => 'aprobado',
                'motivo_rechazo' => null,
                'token_confirmacion' => $setPasswordToken, // Reutilizar campo para token de set password
                'expires_at' => now()->addHours(24) // 24 horas para set password
            ]);

            // Enviar email con enlace para establecer contraseña
            $this->enviarEmailSetPassword($dniPendiente->email, $setPasswordToken, $dniPendiente->nombre);

            // Registrar en auditoría
            $this->logAuditoria(
                $request->user()->id,
                'APROBAR_SOLICITUD_REGISTRO',
                "Solicitud de registro aprobada para: {$dniPendiente->email}",
                $request,
                'dni_pendientes'
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud aprobada exitosamente. Se envió email al usuario para establecer contraseña.'
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'APROBAR_SOLICITUD_ERROR', "Error al aprobar solicitud: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al aprobar solicitud de registro'
            ], 500);
        }
    }

    private function enviarEmailSetPassword(string $email, string $token, string $nombre): void
    {
        // URL del frontend (Next.js)
        $baseUrl = env('FRONTEND_URL', 'http://localhost:3000');
        $setPasswordUrl = $baseUrl . '/set-password/' . $token;

        \Illuminate\Support\Facades\Mail::send('emails.set_password', [
            'nombre' => $nombre,
            'url' => $setPasswordUrl
        ], function ($message) use ($email) {
            $message->to($email)
                    ->from('noreply@sistemarc.gob.pe', 'Sistema Nacional de Registro Civil')
                    ->subject('Registro Aprobado - Establezca su Contraseña - Sistema Nacional de Registro Civil');
        });
    }

    private function enviarEmailRechazo(string $email, string $motivo, string $nombre): void
    {
        \Illuminate\Support\Facades\Mail::raw("Estimado {$nombre},\n\nLamentablemente, su solicitud de registro ha sido rechazada.\n\nMotivo: {$motivo}\n\nSi considera que esto es un error o desea más información, puede contactar al soporte técnico.\n\nAtentamente,\nSistema Nacional de Registro Civil", function ($message) use ($email) {
            $message->to($email)
                    ->from('noreply@sistemarc.gob.pe', 'Sistema Nacional de Registro Civil')
                    ->subject('Solicitud de Registro Rechazada - Sistema Nacional de Registro Civil');
        });
    }

    /**
     * Rechazar DNI pendiente
     */
    public function rechazarDniPendiente(Request $request, $id): JsonResponse
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso denegado'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'motivo' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Debe proporcionar un motivo de rechazo válido'
            ], 422);
        }

        // Validar mínimo 50 palabras
        if (str_word_count($request->motivo) < 50) {
            return response()->json([
                'success' => false,
                'error' => 'El motivo debe tener al menos 50 palabras.'
            ], 422);
        }

        try {
            $dniPendiente = \App\Models\DniPendiente::findOrFail($id);

            if ($dniPendiente->estado !== 'pendiente_aprobacion') {
                return response()->json([
                    'success' => false,
                    'error' => 'Esta solicitud no está pendiente de aprobación'
                ], 400);
            }

            $dniPendiente->update([
                'estado' => 'rechazado',
                'motivo_rechazo' => $request->motivo
            ]);

            // Enviar email de rechazo
            $this->enviarEmailRechazo($dniPendiente->email, $request->motivo, $dniPendiente->nombre);

            // Registrar en auditoría
            $this->logAuditoria(
                $request->user()->id,
                'RECHAZAR_SOLICITUD_REGISTRO',
                "Solicitud rechazada. Motivo: {$request->motivo}",
                $request,
                'dni_pendientes'
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud rechazada exitosamente. Se notificó al usuario.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al rechazar DNI pendiente'
            ], 500);
        }
    }

    /**
     * Buscar usuarios para asignar admin secundario
     */
    public function searchUsers(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Solo el admin principal puede buscar usuarios'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'dni' => 'nullable|string|max:20',
            'full_name' => 'nullable|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos de búsqueda inválidos',
                'details' => $validator->errors()
            ], 422);
        }

        $dni = $request->input('dni');
        $fullName = $request->input('full_name');

        if (!$dni && !$fullName) {
            return response()->json([
                'success' => false,
                'error' => 'Debe proporcionar al menos DNI o nombre completo'
            ], 422);
        }

        try {
            $query = User::whereIn('estado_registro', ['pendiente', 'activo']);

            if ($dni) {
                $query->where('dni', 'LIKE', '%' . trim($dni) . '%');
            }

            // Nota: El sistema no tiene campo 'name', buscar por email si se proporciona full_name
            if ($fullName) {
                $query->where('email', 'LIKE', '%' . trim($fullName) . '%');
            }

            $users = $query->select('id', 'dni', 'email', 'tipo as role', 'estado_registro as status')
                           ->limit(50) // Limitar resultados
                           ->get()

                           // Agregar full_name basado en email (temporal)
                           ->map(function ($user) {
                               $user->full_name = $user->email; // Usar email como nombre completo por ahora
                               return $user;
                           });

            // Registrar en auditoría
            $this->logAuditoria(
                $request->user()->id,
                'BUSQUEDA_USUARIOS_ADMIN',
                "Búsqueda de usuarios para asignar admin: DNI={$dni}, Email={$fullName}",
                $request,
                'users'
            );

            return response()->json([
                'success' => true,
                'users' => $users
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'BUSQUEDA_USUARIOS_ERROR', "Error en búsqueda: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al buscar usuarios'
            ], 500);
        }
    }

    /**
     * Asignar o revocar rol de admin secundario
     */
    public function assignAdminSecundario(Request $request): JsonResponse
    {
        if (!$request->user()->isAdminPrincipal()) {
            return response()->json([
                'success' => false,
                'error' => 'Solo el admin principal puede asignar roles'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'action' => 'required|in:assign,revoke'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'details' => $validator->errors()
            ], 422);
        }

        $userId = $request->input('user_id');
        $action = $request->input('action');

        try {
            $user = User::findOrFail($userId);

            // Verificar que el usuario esté en estado válido
            if (!in_array($user->estado_registro, ['pendiente', 'activo'])) {
                return response()->json([
                    'success' => false,
                    'error' => 'El usuario no está en un estado válido para esta acción'
                ], 422);
            }

            $oldRole = $user->tipo;
            $newRole = $action === 'assign' ? 'admin_secundario' : 'usuario';

            // Si está pendiente y se asigna admin, cambiar a activo
            $newStatus = $user->estado_registro;
            if ($user->estado_registro === 'pendiente' && $action === 'assign') {
                $newStatus = 'activo';
            }

            $user->update([
                'tipo' => $newRole,
                'estado_registro' => $newStatus
            ]);

            // Registrar en auditoría
            $this->logAuditoria(
                $request->user()->id,
                'ASIGNAR_ADMIN_SECUNDARIO',
                "Rol cambiado: {$oldRole} -> {$newRole} para usuario ID {$userId}",
                $request,
                'users'
            );

            return response()->json([
                'success' => true,
                'message' => $action === 'assign'
                    ? 'Usuario asignado como admin secundario exitosamente'
                    : 'Rol de admin secundario revocado exitosamente'
            ]);

        } catch (\Exception $e) {
            $this->logAuditoria($request->user()->id, 'ASIGNAR_ADMIN_ERROR', "Error al asignar rol: {$e->getMessage()}", $request);
            return response()->json([
                'success' => false,
                'error' => 'Error al actualizar el rol del usuario'
            ], 500);
        }
    }
}