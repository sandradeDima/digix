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
        Schema::create('monedas_predefinidas', function (Blueprint $table) {
            $table->id();
             $table->enum('tipo', ['ingreso', 'retiro']);    // ENUM('ingreso', 'retiro') 
             $table->integer('monto');
             $table->string('estado')->default('activo');
             $table->string('slug')->unique();
             $table->string('color');
          //  $table->integer('orden');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monedas_predefinidas');
    }
};
