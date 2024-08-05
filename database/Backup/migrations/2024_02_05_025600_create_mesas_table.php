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
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo');
            $table->string('descripcion');
            $table->integer('max_players');
            $table->integer('min_bet');
            $table->string('estado_mesa')->defaultt('activa'); //activa, en espera, finalizada
            $table->string('estado');

            // $table->unsignedInteger('dealer')->nullable();
            // $table->unsignedInteger('small_blind')->nullable();
            // $table->unsignedInteger('big_blind')->nullable();
            // $table->unsignedInteger('jugadores');
            // $table->unsignedInteger('capacidad');
            $table->unsignedInteger('jugadores_listos')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mesas');
    }
};
