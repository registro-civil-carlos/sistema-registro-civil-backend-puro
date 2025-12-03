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
        Schema::table('dni_pendientes', function (Blueprint $table) {
            // Cambiar estado a string para evitar problemas con enum
            $table->string('estado')->default('pendiente_confirmacion')->change();

            // Agregar campos nuevos
            $table->string('nombre')->nullable()->after('dni_hash');
            $table->string('documento_frontal_path')->nullable()->after('foto_dni_path');
            $table->string('documento_reverso_path')->nullable()->after('documento_frontal_path');
            $table->string('documento_pdf_path')->nullable()->after('documento_reverso_path');
            $table->string('token_confirmacion')->nullable()->unique()->after('documento_pdf_path');

            // Hacer telefono nullable
            $table->string('telefono')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dni_pendientes', function (Blueprint $table) {
            // Revertir cambios
            $table->enum('estado', ['pendiente', 'en_revision', 'aprobado', 'rechazado', 'expirado'])->default('pendiente')->change();

            $table->dropColumn(['nombre', 'documento_frontal_path', 'documento_reverso_path', 'documento_pdf_path', 'token_confirmacion']);

            $table->string('telefono')->nullable(false)->change();
        });
    }
};
