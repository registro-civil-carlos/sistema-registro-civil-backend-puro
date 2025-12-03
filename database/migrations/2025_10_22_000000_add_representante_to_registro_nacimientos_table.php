<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('registro_nacimientos', function (Blueprint $table) {
            $table->text('representante')->nullable(); // cifrado - ahora es texto largo
            $table->text('dni_representante')->nullable(); // cifrado - ahora es texto largo
            $table->integer('edad_representante')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('registro_nacimientos', function (Blueprint $table) {
            $table->dropColumn(['representante', 'dni_representante', 'edad_representante']);
        });
    }
};