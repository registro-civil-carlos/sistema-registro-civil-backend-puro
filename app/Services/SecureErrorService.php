<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class SecureErrorService
{
    /**
     * Manejar errores de forma segura sin exponer información sensible
     */
    public static function handleException(\Exception $exception, string $context = 'general', array $additionalData = []): JsonResponse
    {
        // Log detallado para el equipo de desarrollo (solo en logs privados)
        Log::error("SecureErrorService: Error en contexto [{$context}]", [
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'context' => $context,
            'additional_data' => $additionalData,
            'user_ip' => request()->ip() ?? 'unknown',
            'user_agent' => request()->userAgent() ?? 'unknown',
        ]);

        // Devolver un error genérico al usuario final
        return response()->json([
            'success' => false,
            'error' => self::getGenericErrorMessage($context),
            'timestamp' => now()->toISOString(),
        ], self::getHttpStatusCode($exception));
    }

    /**
     * Obtener mensaje de error genérico según contexto
     */
    private static function getGenericErrorMessage(string $context): string
    {
        $messages = [
            'auth' => 'Ocurrió un error en la autenticación. Por favor intente nuevamente.',
            'register' => 'Ocurrió un error durante el registro. Por favor intente más tarde.',
            'search' => 'Ocurrió un error en la búsqueda. Por favor intente nuevamente.',
            'admin' => 'Ocurrió un error en la operación de administración.',
            'file' => 'Ocurrió un error al procesar el archivo. Por favor intente nuevamente.',
        ];

        return $messages[$context] ?? 'Ocurrió un error en el sistema. Por favor contacte al administrador.';
    }

    /**
     * Obtener código HTTP apropiado según tipo de excepción
     */
    private static function getHttpStatusCode(\Exception $exception): int
    {
        if ($exception instanceof \Illuminate\Auth\AuthenticationException) {
            return 401;
        } elseif ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return 403;
        } elseif ($exception instanceof \Illuminate\Validation\ValidationException) {
            return 422;
        } elseif ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return 404;
        } elseif ($exception instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
            return 404;
        } elseif ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpException) {
            return $exception->getStatusCode();
        }

        return 500; // Por defecto, error interno del servidor
    }

    /**
     * Manejar validaciones con mensajes seguros
     */
    public static function handleValidationErrors(array $errors, string $context = 'general'): JsonResponse
    {
        Log::info("SecureErrorService: Errores de validación en contexto [{$context}]", [
            'validation_errors' => $errors,
            'user_ip' => request()->ip(),
            'request_data' => request()->except(['password', 'password_confirmation', 'current_password']),
        ]);

        $secureErrors = self::sanitizeValidationErrors($errors);

        return response()->json([
            'success' => false,
            'error' => 'Datos de entrada inválidos',
            'errors' => $secureErrors,
            'timestamp' => now()->toISOString(),
        ], 422);
    }

    /**
     * Sanitizar mensajes de validación para no exponer información sensible
     */
    private static function sanitizeValidationErrors(array $errors): array
    {
        $secureErrors = [];
        
        foreach ($errors as $field => $messages) {
            foreach ($messages as $message) {
                // Evitar revelar información interna
                if (str_contains($message, 'database') || str_contains($message, 'Database')) {
                    $secureErrors[$field][] = 'Error de validación en el campo ' . $field;
                } else {
                    $secureErrors[$field][] = $message;
                }
            }
        }
        
        return $secureErrors;
    }
}