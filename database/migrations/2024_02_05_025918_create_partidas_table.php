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
        Schema::create('partidas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique(); // M1-P1, M1-P2, M1-P3, M1-P4
            $table->string('fecha_hora_iniciado');
            $table->string('fecha_hora_finalizado')->nullable();
            $table->decimal('monto_total_bote',10,2)->default(0);
            $table->string('estado_partida')->default("en_espera"); //en_espera,en_curso,pausa,finalizado,cancelado
            $table->string('tipo_poker')->default("Texas Hold em");
            $table->string('estado_juego')->default('iniciado'); // iniciado y cerrado
            $table->integer('tiempo_turno')->default(30); // Tiempo de turno en segundos
            $table->integer('time_bank')->default(60); // Time Bank en segundos
            
            $table->string('estado')->default('activo');
            $table->foreignId('ganador_id')->nullable()->constrained('users');
            $table->unsignedBigInteger('mesa_id');
            $table->foreign('mesa_id')->references('id')->on('mesas')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partidas');
    }
};
