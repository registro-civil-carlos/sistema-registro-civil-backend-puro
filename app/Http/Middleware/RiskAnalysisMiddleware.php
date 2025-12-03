<?php

namespace App\Http\Middleware;

use App\Services\RiskAnalysisService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RiskAnalysisMiddleware
{
    protected RiskAnalysisService $riskAnalysisService;

    public function __construct(RiskAnalysisService $riskAnalysisService)
    {
        $this->riskAnalysisService = $riskAnalysisService;
    }

    /**
     * Handle an incoming request with risk analysis.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        
        // Analizar la solicitud (asumimos que fue exitosa por ahora)
        $riskAnalysis = $this->riskAnalysisService->analyzeRequest($request, true);
        
        // Si está bloqueado, devolver error
        if ($riskAnalysis['is_blocked']) {
            return response()->json([
                'success' => false,
                'error' => 'Acceso restringido por razones de seguridad',
                'risk_info' => $riskAnalysis
            ], 423);
        }
        
        $response = $next($request);
        
        // Después de la respuesta, reanalizar con el resultado real
        $wasSuccessful = $response->getStatusCode() === 200;
        if (str_contains($request->getPathInfo(), 'busqueda')) {
            $this->riskAnalysisService->analyzeRequest($request, $wasSuccessful);
        }
        
        return $response;
    }
}