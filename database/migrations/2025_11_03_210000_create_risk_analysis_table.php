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
        Schema::create('risk_analysis', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45); // Soporta IPv4 e IPv6
            $table->text('user_agent')->nullable();
            $table->integer('risk_score')->default(0);
            $table->timestamp('last_activity')->nullable();
            $table->integer('total_requests')->default(0);
            $table->integer('failed_attempts')->default(0);
            $table->boolean('is_blocked')->default(false);
            $table->string('block_reason')->nullable();
            $table->timestamp('block_expires_at')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->boolean('is_proxy')->default(false);
            $table->boolean('is_vpn')->default(false);
            $table->boolean('is_datacenter')->default(false);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->index(['ip_address'], 'idx_ip_address');
            $table->index(['risk_score'], 'idx_risk_score');
            $table->index(['is_blocked', 'block_expires_at'], 'idx_blocked_expires');
            $table->index(['created_at'], 'idx_created_at');
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_analysis');
    }
};