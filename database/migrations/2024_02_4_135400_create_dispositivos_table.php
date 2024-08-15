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
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_dispositivo')->unique();
            $table->string('nombre'); 
            $table->string('estado_dispositivo')->default('disponible'); //activo or inactivo
            $table->boolean('vinculado')->default(false); //activo or inactivo
            // $table->foreignId('user_id')->constrained('users');
            $table->string('slug')->unique();
            $table->string('estado')->default('activo');
            
            $table->foreignId('mesa_id')->nullable()->constrained('mesas');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispositivos');
    }
};
