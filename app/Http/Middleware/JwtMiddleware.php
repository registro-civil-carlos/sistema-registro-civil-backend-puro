<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $token = JWTAuth::parseToken();
            $user = $token->authenticate();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario no encontrado'
                ], 401);
            }

            // Verificar si el usuario está bloqueado
            if ($user->isLocked()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cuenta temporalmente bloqueada'
                ], 423);
            }

            // Verificar si la cuenta está verificada
            if (!$user->verificado) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cuenta no verificada'
                ], 403);
            }

            $request->merge(['user' => $user]);

        } catch (TokenExpiredException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Token expirado'
            ], 401);

        } catch (TokenInvalidException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Token inválido'
            ], 401);

        } catch (JWTException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Token de acceso requerido'
            ], 401);
        }

        return $next($request);
    }
}
