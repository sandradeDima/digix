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
        Schema::create('apuestas_en_ronda', function (Blueprint $table) {
            $table->id();
            $table->integer('monto');
            $table->string('accion_jugador'); //igualar,pasar,subir,retirarse,all_in,bet
            // $table->enum(
            //     'accion_jugador',
            //     [
            //         Estado::IGUALAR->value,
            //         Estado::PASAR->value,
            //         Estado::SUBIR->value,
            //         Estado::RETIRARSE->value,
            //         Estado::ALL_IN->value,
            //         Estado::APOSTAR->value,
            //     ]
            // )->default(Estado::PASAR->value);


            $table->foreignId('ronda_id')->constrained('rondas')->onUpdate('cascade')->onDelete('cascade');

            //$table->foreignId('ficha_id')->constrained('fichas');
            //$table->integer('tiempo_restante')->default(60); // Tiempo en segundos
            //$table->integer('time_bank')->default(60); // Tiempo adicional en segundos
            //$table->timestamp('ultima_accion')->nullable(); // Para controlar la última acción
            $table->string('estado')->default('activo');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apuestas_en_ronda');
    }
};
