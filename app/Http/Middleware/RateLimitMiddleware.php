<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class RateLimitMiddleware
{
    /**
     * Handle an incoming request with rate limiting.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $key = 'global', int $maxAttempts = 60, int $decayMinutes = 1): Response
    {
        $key = "rate_limit:{$key}:" . $request->ip();
        
        $attempts = Redis::get($key) ?: 0;
        
        if ($attempts >= $maxAttempts) {
            return response()->json([
                'success' => false,
                'error' => 'Límite de solicitudes excedido. Por favor, inténtelo más tarde.'
            ], 429);
        }
        
        // Incrementar contador y establecer expiración
        Redis::setex($key, $decayMinutes * 60, $attempts + 1);
        
        return $next($request);
    }
}