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
        Schema::create('pot_player', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pot_id')->constrained('pots')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('contributed')->default(0);
            $table->boolean('eligible')->default(true);
            $table->timestamps();

            $table->unique(['pot_id', 'user_id']);   // one row per player per pot
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pot_player');
    }
};
