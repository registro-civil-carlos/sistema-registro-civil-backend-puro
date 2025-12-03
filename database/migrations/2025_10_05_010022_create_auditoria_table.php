<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
    $table->id();
    $table->string('accion');
    $table->text('descripcion');
    $table->string('tabla_afectada')->nullable();
    $table->string('registro_id')->nullable();
    $table->string('ip_address');
    $table->string('user_agent');
    $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
    $table->json('datos_anteriores')->nullable();
    $table->json('datos_nuevos')->nullable();
    $table->timestamps();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
