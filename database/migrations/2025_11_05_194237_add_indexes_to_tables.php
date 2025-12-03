<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Índices para la tabla users (email y dni_hash son campos clave para búsquedas)
        Schema::table('users', function (Blueprint $table) {
            $table->index('email', 'users_email_index');
            $table->index('dni_hash', 'users_dni_hash_index');
            $table->index('tipo', 'users_tipo_index');
            $table->index('verificado', 'users_verificado_index');
            $table->index('created_at', 'users_created_at_index');
        });

        // Índices para la tabla registro_nacimientos (búsquedas por dni_nac)
        // Para columnas TEXT, usamos índices de prefijo con longitud específica
        DB::statement('CREATE INDEX registro_nacimientos_dni_nac_index ON registro_nacimientos (dni_nac(255))');
        DB::statement('CREATE INDEX registro_nacimientos_nom_nac_index ON registro_nacimientos (nom_nac(255))');
        Schema::table('registro_nacimientos', function (Blueprint $table) {
            $table->index('fch_nac', 'registro_nacimientos_fch_nac_index');
            $table->index('activo', 'registro_nacimientos_activo_index');
            $table->index('hash_verificacion', 'registro_nacimientos_hash_verificacion_index');
        });

        // Índices para la tabla registro_matrimonios
        // Revisamos si hay columnas TEXT/BLOB que requieran índices de prefijo
        DB::statement('CREATE INDEX registro_matrimonios_dni_novio_index ON registro_matrimonios (dni_novio(255))');
        DB::statement('CREATE INDEX registro_matrimonios_dni_novia_index ON registro_matrimonios (dni_novia(255))');
        Schema::table('registro_matrimonios', function (Blueprint $table) {
            $table->index('fch_matrimonio', 'registro_matrimonios_fch_matrimonio_index');
            $table->index('activo', 'registro_matrimonios_activo_index');
        });

        // Índices para la tabla registro_defunciones
        DB::statement('CREATE INDEX registro_defunciones_dni_difunto_index ON registro_defunciones (dni_difunto(255))');
        Schema::table('registro_defunciones', function (Blueprint $table) {
            $table->index('fch_defuncion', 'registro_defunciones_fch_defuncion_index');
            $table->index('activo', 'registro_defunciones_activo_index');
        });

        // Índices para la tabla auditoria (búsquedas por usuario e IP)
        Schema::table('auditoria', function (Blueprint $table) {
            $table->index('user_id', 'auditoria_user_id_index');
            $table->index('ip_address', 'auditoria_ip_address_index');
            $table->index('accion', 'auditoria_accion_index');
            $table->index('created_at', 'auditoria_created_at_index');
        });

        // Índices para la tabla registro_bloqueos
        Schema::table('registro_bloqueos', function (Blueprint $table) {
            $table->index('ip', 'registro_bloqueos_ip_index');
            $table->index('bloqueo_permanente', 'registro_bloqueos_bloqueo_permanente_index');
            $table->index('created_at', 'registro_bloqueos_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['users_email_index']);
            $table->dropIndex(['users_dni_hash_index']);
            $table->dropIndex(['users_tipo_index']);
            $table->dropIndex(['users_verificado_index']);
            $table->dropIndex(['users_created_at_index']);
        });

        Schema::table('registro_nacimientos', function (Blueprint $table) {
            $table->dropIndex(['registro_nacimientos_fch_nac_index']);
            $table->dropIndex(['registro_nacimientos_activo_index']);
            $table->dropIndex(['registro_nacimientos_hash_verificacion_index']);
        });
        
        // Eliminar índices creados con DB::statement
        DB::statement('DROP INDEX IF EXISTS registro_nacimientos_dni_nac_index ON registro_nacimientos');
        DB::statement('DROP INDEX IF EXISTS registro_nacimientos_nom_nac_index ON registro_nacimientos');

        // Eliminar índices creados con DB::statement para registro_matrimonios
        DB::statement('DROP INDEX IF EXISTS registro_matrimonios_dni_novio_index ON registro_matrimonios');
        DB::statement('DROP INDEX IF EXISTS registro_matrimonios_dni_novia_index ON registro_matrimonios');
        
        Schema::table('registro_matrimonios', function (Blueprint $table) {
            $table->dropIndex(['registro_matrimonios_fch_matrimonio_index']);
            $table->dropIndex(['registro_matrimonios_activo_index']);
        });

        // Eliminar índices creados con DB::statement para registro_defunciones
        DB::statement('DROP INDEX IF EXISTS registro_defunciones_dni_difunto_index ON registro_defunciones');
        
        Schema::table('registro_defunciones', function (Blueprint $table) {
            $table->dropIndex(['registro_defunciones_fch_defuncion_index']);
            $table->dropIndex(['registro_defunciones_activo_index']);
        });

        Schema::table('auditoria', function (Blueprint $table) {
            $table->dropIndex(['auditoria_user_id_index']);
            $table->dropIndex(['auditoria_ip_address_index']);
            $table->dropIndex(['auditoria_accion_index']);
            $table->dropIndex(['auditoria_created_at_index']);
        });

        Schema::table('registro_bloqueos', function (Blueprint $table) {
            $table->dropIndex(['registro_bloqueos_ip_index']);
            $table->dropIndex(['registro_bloqueos_bloqueo_permanente_index']);
            $table->dropIndex(['registro_bloqueos_created_at_index']);
        });
    }
};
