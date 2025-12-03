<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Services\RiskAnalysisService;
use App\Services\AdvancedLoggerService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\RegistroNacimiento;
use App\Models\RegistroMatrimonio;
use App\Models\RegistroDefuncion;
use App\Models\RegistroAtencion;
use App\Models\DocumentPrice;
use App\Models\PaymentTransaction;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BusquedaController extends Controller
{
    private RiskAnalysisService $riskAnalysisService;

    public function __construct(RiskAnalysisService $riskAnalysisService)
    {
        $this->riskAnalysisService = $riskAnalysisService;
    }

    public function busquedaRapida(Request $request): JsonResponse
    {
        $ip = $request->ip();
        
        // Para búsquedas públicas, no bloqueamos completamente, solo analizamos y advertimos
        
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8|regex:/^[0-9]+$/',
            'nombre' => 'nullable|string|max:100',
            'tipoDocumento' => 'nullable|string|in:nacimiento,matrimonio,defuncion,otros',
        ]);

        if ($validator->fails()) {
            return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'search');
        }

        try {
            $tipoDocumento = $request->tipoDocumento ?? 'nacimiento';
            $registro = null;
            $tipoEncontrado = null;

            switch ($tipoDocumento) {
                case 'nacimiento':
                    $registro = RegistroNacimiento::where('dni_nac', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'nacimiento';
                    break;
                case 'matrimonio':
                    $registro = RegistroMatrimonio::where(function($q) use ($request) {
                        $q->where('dni_novio', $request->dni)->orWhere('dni_novia', $request->dni);
                    })->where('activo', true)->first();
                    $tipoEncontrado = 'matrimonio';
                    break;
                case 'defuncion':
                    $registro = RegistroDefuncion::where('dni_difunto', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'defuncion';
                    break;
                case 'otros':
                    $registro = RegistroAtencion::where('dni_ruc', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'otros';
                    break;
            }

            $exitosa = false;
            if ($registro) {
                // El DNI existe, ahora verificamos el nombre si se proporcionó
                if ($request->has('nombre') && !empty($request->nombre)) {
                    switch ($tipoEncontrado) {
                        case 'nacimiento':
                            $nombreRegistro = $registro->nom_nac;
                            break;
                        case 'matrimonio':
                            // Para matrimonio, verificar si el nombre coincide con novio o novia
                            $dniCoincide = $registro->dni_novio === $request->dni ? 'novio' : 'novia';
                            $nombreRegistro = $dniCoincide === 'novio' ? $registro->nom_novio : $registro->nom_novia;
                            break;
                        case 'defuncion':
                            $nombreRegistro = $registro->nom_difunto;
                            break;
                        case 'otros':
                            $nombreRegistro = $registro->solicitante;
                            break;
                    }
                    if (stripos($nombreRegistro, $request->nombre) !== false) {
                        $exitosa = true;
                    }
                } else {
                    // Si no se provee nombre, encontrar el DNI se considera éxito
                    $exitosa = true;
                }
            }

            // Registrar el resultado en el log de auditoría ANTES de procesar el análisis de riesgo
            $this->logAuditoriaBusqueda($request, $exitosa);

            // Analizar el riesgo de esta búsqueda
            $riskAnalysis = $this->riskAnalysisService->analyzeRequest($request, $exitosa);

            // Devolver la respuesta
            if (!$exitosa) {
                return response()->json([
                    'success' => true,
                    'encontrado' => false,
                    'mensaje' => 'No se encontró ningún registro con los datos proporcionados.',
                ]);
            }

            $datos = [
                'tipoDocumento' => $tipoEncontrado,
            ];

            switch ($tipoEncontrado) {
                case 'nacimiento':
                    $datos = array_merge($datos, [
                        'dni' => $registro->dni_nac_enmascarado,
                        'nombre' => $this->enmascararNombre($registro->nom_nac),
                        'apellido' => '',
                    ]);
                    break;
                case 'matrimonio':
                    $dniCoincide = $registro->dni_novio === $request->dni ? 'novio' : 'novia';
                    $datos = array_merge($datos, [
                        'dni' => $dniCoincide === 'novio' ? $registro->dni_novio_enmascarado : $registro->dni_novia_enmascarado,
                        'nombre' => $this->enmascararNombre($dniCoincide === 'novio' ? $registro->nom_novio : $registro->nom_novia),
                        'apellido' => '',
                        'pareja' => $this->enmascararNombre($dniCoincide === 'novio' ? $registro->nom_novia : $registro->nom_novio),
                    ]);
                    break;
                case 'defuncion':
                    $datos = array_merge($datos, [
                        'dni' => $registro->dni_difunto_enmascarado,
                        'nombre' => $this->enmascararNombre($registro->nom_difunto),
                        'apellido' => '',
                    ]);
                    break;
                case 'otros':
                    $datos = array_merge($datos, [
                        'dni' => $registro->dni_ruc_enmascarado,
                        'nombre' => $this->enmascararNombre($registro->solicitante),
                        'apellido' => '',
                    ]);
                    break;
            }

            $response = [
                'success' => true,
                'encontrado' => true,
                'datos' => $datos,
                'mensaje' => 'Registro encontrado. Para ver información completa inicie sesión.',
            ];

            // Incluir información de riesgo si hay advertencias
            if (isset($riskAnalysis['risk_level']) && in_array($riskAnalysis['risk_level'], ['MEDIUM', 'HIGH', 'CRITICAL'])) {
                $response['advertencia'] = [
                    'bloqueado' => false, // No se bloquea completamente, solo se advierte
                    'tipo' => 'ADVERTENCIA_PRUEBA',
                    'mensaje' => 'Solicitud detectada como sospechosa para DNI ' . substr($request->dni, 0, 2) . '****' . substr($request->dni, -2) . '. Por razones de seguridad, se mostrará información limitada.',
                ];
            }

            return response()->json($response);

        } catch (\Exception $e) {
            return \App\Services\SecureErrorService::handleException($e, 'search');
        }
    }

    public function verificarDniRegistro(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'DNI inválido. Debe tener exactamente 8 dígitos.',
            ], 422);
        }

        try {
            // Verificar si el DNI existe en registros de nacimiento
            $registro = RegistroNacimiento::where('dni_nac', $request->dni)->where('activo', true)->first();

            if (!$registro) {
                return response()->json([
                    'success' => true,
                    'existe' => false,
                    'message' => 'DNI no encontrado en registros de nacimiento',
                ]);
            }

            // Devolver información básica sin datos sensibles
            return response()->json([
                'success' => true,
                'existe' => true,
                'datos_registro' => [
                    'nom_nac' => $registro->nom_nac, // Nombre completo para mostrar en el frontend
                ],
                'message' => 'DNI encontrado en registros de nacimiento',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar DNI',
            ], 500);
        }
    }

    public function getSearchAttemptsLeft(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();
        $attemptsToday = DB::table('auditoria')
            ->where('user_id', $user->id)
            ->where('accion', 'like', 'BUSQUEDA_AVANZADA%')
            ->whereDate('created_at', $today)
            ->count();

        return response()->json([
            'success' => true,
            'attempts_left' => max(0, 5 - $attemptsToday)
        ]);
    }

    public function downloadDocument(Request $request, string $token): \Symfony\Component\HttpFoundation\Response
    {
        Log::info('Intento de descarga', ['token' => $token, 'ip_address' => $request->ip()]);

        // Buscar transacción completada con este token
        $transaction = PaymentTransaction::where('download_token', $token)
            ->where('status', 'completed')
            ->where('completed_at', '>', now()->subHours(24)) // Expira en 24 horas
            ->first();

        if (!$transaction) {
            Log::warning('Transacción no encontrada o expirada', ['token' => $token]);
            abort(404, 'Enlace de descarga expirado o inválido');
        }

        Log::info('Transacción encontrada', [
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'document_type' => $transaction->document_type,
            'record_id' => $transaction->record_id
        ]);

        // Para descargas por token, no requerimos autenticación adicional
        // El token ya valida que el usuario pagó por este documento específico
        // Pero si hay un usuario autenticado, verificamos que coincida
        $user = $request->user();
        if ($user && $user->id !== $transaction->user_id) {
            Log::warning('Usuario autenticado diferente al de la transacción', [
                'token' => $token,
                'authenticated_user_id' => $user->id,
                'transaction_user_id' => $transaction->user_id
            ]);
            // Permitimos la descarga de todos modos, ya que el token es válido
        }

        // Verificar que el token no haya sido usado antes (un solo uso)
        if ($transaction->download_token_used_at) {
            Log::warning('Token ya usado', ['token' => $token, 'used_at' => $transaction->download_token_used_at]);
            abort(410, 'Este enlace ya ha sido utilizado');
        }

        // Marcar token como usado
        $transaction->update(['download_token_used_at' => now()]);
        Log::info('Token marcado como usado', ['token' => $token]);

        // Generar PDF del documento específico
        try {
            $pdf = $this->generarPDFDocumento($transaction->document_type, $transaction->record_id);
            Log::info('PDF generado exitosamente', ['token' => $token]);
            return $pdf->download('documento_completo.pdf');
        } catch (\Exception $e) {
            Log::error('Error al generar PDF', [
                'token' => $token,
                'error' => $e->getMessage(),
                'document_type' => $transaction->document_type,
                'record_id' => $transaction->record_id
            ]);
            abort(500, 'Error al generar el documento');
        }
    }

    private function generarPDFDocumento(string $documentType, int $recordId): \Barryvdh\DomPDF\PDF
    {
        $pdf = app(\Barryvdh\DomPDF\PDF::class);

        // Obtener datos del registro según el tipo
        switch ($documentType) {
            case 'nacimiento':
                $registro = RegistroNacimiento::find($recordId);
                if ($registro) {
                    $html = $this->generarHTMLNacimiento($registro);
                } else {
                    $html = '<h1>Error: Registro no encontrado</h1>';
                }
                break;
            case 'matrimonio':
                $registro = RegistroMatrimonio::find($recordId);
                if ($registro) {
                    $html = $this->generarHTMLMatrimonio($registro);
                } else {
                    $html = '<h1>Error: Registro no encontrado</h1>';
                }
                break;
            case 'defuncion':
                $registro = RegistroDefuncion::find($recordId);
                if ($registro) {
                    $html = $this->generarHTMLDefuncion($registro);
                } else {
                    $html = '<h1>Error: Registro no encontrado</h1>';
                }
                break;
            case 'otros':
                $registro = RegistroAtencion::find($recordId);
                if ($registro) {
                    $html = $this->generarHTMLAtencion($registro);
                } else {
                    $html = '<h1>Error: Registro no encontrado</h1>';
                }
                break;
            default:
                $html = '<h1>Documento de Registro Civil</h1><p>Tipo: ' . $documentType . '</p>';
        }

        $pdf->loadHTML($html);
        $pdf->setPaper('a4', 'portrait');

        return $pdf;
    }

    private function generarHTMLNacimiento(RegistroNacimiento $registro): string
    {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                .field { margin-bottom: 10px; }
                .label { font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>ACTA DE NACIMIENTO</h1>
                <h2>REGISTRO CIVIL NACIONAL</h2>
            </div>
            <div class='field'>
                <span class='label'>Número de Acta:</span> {$registro->n_libro}-{$registro->n_folio}
            </div>
            <div class='field'>
                <span class='label'>Nombre del Nacido:</span> {$registro->nom_nac}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Nacimiento:</span> {$registro->fch_nac->format('d/m/Y')}
            </div>
            <div class='field'>
                <span class='label'>Nombre del Padre:</span> {$registro->nom_padre}
            </div>
            <div class='field'>
                <span class='label'>Nombre de la Madre:</span> {$registro->nom_madre}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Inscripción:</span> {$registro->fch_inscripcion->format('d/m/Y')}
            </div>
        </body>
        </html>
        ";
    }

    private function generarHTMLMatrimonio(RegistroMatrimonio $registro): string
    {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                .field { margin-bottom: 10px; }
                .label { font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>ACTA DE MATRIMONIO</h1>
                <h2>REGISTRO CIVIL NACIONAL</h2>
            </div>
            <div class='field'>
                <span class='label'>Número de Acta:</span> {$registro->n_libro}-{$registro->n_folio}
            </div>
            <div class='field'>
                <span class='label'>Nombre del Novio:</span> {$registro->nom_novio}
            </div>
            <div class='field'>
                <span class='label'>DNI del Novio:</span> {$registro->dni_novio}
            </div>
            <div class='field'>
                <span class='label'>Edad del Novio:</span> {$registro->edad_novio}
            </div>
            <div class='field'>
                <span class='label'>Nombre de la Novia:</span> {$registro->nom_novia}
            </div>
            <div class='field'>
                <span class='label'>DNI de la Novia:</span> {$registro->dni_novia}
            </div>
            <div class='field'>
                <span class='label'>Edad de la Novia:</span> {$registro->edad_novia}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Matrimonio:</span> {$registro->fch_matrimonio->format('d/m/Y')}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Inscripción:</span> {$registro->fch_inscripcion->format('d/m/Y')}
            </div>
        </body>
        </html>
        ";
    }

    private function generarHTMLDefuncion(RegistroDefuncion $registro): string
    {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                .field { margin-bottom: 10px; }
                .label { font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>ACTA DE DEFUNCIÓN</h1>
                <h2>REGISTRO CIVIL NACIONAL</h2>
            </div>
            <div class='field'>
                <span class='label'>Número de Acta:</span> {$registro->n_libro}-{$registro->n_folio}
            </div>
            <div class='field'>
                <span class='label'>Nombre del Difunto:</span> {$registro->nom_difunto}
            </div>
            <div class='field'>
                <span class='label'>DNI del Difunto:</span> {$registro->dni_difunto}
            </div>
            <div class='field'>
                <span class='label'>Edad del Difunto:</span> {$registro->edad_difunto}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Defunción:</span> {$registro->fch_defuncion->format('d/m/Y')}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Inscripción:</span> {$registro->fch_inscripcion->format('d/m/Y')}
            </div>
        </body>
        </html>
        ";
    }

    private function generarHTMLAtencion(RegistroAtencion $registro): string
    {
        return "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
                .field { margin-bottom: 10px; }
                .label { font-weight: bold; }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>REGISTRO DE ATENCIÓN</h1>
                <h2>REGISTRO CIVIL NACIONAL</h2>
            </div>
            <div class='field'>
                <span class='label'>Número:</span> {$registro->n}
            </div>
            <div class='field'>
                <span class='label'>Solicitante:</span> {$registro->solicitante}
            </div>
            <div class='field'>
                <span class='label'>DNI/RUC:</span> {$registro->dni_ruc}
            </div>
            <div class='field'>
                <span class='label'>Expediente:</span> {$registro->expediente}
            </div>
            <div class='field'>
                <span class='label'>Recibo:</span> {$registro->recibo}
            </div>
            <div class='field'>
                <span class='label'>Fecha de Atención:</span> {$registro->fecha->format('d/m/Y')}
            </div>
            <div class='field'>
                <span class='label'>Estado:</span> {$registro->estado}
            </div>
        </body>
        </html>
        ";
    }

    public function getMisDocumentos(Request $request): JsonResponse
    {
        $user = $request->user();

        // Buscar registros donde el usuario aparece como padre, madre, o el propio registro
        $registros = RegistroNacimiento::where('activo', true)
            ->where(function ($query) use ($user) {
                $query->where('dni_padre', $user->dni)
                      ->orWhere('dni_madre', $user->dni)
                      ->orWhere('dni_nac', $user->dni);
            })
            ->get();

        $documentos = [];
        foreach ($registros as $registro) {
            $relacion = '';
            if ($registro->dni_nac === $user->dni) {
                $relacion = 'Propio';
            } elseif ($registro->dni_padre === $user->dni) {
                $relacion = 'Padre de ' . $registro->nom_nac;
            } elseif ($registro->dni_madre === $user->dni) {
                $relacion = 'Madre de ' . $registro->nom_nac;
            }

            // Generar token único para descarga
            $downloadToken = \Illuminate\Support\Str::random(64);
            \Cache::put('download_' . $downloadToken, [
                'registro_id' => $registro->id,
                'user_id' => $user->id,
                'tipo' => 'nacimiento',
                'expires' => now()->addMinutes(30)
            ], 30);

            $documentos[] = [
                'id' => $registro->id,
                'tipo' => 'Acta de Nacimiento',
                'relacion' => $relacion,
                'nombre' => $registro->nom_nac,
                'fecha_registro' => $registro->fch_inscripcion->format('d/m/Y'),
                'estado' => 'Disponible',
                'numero_acta' => $registro->n_libro . '-' . $registro->n_folio,
                'download_token' => $downloadToken
            ];
        }

        return response()->json([
            'success' => true,
            'documentos' => $documentos
        ]);
    }

    public function busquedaAvanzada(Request $request): JsonResponse
    {
        $user = $request->user();
        $ip = $request->ip();

        // Verificar límite de búsquedas avanzadas: máximo 5 por día
        $today = now()->toDateString();
        $attemptsToday = DB::table('auditoria')
            ->where('user_id', $user->id)
            ->where('accion', 'like', 'BUSQUEDA_AVANZADA%')
            ->whereDate('created_at', $today)
            ->count();

        if ($attemptsToday >= 5) {
            return response()->json([
                'success' => false,
                'error' => 'Has alcanzado el límite de 5 búsquedas avanzadas por día. Inténtalo mañana.'
            ], 429);
        }

        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8',
            'nombre' => 'required|string|min:3|max:100',
            'tipoDocumento' => 'required|string|in:nacimiento,matrimonio,defuncion,otros',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos de búsqueda inválidos'], 422);
        }

        try {
            // Para usuarios autenticados, las búsquedas no afectan el sistema de bloqueo de patrones.
            // Simplemente registramos la actividad en la auditoría.
            $registro = null;
            $tipoEncontrado = null;

            switch ($request->tipoDocumento) {
                case 'nacimiento':
                    $registro = RegistroNacimiento::where('dni_nac', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'nacimiento';
                    break;
                case 'matrimonio':
                    $registro = RegistroMatrimonio::where(function($q) use ($request) {
                        $q->where('dni_novio', $request->dni)->orWhere('dni_novia', $request->dni);
                    })->where('activo', true)->first();
                    $tipoEncontrado = 'matrimonio';
                    break;
                case 'defuncion':
                    $registro = RegistroDefuncion::where('dni_difunto', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'defuncion';
                    break;
                case 'otros':
                    $registro = RegistroAtencion::where('dni_ruc', $request->dni)->where('activo', true)->first();
                    $tipoEncontrado = 'otros';
                    break;
            }

            if (!$registro) {
                $this->logAuditoria($user->id, 'BUSQUEDA_AVANZADA_NO_ENCONTRADO', 'DNI: ' . $request->dni . ' - Tipo: ' . $request->tipoDocumento, $request);
                return response()->json(['success' => true, 'encontrado' => false, 'mensaje' => 'Registro no encontrado']);
            }

            // Verificar nombre si se proporcionó
            $nombreCoincide = true;
            if ($request->has('nombre') && !empty($request->nombre)) {
                switch ($tipoEncontrado) {
                    case 'nacimiento':
                        $nombreRegistro = $registro->nom_nac;
                        break;
                    case 'matrimonio':
                        // Para matrimonio, verificar si el nombre coincide con novio o novia
                        $dniCoincide = $registro->dni_novio === $request->dni ? 'novio' : 'novia';
                        $nombreRegistro = $dniCoincide === 'novio' ? $registro->nom_novio : $registro->nom_novia;
                        break;
                    case 'defuncion':
                        $nombreRegistro = $registro->nom_difunto;
                        break;
                    case 'otros':
                        $nombreRegistro = $registro->solicitante;
                        break;
                }
                if (stripos($nombreRegistro, $request->nombre) === false) {
                    $nombreCoincide = false;
                }
            }

            if (!$nombreCoincide) {
                $this->logAuditoria($user->id, 'BUSQUEDA_AVANZADA_NO_ENCONTRADO', 'DNI: ' . $request->dni . ' - Nombre no coincide - Tipo: ' . $request->tipoDocumento, $request);
                return response()->json(['success' => true, 'encontrado' => false, 'mensaje' => 'Registro no encontrado']);
            }

            $this->logAuditoria($user->id, 'BUSQUEDA_AVANZADA_ENCONTRADO', 'DNI: ' . $request->dni . ' - Tipo: ' . $tipoEncontrado, $request);

            // Generar token único para descarga completa
            $downloadToken = \Illuminate\Support\Str::random(64);
            \Cache::put('download_' . $downloadToken, [
                'registro_id' => $registro->id,
                'user_id' => $user->id,
                'tipo' => $tipoEncontrado,
                'expires' => now()->addMinutes(30)
            ], 30);

            $response_datos = [
                'id' => $registro->id,
                'tipo_documento' => $tipoEncontrado,
                'numero_acta' => $registro->n_libro . '-' . $registro->n_folio,
                'fecha_inscripcion' => $registro->fch_inscripcion->format('d/m/Y'),
                'download_token' => $downloadToken,
                'preview_only' => true
            ];

            switch ($tipoEncontrado) {
                case 'nacimiento':
                    $response_datos = array_merge($response_datos, [
                        'dni' => $registro->dni_nac,
                        'nombres' => $registro->nom_nac,
                        'fecha_nacimiento' => $registro->fch_nac->format('d/m/Y'),
                        'lugar_nacimiento' => 'No disponible',
                    ]);
                    if (!$user->isAdminPrincipal()) {
                        $response_datos['nombre_padre'] = $this->enmascararNombre($registro->nom_padre);
                        $response_datos['nombre_madre'] = $this->enmascararNombre($registro->nom_madre);
                    }
                    break;
                case 'matrimonio':
                    $dniCoincide = $registro->dni_novio === $request->dni ? 'novio' : 'novia';
                    $response_datos = array_merge($response_datos, [
                        'dni' => $dniCoincide === 'novio' ? $registro->dni_novio : $registro->dni_novia,
                        'nombres' => $dniCoincide === 'novio' ? $registro->nom_novio : $registro->nom_novia,
                        'fecha_matrimonio' => $registro->fch_matrimonio->format('d/m/Y'),
                        'pareja' => $dniCoincide === 'novio' ? $registro->nom_novia : $registro->nom_novio,
                        'dni_pareja' => $dniCoincide === 'novio' ? $registro->dni_novia_enmascarado : $registro->dni_novio_enmascarado,
                    ]);
                    break;
                case 'defuncion':
                    $response_datos = array_merge($response_datos, [
                        'dni' => $registro->dni_difunto,
                        'nombres' => $registro->nom_difunto,
                        'fecha_defuncion' => $registro->fch_defuncion->format('d/m/Y'),
                        'edad_difunto' => $registro->edad_difunto,
                    ]);
                    break;
                case 'otros':
                    $response_datos = array_merge($response_datos, [
                        'dni_ruc' => $registro->dni_ruc,
                        'solicitante' => $registro->solicitante,
                        'fecha_atencion' => $registro->fecha->format('d/m/Y'),
                        'expediente' => $registro->expediente,
                    ]);
                    break;
            }
            
            Log::info('Búsqueda avanzada exitosa', [
                'user_id' => $user->id,
                'document_type' => $tipoEncontrado,
                'record_id' => $registro->id,
                'download_token' => $downloadToken
            ]);

            return response()->json(['success' => true, 'encontrado' => true, 'datos' => $response_datos]);

        } catch (\Exception $e) {
            $this->logAuditoria($user->id, 'ERROR_BUSQUEDA_AVANZADA', $e->getMessage(), $request);
            return response()->json(['success' => false, 'error' => 'Error en el sistema de búsqueda: ' . $e->getMessage()], 500);
        }
    }

    private function logAuditoriaBusqueda(Request $request, bool $encontrado): void
    {
        try {
            $descripcion = 'Búsqueda pública - DNI: ' . substr($request->dni, 0, 2) . '****' . substr($request->dni, -2) . ' - ' . ($encontrado ? 'Encontrado' : 'No encontrado');
            
            Auditoria::crearRegistro([
                'accion' => 'BUSQUEDA_PUBLICA',
                'descripcion' => $descripcion,
                'tabla_afectada' => 'registro_nacimientos',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            // Registrar también en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSystemEvent(
                'BUSQUEDA',
                'BUSQUEDA_PUBLICA',
                $descripcion,
                null,
                $request->ip()
            );
        } catch (\Exception $e) {
            Log::error('Error al registrar auditoría de búsqueda', ['mensaje' => $e->getMessage()]);
            // Registrar en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSecurityEvent(
                'ERROR_BUSQUEDA',
                'Error al registrar auditoría de búsqueda: ' . $e->getMessage(),
                null,
                $request->ip(),
                $request->userAgent()
            );
        }
    }

    private function logAuditoria($userId, $accion, $descripcion, Request $request): void
    {
        try {
            Auditoria::crearRegistro([
                'user_id' => $userId,
                'accion' => $accion,
                'descripcion' => $descripcion,
                'tabla_afectada' => 'registro_nacimientos',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
            
            // Registrar también en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSystemEvent(
                'AUDITORIA',
                $accion,
                $descripcion,
                $userId,
                $request->ip()
            );
        } catch (\Exception $e) {
            Log::error('Error al registrar auditoría', ['mensaje' => $e->getMessage()]);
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

    private function enmascararNombre($nombre): string
    {
        if (empty($nombre)) return '';
        $palabras = explode(' ', $nombre);
        $resultado = [];
        foreach ($palabras as $palabra) {
            $resultado[] = substr($palabra, 0, 1) . '***';
        }
        return implode(' ', $resultado);
    }
    
    private function registrarAuditoriaError(Request $request, string $mensajeError): void
    {
        try {
            Auditoria::crearRegistro([
                'accion' => 'ERROR_BUSQUEDA',
                'descripcion' => 'Error en sistema de búsqueda',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'datos_nuevos' => [
                    'mensaje_error' => $mensajeError,
                    'request_data' => $request->all(),
                ]
            ]);

            // Registrar también en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSecurityEvent(
                'ERROR_BUSQUEDA',
                'Error en sistema de búsqueda: ' . $mensajeError,
                null,
                $request->ip(),
                $request->userAgent(),
                [
                    'request_data' => $request->all(),
                    'trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10)
                ]
            );
        } catch (\Exception $e) {
            Log::error('Error al registrar auditoría de error', ['mensaje' => $e->getMessage()]);
            // Registrar en el sistema avanzado de logs
            $advancedLoggerService = app(\App\Services\AdvancedLoggerService::class);
            $advancedLoggerService->logSecurityEvent(
                'ERROR_REGISTRO_AUDITORIA',
                'Error al registrar auditoría de error: ' . $e->getMessage(),
                null,
                $request->ip(),
                $request->userAgent()
            );
        }
    }

    public function iniciarPago(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'document_type' => 'required|string|in:nacimiento,matrimonio,defuncion,otros',
            'record_id' => 'required|integer',
            'email_destination' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos'], 422);
        }

        try {
            // Obtener precio del documento
            $price = DocumentPrice::getPriceForType($request->document_type);
            if (!$price) {
                return response()->json(['success' => false, 'error' => 'Precio no configurado para este tipo de documento'], 400);
            }

            // Crear transacción pendiente
            $transaction = PaymentTransaction::create([
                'user_id' => $user->id,
                'document_type' => $request->document_type,
                'record_id' => $request->record_id,
                'amount' => $price,
                'payment_method' => '', // se asignará después
                'email_destination' => $request->email_destination,
                'status' => 'pending',
                'payment_code' => PaymentTransaction::generatePaymentCode(),
                'expires_at' => now()->addHours(24),
            ]);

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->id,
                'amount' => $price,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al iniciar pago', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Error interno del servidor'], 500);
        }
    }

    public function seleccionarMetodoPago(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'required|integer|exists:payment_transactions,id',
            'payment_method' => 'required|string|in:yape,plin,interbank,bcp,banco_nacion,bbva,pago_efectivo',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos'], 422);
        }

        try {
            $transaction = PaymentTransaction::where('id', $request->transaction_id)
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->first();

            if (!$transaction) {
                return response()->json(['success' => false, 'error' => 'Transacción no encontrada o no válida'], 404);
            }

            if ($transaction->isExpired()) {
                $transaction->markAsExpired();
                return response()->json(['success' => false, 'error' => 'La transacción ha expirado'], 400);
            }

            // Generar QR (simulado)
            $qrData = $this->generarQR($request->payment_method, $transaction->payment_code, $transaction->amount);

            $transaction->update([
                'payment_method' => $request->payment_method,
                'qr_code' => $qrData,
            ]);

            return response()->json([
                'success' => true,
                'qr_code' => $qrData,
                'payment_code' => $transaction->payment_code,
                'amount' => $transaction->amount,
                'payment_method' => $request->payment_method,
            ]);

        } catch (\Exception $e) {
            Log::error('Error al seleccionar método de pago', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Error interno del servidor'], 500);
        }
    }

    public function confirmarPago(Request $request): JsonResponse
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'required|integer|exists:payment_transactions,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => 'Datos inválidos'], 422);
        }

        try {
            $transaction = PaymentTransaction::where('id', $request->transaction_id)
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'completed'])
                ->first();

            if (!$transaction) {
                return response()->json(['success' => false, 'error' => 'Transacción no encontrada o no válida'], 404);
            }

            if ($transaction->status === 'completed') {
                return response()->json([
                    'success' => true,
                    'message' => 'Pago ya confirmado. Revisa tu correo electrónico para el enlace de descarga.',
                ]);
            }

            if ($transaction->isExpired()) {
                $transaction->markAsExpired();
                return response()->json(['success' => false, 'error' => 'La transacción ha expirado'], 400);
            }

            // Simular pago exitoso
            $transaction->markAsCompleted();

            Log::info('Pago confirmado, enviando email...', [
                'transaction_id' => $transaction->id,
                'email' => $transaction->email_destination
            ]);

            // Enviar email con enlace de descarga
            Log::info('=== INICIANDO ENVÍO DE EMAIL PARA TRANSACCIÓN ===', [
                'transaction_id' => $transaction->id,
                'email_destination' => $transaction->email_destination,
                'status' => $transaction->status
            ]);

            try {
                $this->enviarEmailDescarga($transaction);
                Log::info('=== EMAIL ENVIADO EXITOSAMENTE PARA TRANSACCIÓN ===', [
                    'transaction_id' => $transaction->id,
                    'email' => $transaction->email_destination
                ]);
            } catch (\Exception $e) {
                Log::error('=== ERROR AL ENVIAR EMAIL DE DESCARGA ===', [
                    'transaction_id' => $transaction->id,
                    'email' => $transaction->email_destination,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // No lanzamos la excepción aquí para no romper el flujo, pero registramos el error
            }

            return response()->json([
                'success' => true,
                'message' => 'Pago confirmado. Revisa tu correo electrónico para el enlace de descarga.',
            ]);

        } catch (\Exception $e) {
            Log::error('Error al confirmar pago', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Error interno del servidor'], 500);
        }
    }

    private function generarQR(string $paymentMethod, string $paymentCode, float $amount): string
    {
        // Simulación de QR - en producción usar una librería como bacon/bacon-qr-code
        return "QR_SIMULADO_{$paymentMethod}_{$paymentCode}_{$amount}";
    }



    private function enviarEmailDescarga(PaymentTransaction $transaction): void
    {
        try {
            // Generar URL completa para el endpoint de descarga
            $downloadUrl = config('app.url') . "/download/{$transaction->download_token}";

            Log::info('=== INICIANDO ENVÍO DE EMAIL DE DESCARGA ===', [
                'email' => $transaction->email_destination,
                'download_url' => $downloadUrl,
                'transaction_id' => $transaction->id,
                'document_type' => $transaction->document_type,
                'mail_config' => [
                    'driver' => env('MAIL_MAILER'),
                    'host' => env('MAIL_HOST'),
                    'port' => env('MAIL_PORT'),
                    'from' => env('MAIL_FROM_ADDRESS'),
                ]
            ]);

            // Verificar que el email sea válido
            if (!filter_var($transaction->email_destination, FILTER_VALIDATE_EMAIL)) {
                Log::error('Email de destino no válido', [
                    'email' => $transaction->email_destination,
                    'transaction_id' => $transaction->id,
                ]);
                return;
            }

            // Enviar email con Mailable
            Log::info('Enviando email con Mailable...', [
                'email' => $transaction->email_destination,
            ]);

            \Illuminate\Support\Facades\Mail::to($transaction->email_destination)->send(new \App\Mail\DownloadLinkMail($downloadUrl, $transaction->document_type));

            /*
            // Crear el Mailable
            $mailable = new \App\Mail\DownloadLinkMail($downloadUrl, $transaction->document_type);

            Log::info('Mailable creado, enviando email...', [
                'email' => $transaction->email_destination,
                'subject' => $mailable->envelope()->subject,
            ]);

            // Enviar email real usando el Mailable
            \Illuminate\Support\Facades\Mail::to($transaction->email_destination)->send($mailable);
            */

            Log::info('=== EMAIL DE DESCARGA ENVIADO EXITOSAMENTE ===', [
                'email' => $transaction->email_destination,
                'download_url' => $downloadUrl,
                'transaction_id' => $transaction->id,
                'document_type' => $transaction->document_type,
            ]);

        } catch (\Exception $e) {
            Log::error('=== ERROR AL ENVIAR EMAIL DE DESCARGA ===', [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id,
                'email' => $transaction->email_destination,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            // Re-lanzar la excepción para que se maneje en el controlador
            throw $e;
        }
    }

    public function showDownloadPage(Request $request, string $token)
    {
        // Verificar si el token existe y es válido
        $transaction = PaymentTransaction::where('download_token', $token)
            ->where('status', 'completed')
            ->where('completed_at', '>', now()->subHours(24))
            ->first();

        if (!$transaction) {
            return view('download', [
                'valid' => false,
                'error' => 'Enlace de descarga no válido o expirado'
            ]);
        }

        if ($transaction->download_token_used_at) {
            return view('download', [
                'valid' => false,
                'error' => 'Este enlace ya ha sido usado'
            ]);
        }

        return view('download', [
            'valid' => true,
            'token' => $token,
            'document_type' => $transaction->document_type
        ]);
    }
}