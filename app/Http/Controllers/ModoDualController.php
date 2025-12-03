<?php

namespace App\Http\Controllers;

use App\Services\ModoDualService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ModoDualController extends Controller
{
    protected $modoDualService;

    public function __construct(ModoDualService $modoDualService)
    {
        $this->modoDualService = $modoDualService;
    }

    public function cambiarModo(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'modo' => 'required|in:ciudadano,admin'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $resultado = $this->modoDualService->cambiarModo($request->modo);
            
            return response()->json($resultado);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function obtenerModoActual(Request $request): JsonResponse
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'modo_actual' => $user->modo_activo,
            'tipo_usuario' => $user->tipo,
            'puede_ser_admin' => $user->isAdmin()
        ]);
    }

    public function obtenerDatosUsuario(Request $request): JsonResponse
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'dni' => $user->dni,
                'email' => $user->email,
                'tipo' => $user->tipo,
                'modo_activo' => $user->modo_activo,
                'id_admin' => $user->id_admin,
                'vinculado' => $user->vinculado,
                'admin_principal_id' => $user->admin_principal_id,
                'puede_ser_admin' => $user->isAdmin(),
                'es_admin' => $user->isModoAdmin(),
                'es_ciudadano' => $user->isModoCiudadano(),
                'tipo_display' => $this->getTipoDisplay($user->tipo)
            ]
        ]);
    }

    private function getTipoDisplay(string $tipo): string
    {
        return match ($tipo) {
            'usuario' => 'Usuario Normal',
            'admin_secundario' => 'Administrador Secundario',
            'admin_principal' => 'Administrador Principal',
            default => $tipo
        };
    }
}