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
        Schema::table('users', function (Blueprint $table) {
            // Campo para el modo activo (ciudadano/admin)
            $table->enum('modo_activo', ['ciudadano', 'admin'])->default('ciudadano')->after('tipo');
            
            // ID único de 8 dígitos para admins
            $table->string('id_admin')->nullable()->unique()->after('modo_activo');
            
            // Campo para indicar si está vinculado a un admin principal
            $table->enum('vinculado', ['si', 'no'])->default('no')->after('id_admin');
            
            // Relación con admin principal si está vinculado
            $table->unsignedBigInteger('admin_principal_id')->nullable()->after('vinculado');
            
            // Añadir clave foránea para la relación
            $table->foreign('admin_principal_id')->references('id')->on('users')->onDelete('set null');
        });
        
        // Creamos un índice para id_admin para búsquedas rápidas
        Schema::table('users', function (Blueprint $table) {
            $table->index('id_admin', 'idx_users_id_admin');
            $table->index('modo_activo', 'idx_users_modo_activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Eliminar la clave foránea primero
            $table->dropForeign(['admin_principal_id']);
            
            // Eliminar índices
            $table->dropIndex('idx_users_id_admin');
            $table->dropIndex('idx_users_modo_activo');
            
            // Eliminar columnas en orden inverso
            $table->dropColumn([
                'admin_principal_id',
                'vinculado', 
                'id_admin',
                'modo_activo'
            ]);
        });
    }
};