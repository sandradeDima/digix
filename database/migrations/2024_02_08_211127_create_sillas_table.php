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
            $table->unsignedBigInteger('sala_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('posicion');
            $table->string('estado')->default('vacia');
            $table->boolean('ganador')->default(false);
            $table->foreign('sala_id')->references('id')->on('salas')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->boolean('dealer')->default(false);
            $table->boolean('small_blind')->default(false);
            $table->boolean('big_blind')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sala_users');
    }
};
