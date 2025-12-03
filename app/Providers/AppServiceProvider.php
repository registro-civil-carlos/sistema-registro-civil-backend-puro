<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\RiskAnalysisService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registrar el servicio de análisis de riesgo
        $this->app->singleton(RiskAnalysisService::class, function ($app) {
            return new RiskAnalysisService();
        });
        
        // Registrar el servicio de logger avanzado
        $this->app->singleton(AdvancedLoggerService::class, function ($app) {
            return new AdvancedLoggerService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
