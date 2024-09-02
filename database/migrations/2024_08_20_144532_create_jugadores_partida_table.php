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
        Schema::create('jugadores_partida', function (Blueprint $table) {
            $table->id();
            $table->decimal('cantidad_ficha_jugador',10,2)->default(0);
            $table->string('posicion_jugador_en_silla');
            $table->boolean('es_ganador')->default(false);
            $table->boolean('is_dealer')->default(false);
            $table->boolean('is_small_blind')->default(false);
            $table->boolean('is_big_blind')->default(false);
            $table->decimal('monto_apuesta',8,2)->default(0);
            $table->foreignId('partida_id')->constrained('partidas');
            $table->foreignId('user_id')->constrained('users');
            $table->string('user_retirado')->default('no');
            $table->string('estado')->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jugadores_partida');
    }
};
