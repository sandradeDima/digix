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
        Schema::create('rondas', function (Blueprint $table) {
            $table->id();
            $table->string('nro_ronda');
            $table->string('nombre'); //preflop, flop, turn, river
            $table->string('estado_ronda')->default('activo');
            $table->boolean('es_ganador')->default(false);
            $table->decimal('cantidad_ficha_bote',10,2)->default(0);
            $table->json('cartas_comunitarias');
            $table->foreignId('partida_id')->constrained('partidas');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rondas');
    }
};
