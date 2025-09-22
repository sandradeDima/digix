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
            $table->integer('cantidad_ficha_jugador')->default(0);
            $table->string('posicion_jugador_en_silla');
            $table->boolean('es_ganador')->default(false);
            $table->boolean('is_dealer')->default(false);
            $table->boolean('is_small_blind')->default(false);
            $table->boolean('is_big_blind')->default(false);
            $table->boolean('es_turno')->default(true);
            $table->integer('monto_apuesta')->default(0);
            $table->foreignId('partida_id')->constrained('partidas');
            $table->foreignId('user_id')->constrained(table: 'users');
            // $table->string('user_retirado')->default('no'); // no y si solo se toma encuenta ajugadores no retirado
            $table->enum('estado_jugador',['sala_espera', 'activo', 'finalizado','retirado'])->default('sala_espera'); //sala_espera , activo , finalizado
            $table->string('estado')->default('activo');
            $table->integer('time_banks_restantes_jugador')->default(0);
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
