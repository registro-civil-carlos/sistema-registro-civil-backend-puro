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
        Schema::create('registro_defunciones', function (Blueprint $table) {
            $table->id();
            $table->string('digitador');
            $table->integer('anio');
            $table->string('n_libro', 50);
            $table->string('n_folio', 50);
            $table->date('fch_defuncion');
            $table->date('fch_inscripcion');
            $table->text('nom_difunto'); // cifrado - ahora es texto largo
            $table->text('dni_difunto'); // cifrado - ahora es texto largo
            $table->integer('edad_difunto');
            $table->text('observacion')->nullable();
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
        Schema::dropIfExists('registro_defunciones');
    }
};
