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
        Schema::create('user_dispositivo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('dispositivo_id')->constrained('dispositivos')->onUpdate('cascade')->onDelete('cascade');
            $table->timestamp('fecha_hr_conectado');
            $table->timestamp('fecha_hr_desconectado')->nullable();
            $table->boolean('estado_conectado')->default(1);
            $table->string('estado')->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_dispositivo');
    }
};
