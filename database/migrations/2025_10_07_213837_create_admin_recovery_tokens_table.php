<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_recovery_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_principal_id')->constrained('users');
            $table->string('token')->unique();
            $table->json('votos_admin_secundario')->nullable();
            $table->integer('votos_favor')->default(0);
            $table->integer('votos_contra')->default(0);
            $table->boolean('aprobado')->default(false);
            $table->timestamp('expiracion');
            $table->timestamps();

            $table->index(['token', 'expiracion']);
            $table->index(['admin_principal_id', 'aprobado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_recovery_tokens');
    }
};
