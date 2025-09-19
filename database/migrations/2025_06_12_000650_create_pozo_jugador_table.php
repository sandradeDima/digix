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
        Schema::create('pozo_jugador', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pozo_id')->constrained('pozo')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('monto_contribuido')->default(0);
            $table->boolean('elegible')->default(true);
            $table->timestamps();

            $table->unique(['pozo_id', 'user_id']);   // one row per player per pot
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pozo_jugador');
    }
};
