<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Services\SecureErrorService;

class SecureFileController extends Controller
{
    /**
     * Servir fotos de DNI de forma segura
     */
    public function serveDniPhoto(Request $request, string $filename): JsonResponse
    {
        try {
            // Validar nombre de archivo para prevenir directory traversal
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (strpos($filename, '..') !== false || !in_array($extension, $allowed)) {
                return response()->json(['success' => false, 'error' => 'Nombre de archivo inválido'], 400);
            }
            
            $filepath = 'dni_photos/' . $filename;
            
            // Verificar que el archivo existe
            if (!Storage::disk('public')->exists($filepath)) {
                return response()->json(['success' => false, 'error' => 'Archivo no encontrado'], 404);
            }
            
            // Verificar permisos de acceso
            $user = $request->user();
            if (!$user) {
                return response()->json(['success' => false, 'error' => 'No autenticado'], 401);
            }
            
            // Solo administradores pueden ver fotos de DNI
            if (!$user->isAdmin()) {
                return response()->json(['success' => false, 'error' => 'Acceso denegado'], 403);
            }
            
            // Registrar acceso
            $this->logAccess($user->id, $filename, $request);
            
            // Devolver archivo
            $path = Storage::disk('public')->path($filepath);
            $fileContent = Storage::disk('public')->get($filepath);
            $mimeType = Storage::disk('public')->mimeType($filepath);
            
            return response($fileContent)
                ->header('Content-Type', $mimeType)
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->header('Pragma', 'no-cache')
                ->header('Expires', '0')
                ->header('X-Frame-Options', null)
                ->header('Content-Security-Policy', 'frame-ancestors *; frame-src *;');
                
        } catch (\Exception $e) {
            return SecureErrorService::handleException($e, 'file');
        }
    }
    
    /**
     * Validar y almacenar fotos de DNI con más seguridad
     */
    public function validateAndStoreDniPhoto(Request $request)
    {
        try {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'foto_dni' => [
                    'required',
                    'file',
                    'image',
                    'mimes:jpeg,png,jpg',
                    'max:5120', // 5MB
                    function ($attribute, $value, $fail) {
                        // Validación adicional para asegurar que es una imagen real
                        if ($value) {
                            $imageInfo = getimagesize($value->getRealPath());
                            if (!$imageInfo) {
                                $fail('El archivo no es una imagen válida.');
                            }
                            
                            // Verificar dimensiones razonables
                            if ($imageInfo[0] < 100 || $imageInfo[1] < 100) {
                                $fail('La imagen es demasiado pequeña.');
                            }
                            
                            if ($imageInfo[0] > 5000 || $imageInfo[1] > 5000) {
                                $fail('La imagen es demasiado grande en dimensiones.');
                            }
                        }
                    }
                ],
            ]);

            if ($validator->fails()) {
                return \App\Services\SecureErrorService::handleValidationErrors($validator->errors()->toArray(), 'file');
            }
            
            // Almacenar archivo con nombre seguro
            $file = $request->file('foto_dni');
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $safeName = uniqid() . '_' . time() . '.' . $extension;
            
            $path = $file->storeAs('dni_photos', $safeName, 'public');
            
            return response()->json([
                'success' => true,
                'filename' => $safeName,
                'path' => $path
            ]);
            
        } catch (\Exception $e) {
            return \App\Services\SecureErrorService::handleException($e, 'file');
        }
    }
    
    /**
     * Registrar acceso a archivos
     */
    private function logAccess($userId, string $filename, Request $request): void
    {
        \App\Models\Auditoria::create([
            'accion' => 'ACCESO_FOTO_DNI',
            'descripcion' => 'Acceso a foto de DNI: ' . substr($filename, 0, 10) . '...',
            'tabla_afectada' => 'dni_photos',
            'registro_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ?? 'Desconocido',
            'user_id' => $userId,
        ]);
    }

    /**
     * Servir documentos de solicitud mediante URL firmada (sin auth requerida en el momento, solo firma válida)
     */
    public function serveSignedSolicitudDocument(Request $request, string $filename)
    {
        try {
            \Illuminate\Support\Facades\Log::info("Intentando servir archivo firmado: " . $filename);

            // Validación simple y robusta sin regex complicado
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
            
            // Verificar si contiene ".." para prevenir directory traversal
            if (!in_array($extension, $allowed) || strpos($filename, '..') !== false) {
                \Illuminate\Support\Facades\Log::warning("Nombre de archivo inválido: " . $filename);
                abort(400, 'Nombre de archivo inválido');
            }
            
            $filepath = 'documentos_solicitudes/' . $filename;
            
            // Forzar uso de disco local
            if (!Storage::disk('local')->exists($filepath)) {
                \Illuminate\Support\Facades\Log::warning("Archivo no encontrado en disco local: " . $filepath);
                abort(404, 'Archivo no encontrado');
            }
            
            $mimeType = Storage::disk('local')->mimeType($filepath);
            $path = Storage::disk('local')->path($filepath);
            
            $response = response()->file($path, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);

            // Eliminar X-Frame-Options explícitamente (si es posible) y agregar CSP
            $response->headers->remove('X-Frame-Options');
            $response->headers->set('Content-Security-Policy', "frame-ancestors *; frame-src *;");
            
            return $response;
                
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error sirviendo archivo firmado: " . $e->getMessage());
            abort(404);
        }
    }

    /**
     * Servir documentos de solicitud (PDF/Imágenes) de forma segura
     */
    public function serveSolicitudDocument(Request $request, string $filename)
    {
        try {
            // Validar nombre de archivo para prevenir directory traversal (SIN REGEX COMPLEJO)
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
            
            if (strpos($filename, '..') !== false || !in_array($extension, $allowed)) {
                return response()->json(['success' => false, 'error' => 'Nombre de archivo inválido'], 400);
            }
            
            $filepath = 'documentos_solicitudes/' . $filename;
            
            // Verificar que el archivo existe en storage privado
            if (!Storage::exists($filepath)) {
                return response()->json(['success' => false, 'error' => 'Archivo no encontrado'], 404);
            }
            
            // Verificar permisos de acceso
            $user = $request->user();
            if (!$user || !$user->isAdmin()) {
                return response()->json(['success' => false, 'error' => 'Acceso denegado'], 403);
            }
            
            // Registrar acceso
            $this->logAccess($user->id, $filename, $request);
            
            // Determinar content type
            $mimeType = Storage::mimeType($filepath);
            
            // Devolver archivo
            $path = Storage::path($filepath);
            
            return response()->file($path, [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ])->header('X-Frame-Options', null)
              ->header('Content-Security-Policy', 'frame-ancestors *; frame-src *;');
                
        } catch (\Exception $e) {
            return \App\Services\SecureErrorService::handleException($e, 'file_solicitud');
        }
    }
}