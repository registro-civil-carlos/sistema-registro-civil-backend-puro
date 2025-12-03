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
        Schema::create('registro_atenciones', function (Blueprint $table) {
            $table->id();
            $table->integer('anio');
            $table->string('n')->nullable();
            $table->date('fecha');
            $table->string('trabajador')->nullable();
            $table->string('n_trabajador')->nullable();
            $table->text('solicitante'); // cifrado - ahora es texto largo
            $table->text('dni_ruc'); // cifrado - ahora es texto largo
            $table->string('expediente')->nullable();
            $table->string('recibo')->nullable();
            $table->string('estado')->default('activo'); // anulado, cerrado, firmado
            $table->string('documento_path')->nullable();
            $table->string('hash_verificacion');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('registro_atenciones');
    }
};