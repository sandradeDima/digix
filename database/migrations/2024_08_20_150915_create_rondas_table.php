<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\Estado;
return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rondas', function (Blueprint $table) {
            $table->id();
            $table->string('nro_ronda');
            $table->string('nombre'); //preflop, flop, turn, river
            $table->enum(
                'estado_ronda',
                [
                    Estado::PENDIENTE->value,
                    Estado::EN_CURSO->value,
                    Estado::FINALIZADA->value,
                    Estado::CANCELADO->value
                ]
            )
                ->default(Estado::PENDIENTE->value);  // pendiente , en_curso, finalizado,cancelado
            $table->string('estado')->default('activo');
            $table->integer('monto_bote')->default(0);
            $table->foreignId('partida_id')->constrained('partidas')->onUpdate('cascade')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rondas');
    }
};
