<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dni_pendientes', function (Blueprint $table) {
            $table->id();
            $table->string('dni_hash')->unique();
            $table->string('email');
            $table->string('telefono');
            $table->enum('estado', ['pendiente', 'en_revision', 'aprobado', 'rechazado', 'expirado'])->default('pendiente');
            $table->timestamp('fecha_solicitud');
            $table->json('datos_completos')->nullable();
            $table->string('foto_dni_path')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dni_pendientes');
    }
};
