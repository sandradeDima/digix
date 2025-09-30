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
        Schema::create('pozo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partida_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ronda_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ganador_id')->nullable()->constrained('users')->nullOnDelete();                  // set to NULL if user is deleted
            $table->unsignedBigInteger('monto')->default(0);
            $table->string('estado')->default('activo');
            $table->enum('estado_pozo', ['abierto', 'cerrado'])->default('abierto');
            $table->enum('tipo', ['main', 'pagado'])->default('main');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pozo');
    }
};
