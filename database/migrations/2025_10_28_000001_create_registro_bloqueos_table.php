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
        Schema::create('registro_bloqueos', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45); // Soporta IPv4 e IPv6
            $table->string('user_agent_hash', 64)->nullable(); // SHA256 del User-Agent para fingerprinting ligero
            $table->tinyInteger('nivel_suspension')->default(0); // 0 = libre, 1-4 = niveles de sanción progresiva
            $table->tinyInteger('intentos_en_nivel')->default(0); // Intentos fallidos en el nivel actual (para sanción progresiva)
            $table->tinyInteger('intentos_aleatorios')->default(0); // Intentos de búsquedas aleatorias (para bloqueo general)
            $table->tinyInteger('ciclo_bloqueo_1h')->default(0); // 0 = nunca, 1 = primer bloqueo aplicado, 2 = advertencia emitida
            $table->dateTime('sancion_hasta')->nullable(); // Expiración de la sanción progresiva (30 min, 59 min, 3 h)
            $table->dateTime('bloqueo_1h_hasta')->nullable(); // Expiración del bloqueo general (1 hora)
            $table->boolean('bloqueo_permanente')->default(false); // Bloqueo permanente (solo desbloqueable por admin_principal)
            $table->integer('acumulacion_total')->default(0); // Total de búsquedas realizadas por esta IP
            $table->dateTime('ultima_actividad'); // Para reiniciar a nivel 1 tras 24h de inactividad
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registro_bloqueos');
    }
};