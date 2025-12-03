<?php

namespace App\Http\Controllers;

use App\Models\RegistroNacimiento;
use App\Models\RegistroMatrimonio;
use App\Models\RegistroDefuncion;
use App\Models\RegistroAtencion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class RegistroController extends Controller
{
    /**
     * Get all nacimiento records
     */
    public function getAllNacimientos(): JsonResponse
    {
        try {
            $registros = RegistroNacimiento::orderBy('created_at', 'desc')->get();
            return response()->json([
                'success' => true,
                'data' => $registros
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registros de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific nacimiento record
     */
    public function getNacimiento($id): JsonResponse
    {
        try {
            $registro = RegistroNacimiento::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de nacimiento no encontrado'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registro de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a nacimiento record
     */
    public function updateNacimiento(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroNacimiento::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de nacimiento no encontrado'
                ], 404);
            }
            
            $validator = Validator::make($request->all(), [
                'dni_nac' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_nac' => 'sometimes|string|max:255',
                'fch_nac' => 'sometimes|date',
                'nom_padre' => 'sometimes|string|max:255',
                'nom_madre' => 'sometimes|string|max:255',
                'fch_inscripcion' => 'sometimes|date',
                'n_libro' => 'sometimes|string|max:50',
                'n_folio' => 'sometimes|string|max:50',
                'activo' => 'sometimes|boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Actualizar solo los campos proporcionados
            foreach ($request->only([
                'dni_nac', 'nom_nac', 'fch_nac', 'nom_padre', 
                'nom_madre', 'fch_inscripcion', 'n_libro', 
                'n_folio', 'activo'
            ]) as $key => $value) {
                if ($key === 'activo') {
                    $value = (bool) $value;
                }
                $registro->$key = $value;
            }
            
            $registro->save();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionActualizacion = 'Actualización de registro de nacimiento ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ACTUALIZAR_REGISTRO_NACIMIENTO')
                ->where('descripcion', $descripcionActualizacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ACTUALIZAR_REGISTRO_NACIMIENTO',
                    'descripcion' => $descripcionActualizacion,
                    'tabla_afectada' => 'registro_nacimientos',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null, // Podría implementarse para guardar datos anteriores
                    'datos_nuevos' => $request->only([
                        'dni_nac', 'nom_nac', 'fch_nac', 'nom_padre', 
                        'nom_madre', 'fch_inscripcion', 'n_libro', 
                        'n_folio', 'activo'
                    ])
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de nacimiento actualizado exitosamente',
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al actualizar registro de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a nacimiento record
     */
    public function deleteNacimiento(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroNacimiento::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de nacimiento no encontrado'
                ], 404);
            }
            
            $registro->delete();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionEliminacion = 'Eliminación de registro de nacimiento ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ELIMINAR_REGISTRO_NACIMIENTO')
                ->where('descripcion', $descripcionEliminacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ELIMINAR_REGISTRO_NACIMIENTO',
                    'descripcion' => $descripcionEliminacion,
                    'tabla_afectada' => 'registro_nacimientos',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => null
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de nacimiento eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al eliminar registro de nacimiento: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all matrimonio records
     */
    public function getAllMatrimonios(): JsonResponse
    {
        try {
            $registros = RegistroMatrimonio::orderBy('created_at', 'desc')->get();
            return response()->json([
                'success' => true,
                'data' => $registros
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registros de matrimonio: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific matrimonio record
     */
    public function getMatrimonio($id): JsonResponse
    {
        try {
            $registro = RegistroMatrimonio::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de matrimonio no encontrado'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registro de matrimonio: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a matrimonio record
     */
    public function updateMatrimonio(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroMatrimonio::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de matrimonio no encontrado'
                ], 404);
            }
            
            $validator = Validator::make($request->all(), [
                'dni_conyuge1' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_conyuge1' => 'sometimes|string|max:255',
                'dni_conyuge2' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_conyuge2' => 'sometimes|string|max:255',
                'fch_matrimonio' => 'sometimes|date',
                'lugar_matrimonio' => 'sometimes|string|max:255',
                'n_libro' => 'sometimes|string|max:50',
                'n_folio' => 'sometimes|string|max:50',
                'activo' => 'sometimes|boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Actualizar solo los campos proporcionados
            foreach ($request->only([
                'dni_conyuge1', 'nom_conyuge1', 'dni_conyuge2', 
                'nom_conyuge2', 'fch_matrimonio', 'lugar_matrimonio', 
                'n_libro', 'n_folio', 'activo'
            ]) as $key => $value) {
                if ($key === 'activo') {
                    $value = (bool) $value;
                }
                $registro->$key = $value;
            }
            
            $registro->save();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionActualizacion = 'Actualización de registro de matrimonio ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ACTUALIZAR_REGISTRO_MATRIMONIO')
                ->where('descripcion', $descripcionActualizacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ACTUALIZAR_REGISTRO_MATRIMONIO',
                    'descripcion' => $descripcionActualizacion,
                    'tabla_afectada' => 'registro_matrimonios',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => $request->only([
                        'dni_conyuge1', 'nom_conyuge1', 'dni_conyuge2', 
                        'nom_conyuge2', 'fch_matrimonio', 'lugar_matrimonio', 
                        'n_libro', 'n_folio', 'activo'
                    ])
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de matrimonio actualizado exitosamente',
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al actualizar registro de matrimonio: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a matrimonio record
     */
    public function deleteMatrimonio(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroMatrimonio::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de matrimonio no encontrado'
                ], 404);
            }
            
            $registro->delete();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionEliminacion = 'Eliminación de registro de matrimonio ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ELIMINAR_REGISTRO_MATRIMONIO')
                ->where('descripcion', $descripcionEliminacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ELIMINAR_REGISTRO_MATRIMONIO',
                    'descripcion' => $descripcionEliminacion,
                    'tabla_afectada' => 'registro_matrimonios',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => null
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de matrimonio eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al eliminar registro de matrimonio: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all defuncion records
     */
    public function getAllDefunciones(): JsonResponse
    {
        try {
            $registros = RegistroDefuncion::orderBy('created_at', 'desc')->get();
            return response()->json([
                'success' => true,
                'data' => $registros
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registros de defunción: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific defuncion record
     */
    public function getDefuncion($id): JsonResponse
    {
        try {
            $registro = RegistroDefuncion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de defunción no encontrado'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registro de defunción: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a defuncion record
     */
    public function updateDefuncion(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroDefuncion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de defunción no encontrado'
                ], 404);
            }
            
            $validator = Validator::make($request->all(), [
                'dni_difunto' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_difunto' => 'sometimes|string|max:255',
                'dni_familiar' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_familiar' => 'sometimes|string|max:255',
                'fch_defuncion' => 'sometimes|date',
                'lugar_defuncion' => 'sometimes|string|max:255',
                'causa_defuncion' => 'sometimes|string|max:255',
                'n_libro' => 'sometimes|string|max:50',
                'n_folio' => 'sometimes|string|max:50',
                'activo' => 'sometimes|boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Actualizar solo los campos proporcionados
            foreach ($request->only([
                'dni_difunto', 'nom_difunto', 'dni_familiar', 
                'nom_familiar', 'fch_defuncion', 'lugar_defuncion', 
                'causa_defuncion', 'n_libro', 'n_folio', 'activo'
            ]) as $key => $value) {
                if ($key === 'activo') {
                    $value = (bool) $value;
                }
                $registro->$key = $value;
            }
            
            $registro->save();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionActualizacion = 'Actualización de registro de defunción ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ACTUALIZAR_REGISTRO_DEFUNCION')
                ->where('descripcion', $descripcionActualizacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ACTUALIZAR_REGISTRO_DEFUNCION',
                    'descripcion' => $descripcionActualizacion,
                    'tabla_afectada' => 'registro_defunciones',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => $request->only([
                        'dni_difunto', 'nom_difunto', 'dni_familiar', 
                        'nom_familiar', 'fch_defuncion', 'lugar_defuncion', 
                        'causa_defuncion', 'n_libro', 'n_folio', 'activo'
                    ])
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de defunción actualizado exitosamente',
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al actualizar registro de defunción: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a defuncion record
     */
    public function deleteDefuncion(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroDefuncion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de defunción no encontrado'
                ], 404);
            }
            
            $registro->delete();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionEliminacion = 'Eliminación de registro de defunción ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ELIMINAR_REGISTRO_DEFUNCION')
                ->where('descripcion', $descripcionEliminacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ELIMINAR_REGISTRO_DEFUNCION',
                    'descripcion' => $descripcionEliminacion,
                    'tabla_afectada' => 'registro_defunciones',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => null
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de defunción eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al eliminar registro de defunción: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all atencion records
     */
    public function getAllAtenciones(): JsonResponse
    {
        try {
            $registros = RegistroAtencion::orderBy('created_at', 'desc')->get();
            return response()->json([
                'success' => true,
                'data' => $registros
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registros de atención: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific atencion record
     */
    public function getAtencion($id): JsonResponse
    {
        try {
            $registro = RegistroAtencion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de atención no encontrado'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al obtener registro de atención: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update a atencion record
     */
    public function updateAtencion(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroAtencion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de atención no encontrado'
                ], 404);
            }
            
            $validator = Validator::make($request->all(), [
                'dni_solicitante' => 'sometimes|string|size:8|regex:/^[0-9]+$/',
                'nom_solicitante' => 'sometimes|string|max:255',
                'tipo_atencion' => 'sometimes|string|max:100',
                'descripcion' => 'sometimes|string',
                'fecha_atencion' => 'sometimes|date',
                'estado' => 'sometimes|string|max:50',
                'observaciones' => 'sometimes|string',
                'activo' => 'sometimes|boolean'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Actualizar solo los campos proporcionados
            foreach ($request->only([
                'dni_solicitante', 'nom_solicitante', 'tipo_atencion', 
                'descripcion', 'fecha_atencion', 'estado', 
                'observaciones', 'activo'
            ]) as $key => $value) {
                if ($key === 'activo') {
                    $value = (bool) $value;
                }
                $registro->$key = $value;
            }
            
            $registro->save();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionActualizacion = 'Actualización de registro de atención ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ACTUALIZAR_REGISTRO_ATENCION')
                ->where('descripcion', $descripcionActualizacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ACTUALIZAR_REGISTRO_ATENCION',
                    'descripcion' => $descripcionActualizacion,
                    'tabla_afectada' => 'registro_atenciones',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => $request->only([
                        'dni_solicitante', 'nom_solicitante', 'tipo_atencion', 
                        'descripcion', 'fecha_atencion', 'estado', 
                        'observaciones', 'activo'
                    ])
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de atención actualizado exitosamente',
                'data' => $registro
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al actualizar registro de atención: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a atencion record
     */
    public function deleteAtencion(Request $request, $id): JsonResponse
    {
        try {
            $registro = RegistroAtencion::find($id);
            
            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'error' => 'Registro de atención no encontrado'
                ], 404);
            }
            
            $registro->delete();
            
            // Evitar duplicados: verificar si un evento idéntico ocurrió en los últimos 2 segundos
            $descripcionEliminacion = 'Eliminación de registro de atención ID: ' . $id;
            $eventoDuplicado = \App\Models\Auditoria::where('user_id', $request->user()->id)
                ->where('accion', 'ELIMINAR_REGISTRO_ATENCION')
                ->where('descripcion', $descripcionEliminacion)
                ->where('ip_address', $request->ip())
                ->where('created_at', '>', now()->subSeconds(2))
                ->first();

            if (!$eventoDuplicado) {
                // Registrar en auditoría
                \App\Models\Auditoria::crearRegistro([
                    'accion' => 'ELIMINAR_REGISTRO_ATENCION',
                    'descripcion' => $descripcionEliminacion,
                    'tabla_afectada' => 'registro_atenciones',
                    'registro_id' => $id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'user_id' => $request->user()->id,
                    'datos_anteriores' => null,
                    'datos_nuevos' => null
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Registro de atención eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al eliminar registro de atención: ' . $e->getMessage()
            ], 500);
        }
    }
}