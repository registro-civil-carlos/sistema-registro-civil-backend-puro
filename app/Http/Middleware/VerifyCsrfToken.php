<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/login',
        'api/register',
        'api/cambiar-modo',
        'api/modo-actual',
        'api/datos-usuario',
        'api/frontend-route',
        'api/registro-seguro/*',
        'api/admin/dnis-pendientes/*',
        'api/health',
        'api/test-db',
    ];
}
