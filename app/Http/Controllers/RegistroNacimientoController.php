<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RegistroNacimiento;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class RegistroNacimientoController extends Controller
{
    public function store(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user || !($user->is_admin_principal() || $user->is_admin_secundario())) {
                return response()->json([
                    'success' => false,
                    'error' => 'No autorizado'
                ], 401);
            }

            // Validaciones
            $validator = Validator::make($request->all(), [
                'nom_nac' => 'required|string|max:30',
                'dni_nac' => 'required|string|digits:8|regex:/^[0-9]+$/',
                'fch_nac' => 'required|date',
                'fch_inscripcion' => 'required|date',
                'dni_padre' => 'nullable|string|digits:8|regex:/^[0-9]+$/',
                'dni_madre' => 'nullable|string|digits:8|regex:/^[0-9]+$/',
                'dni_representante' => 'nullable|required_with:representante,edad_representante|string|digits:8|regex:/^[0-9]+$/',
                'representante' => 'nullable|required_with:dni_representante,edad_representante|string|max:30',
                'edad_representante' => 'nullable|required_with:dni_representante,representante|integer|min:18'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'error' => $validator->errors()->first()
                ], 400);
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

            // Crear el registro de nacimiento
            $registro = RegistroNacimiento::create([
                'digitador' => $request->input('digitador', $user->nombre ?? $user->email),
                'anio' => $request->input('anio', date('Y')),
                'n_libro' => $request->input('n_libro'),
                'n_folio' => $request->input('n_folio'),
                'fch_inscripcion' => $request->input('fch_inscripcion'),
                'nom_nac' => $request->input('nom_nac'),
                'dni_nac' => $request->input('dni_nac'),
                'edad_nac' => $request->input('edad_nac'),
                'fch_nac' => $request->input('fch_nac'),
                'nom_padre' => $request->input('nom_padre'),
                'dni_padre' => $request->input('dni_padre'),
                'edad_padre' => $request->input('edad_padre'),
                'nom_madre' => $request->input('nom_madre'),
                'dni_madre' => $request->input('dni_madre'),
                'edad_madre' => $request->input('edad_madre'),
                'representante' => $request->input('representante'),
                'dni_representante' => $request->input('dni_representante'),
                'edad_representante' => $request->input('edad_representante'),
                'observacion' => $request->input('observacion'),
                'documento_path' => $request->input('documento_path'),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Registro de nacimiento creado exitosamente',
                'registro' => $registro
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al crear el registro de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }
}
