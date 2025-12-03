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
        Schema::create('registro_matrimonios', function (Blueprint $table) {
            $table->id();
            $table->string('digitador');
            $table->integer('anio');
            $table->string('n_libro', 50);
            $table->string('n_folio', 50);
            $table->date('fch_inscripcion');
            $table->date('fch_matrimonio');
            $table->text('nom_novio'); // cifrado - ahora es texto largo
            $table->text('dni_novio'); // cifrado - ahora es texto largo
            $table->integer('edad_novio');
            $table->text('nom_novia'); // cifrado - ahora es texto largo
            $table->text('dni_novia'); // cifrado - ahora es texto largo
            $table->integer('edad_novia');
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
        Schema::dropIfExists('registro_matrimonios');
    }
};