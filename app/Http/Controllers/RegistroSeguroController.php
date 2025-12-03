<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\DniPendiente;
use Carbon\Carbon;
use App\Rules\PasswordPolicy;

class RegistroSeguroController extends Controller
{
    public function crearSolicitud(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'dni' => 'required|string|size:8',
            'email' => 'required|email',
            'telefono' => 'required|string|regex:/^9[0-9]{8}$/',
            'password' => ['required','string','min:12','confirmed', new PasswordPolicy()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors()
            ], 422);
        }

        $dniHash = hash('sha256', $request->dni);
        
        $datosCompletos = [
            'dni' => $request->dni,
            'email' => $request->email,
            'telefono' => $request->telefono,
            'password' => Hash::make($request->password),
        ];

        $dniPendiente = DniPendiente::create([
            'dni_hash' => $dniHash,
            'email' => $request->email,
            'telefono' => $request->telefono,
            'estado' => 'pendiente',
            'fecha_solicitud' => now(),
            'datos_completos' => $datosCompletos,
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->verificarYProcesarDni($dniPendiente);

        return response()->json([
            'success' => true,
            'message' => 'Su solicitud ha sido recibida y está siendo procesada. Revise su email.',
            'id' => $dniPendiente->id
        ]);
    }

    private function verificarYProcesarDni($dniPendiente)
    {
        $datos = $dniPendiente->datos_completos;
        $dni = $datos['dni'];
        
        $existeEnRegistros = $this->verificarDniEnRegistrosNacimientos($dni);
        
        if ($existeEnRegistros) {
            // DNI válido en registros de nacimiento - crear usuario directamente
            $user = User::create([
                'dni' => $datos['dni'],
                'email' => $datos['email'],
                'telefono' => $datos['telefono'],
                'password' => $datos['password'],
                'tipo' => 'usuario',
                'modo_activo' => 'ciudadano',
                'verificado' => true,
                'email_verified_at' => null, // Aún necesita verificar email
                'verification_token' => \Illuminate\Support\Str::random(60),
            ]);
            
            $dniPendiente->update([
                'estado' => 'aprobado',
                'motivo_rechazo' => null,
                'user_id' => $user->id
            ]);
            
            $this->enviarEmailBienvenida($user);
        } else {
            // DNI no encontrado - requiere revisión manual
            $dniPendiente->update([
                'estado' => 'en_revision'
            ]);
            
            $this->enviarEmailRevision($dniPendiente);
        }
    }

    private function verificarDniEnRegistrosNacimientos($dni)
    {
        try {
            // Buscar el DNI en registros de nacimiento activos
            $registro = \App\Models\RegistroNacimiento::where('dni_nac', $dni)
                                                      ->where('activo', true)
                                                      ->first();
            
            // Si existe un registro activo, el DNI es válido
            return $registro !== null;
            
        } catch (\Exception $e) {
            // En caso de error, asumimos que no es válido para seguridad
            \Illuminate\Support\Facades\Log::error('Error al verificar DNI en registros: ' . $e->getMessage());
            return false;
        }
    }

    private function enviarEmailBienvenida($user)
    {
        // Usar el token que ya se generó al crear el usuario
        $token = $user->verification_token;
        
        // Aquí iría el envío real del email
        // Mail::to($user->email)->send(new EmailVerification($user));
        
        return response()->json([
            'success' => true,
            'message' => 'Usuario creado exitosamente. Se ha enviado un email de verificación.',
            'simulated_email' => [
                'to' => $user->email,
                'subject' => '¡Bienvenido al Sistema Nacional de Registro Civil!',
                'body' => "Estimado usuario,\n\nTu registro ha sido creado exitosamente. Para activar tu cuenta, haz clic en el enlace:\n\n[ACTIVAR CUENTA] - Token: {$token}\n\nEste enlace expirará en 24 horas.\nSi no solicitaste este registro, ignora este mensaje."
            ]
        ]);
    }

    private function enviarEmailRevision($dniPendiente)
    {
        return response()->json([
            'simulated_email' => [
                'to' => $dniPendiente->email,
                'subject' => 'Tu solicitud está en revisión',
                'body' => "Estimado usuario,\n\nTu solicitud de registro ha sido recibida y está siendo revisada por nuestro equipo de verificación.\n\nPara continuar, por favor sube una foto de tu DNI en el siguiente enlace:\n[SUBIR FOTO DNI]\n\nUn administrador revisará tu caso en un máximo de 15 minutos.\nTe notificaremos por email cuando haya una respuesta."
            ]
        ]);
    }

    public function listarPendientes()
    {
        $pendientes = DniPendiente::with('datos_completos')
            ->orderBy('fecha_solicitud', 'desc')
            ->get()
            ->map(function ($item) {
                $datos = $item->datos_completos;
                return [
                    'id' => $item->id,
                    'dni' => isset($datos['dni']) ? substr($datos['dni'], 0, 4) . '****' : '****',
                    'email' => $item->email,
                    'telefono' => $item->telefono,
                    'fecha_solicitud' => $item->fecha_solicitud,
                    'tiempo_restante' => $item->expires_at->diffForHumans(now()),
                    'estado' => $item->estado,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $pendientes
        ]);
    }

    public function aprobarDni(Request $request, $id)
    {
        $dniPendiente = DniPendiente::findOrFail($id);
        
        $datos = $dniPendiente->datos_completos;
        
        $user = User::create([
            'name' => 'Usuario',
            'email' => $datos['email'],
            'password' => $datos['password'],
            'estado' => 'aprobado',
            'email_verified_at' => now(),
        ]);
        
        $dniPendiente->update([
            'estado' => 'aprobado',
            'motivo_rechazo' => null
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'DNI aprobado exitosamente',
            'user_id' => $user->id
        ]);
    }

    public function rechazarDni(Request $request, $id)
    {
        $request->validate([
            'motivo' => 'required|string|max:500'
        ]);

        $dniPendiente = DniPendiente::findOrFail($id);
        
        $dniPendiente->update([
            'estado' => 'rechazado',
            'motivo_rechazo' => $request->motivo
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'DNI rechazado exitosamente'
        ]);
    }
}
