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
            $table->string('estado');
            $table->string('descripcion');
            $table->unsignedBigInteger('mesa_id');
            $table->foreign('mesa_id')->references('id')->on('mesas')->onDelete('cascade');
            $table->float('monto');
            
            // $table->unsignedInteger('dealer')->nullable();
            // $table->unsignedInteger('small_blind')->nullable();
            // $table->unsignedInteger('big_blind')->nullable();
            // $table->unsignedInteger('jugadores');
            // $table->unsignedInteger('capacidad');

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
