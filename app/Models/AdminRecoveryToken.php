<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AdminRecoveryToken extends Model
{
    protected $fillable = [
        'admin_principal_id', 'token', 'votos_admin_secundario',
        'votos_favor', 'votos_contra', 'aprobado', 'expiracion'
    ];
    protected $casts = [
        'votos_admin_secundario' => 'array',
        'aprobado' => 'boolean',
        'expiracion' => 'datetime',
    ];

    public function adminPrincipal() {
        return $this->belongsTo(User::class, 'admin_principal_id');
    }

    public function isExpirado(): bool {
        return $this->expiracion && now()->gt($this->expiracion);
    }

    public function calcularPorcentajeAprobacion(): float {
        $total = $this->votos_favor + $this->votos_contra;
        return $total > 0 ? ($this->votos_favor / $total) * 100 : 0;
    }

    public function cumpleUmbralAprobacion(): bool {
        return $this->calcularPorcentajeAprobacion() >= 70;
    }

    public function adminYaVoto($adminId): bool {
        return isset($this->votos_admin_secundario[$adminId]);
    }

    public function registrarVoto($adminId, bool $votoFavor): void {
        $votos = $this->votos_admin_secundario ?? [];
        if (isset($votos[$adminId])) return;
        $votos[$adminId] = $votoFavor;
        $this->votos_admin_secundario = $votos;
        $votoFavor ? $this->increment('votos_favor') : $this->increment('votos_contra');
        if ($this->cumpleUmbralAprobacion()) {
            $this->update(['aprobado' => true]);
        }
    }
}
