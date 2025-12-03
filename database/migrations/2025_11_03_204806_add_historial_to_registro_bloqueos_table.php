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
        Schema::table('registro_bloqueos', function (Blueprint $table) {
            // Historial de los últimos N intentos (ej. 'vvffv')
            $table->string('historial_reciente', 10)->nullable()->after('ultima_actividad');
            
            // Para el período de prueba post-bloqueo de 1h
            $table->boolean('en_periodo_de_prueba')->default(false)->after('historial_reciente');
            $table->integer('intentos_de_prueba')->default(0)->after('en_periodo_de_prueba');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registro_bloqueos', function (Blueprint $table) {
            $table->dropColumn('historial_reciente');
            $table->dropColumn('en_periodo_de_prueba');
            $table->dropColumn('intentos_de_prueba');
        });
    }
};