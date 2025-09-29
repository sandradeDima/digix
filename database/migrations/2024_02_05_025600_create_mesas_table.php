<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\Estado;
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('descripcion');
            $table->string('modalidad')->default('texas_holdem');
            // $table->enum('modalidad',['texas_holdem', 'omaha'])->default('texas_holdem');
            $table->integer('max_jugadores')->default(9);
            $table->integer('min_jugadores')->default(2);
            $table->integer('min_apuesta')->default(5);
            // $table->string('estado_mesa')->default('disponible'); //inactivo ,activa, en espera, finalizada
            $table->enum('estado_mesa',[
                Estado::DISPONIBLE->value,
                Estado::LISTA->value,
                Estado::ACTIVA->value,
                Estado::PAUSADA->value,
                Estado::FINALIZADA->value,
                Estado::CERRADA->value
            ])->default(Estado::DISPONIBLE->value);
            $table->string('slug')->unique();
            $table->string('estado')->default('activo');

            $table->integer('straddle')->default(0); //generalmente es el valor de la ciega mayor
            $table->integer('small_blind')->default(0);
            $table->integer('big_blind')->default(0); //siempre es mayoy a la ciega menor
            $table->integer('time_bank')->default(3);  //gratuito
            $table->integer('max_time_bank')->default(5); //comprando con fichas maximo
            $table->integer('tiempo_turno')->default(20); //segundos


            // $table->unsignedInteger('dealer')->nullable();
            // $table->unsignedInteger('small_blind')->nullable();
            // $table->unsignedInteger('big_blind')->nullable();
            // $table->unsignedInteger('jugadores');
            // $table->unsignedInteger('capacidad');
            // $table->unsignedInteger('jugadores_listos')->default(0);

            //relacionar con sillas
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
