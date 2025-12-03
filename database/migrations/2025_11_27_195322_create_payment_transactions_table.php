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
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('document_type'); // nacimiento, matrimonio, defuncion, otros
            $table->unsignedBigInteger('record_id'); // ID del registro (nacimiento, matrimonio, etc.)
            $table->decimal('amount', 8, 2);
            $table->string('payment_method'); // yape, plin, interbank, bcp, banco_nacion, bbva, pago_efectivo
            $table->string('email_destination'); // correo donde enviar el enlace
            $table->enum('status', ['pending', 'completed', 'expired', 'cancelled'])->default('pending');
            $table->string('qr_code')->nullable(); // URL o data del QR
            $table->string('payment_code', 12)->unique(); // código alfanumérico único
            $table->string('download_token')->nullable(); // token de descarga generado al completar
            $table->timestamp('expires_at'); // expiración de la transacción pendiente
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
