<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DniPendiente extends Model
{
    use HasFactory;

    protected $fillable = [
        'dni_hash',
        'nombre',
        'email',
        'telefono',
        'estado',
        'fecha_solicitud',
        'datos_completos',
        'foto_dni_path',
        'documento_frontal_path',
        'documento_reverso_path',
        'documento_pdf_path',
        'token_confirmacion',
        'motivo_rechazo',
        'expires_at'
    ];

    protected $casts = [
        'datos_completos' => 'array',
        'fecha_solicitud' => 'datetime',
        'expires_at' => 'datetime'
    ];
}
