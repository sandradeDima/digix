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
        Schema::create('detalle_motivo', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('estado')->default('activo');
            $table->foreignId('motivo_id')->constrained('motivo');
            $table->foreignId('saldo_id')->constrained('saldos');
            $table->foreignId('transaccion_id')->constrained('transacciones');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_motivo');
    }
};
