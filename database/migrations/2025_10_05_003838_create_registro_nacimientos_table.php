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
        Schema::create('registro_nacimientos', function (Blueprint $table) {
    $table->id();
    $table->string('digitador');
    $table->integer('anio');
    $table->string('n_libro', 50);
    $table->string('n_folio', 50);
    $table->date('fch_inscripcion');
    $table->text('nom_nac'); // cifrado - ahora es texto largo
    $table->text('dni_nac'); // cifrado - ahora es texto largo
    $table->integer('edad_nac');
    $table->date('fch_nac');
    $table->text('nom_padre'); // cifrado - ahora es texto largo
    $table->text('dni_padre'); // cifrado - ahora es texto largo
    $table->integer('edad_padre');
    $table->text('nom_madre'); // cifrado - ahora es texto largo
    $table->text('dni_madre'); // cifrado - ahora es texto largo
    $table->integer('edad_madre');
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
        Schema::dropIfExists('registro_nacimientos');
    }
};
