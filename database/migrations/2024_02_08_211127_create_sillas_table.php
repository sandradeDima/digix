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
        Schema::create('sillas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mesa_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('posicion');
            $table->string('estado_silla')->default('disponible'); //disponible,ocupado
            $table->boolean('ganador')->default(false);
            $table->foreign('mesa_id')->references('id')->on('mesas')->onDelete('cascade');
            // $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('estado')->default('activo');
            $table->foreignId('dispositivo_id')->nullable()->constrained('dispositivos');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Schema::dropIfExists('sala_users');
        Schema::dropIfExists('sillas');
    }
};
