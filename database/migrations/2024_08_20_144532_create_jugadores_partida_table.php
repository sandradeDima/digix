<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\Estado;

return new class extends Migration {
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
            $table->boolean('es_turno')->default(false);
            $table->integer('monto_apuesta')->default(0);
            $table->foreignId('partida_id')->constrained('partidas');
            $table->foreignId('user_id')->constrained('users');
            // $table->enum('estado_jugador',['sala_espera', 'activo', 'finalizado','retirado'])->default('sala_espera'); //sala_espera , activo , finalizado
            $table->enum(
                'estado_jugador',
                [
                    Estado::SALA_ESPERA->value,
                    Estado::ACTIVO->value,
                    Estado::FINALIZADO->value,
                    Estado::RETIRADO->value,
                ]
            )->default(Estado::SALA_ESPERA->value);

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
