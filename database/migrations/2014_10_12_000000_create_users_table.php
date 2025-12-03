<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->text('dni'); // cifrado - ahora es texto largo
    $table->string('dni_hash')->unique(); // SHA256 del DNI plano
    $table->string('email')->unique();
    $table->text('telefono'); // cifrado - ahora es texto largo
    $table->string('password');
    $table->enum('tipo', ['usuario', 'admin_secundario', 'admin_principal'])->default('usuario');
    $table->string('foto_dni_path')->nullable();
    $table->boolean('verificado')->default(false);
    $table->timestamp('email_verified_at')->nullable();
    $table->integer('login_attempts')->default(0);
    $table->timestamp('locked_until')->nullable();
    $table->text('two_factor_secret')->nullable(); // ahora es texto largo
    $table->json('two_factor_recovery_codes')->nullable();
    $table->timestamp('two_factor_confirmed_at')->nullable();
    $table->rememberToken();
    $table->timestamps();
    $table->softDeletes();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
