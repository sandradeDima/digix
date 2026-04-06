<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            if (!Schema::hasColumn('partidas', 'ready_deadline_at')) {
                $table->timestamp('ready_deadline_at')
                    ->nullable()
                    ->after('fecha_hora_finalizado');
            }
        });

        Schema::table('jugadores_partida', function (Blueprint $table) {
            if (!Schema::hasColumn('jugadores_partida', 'listo_siguiente_partida')) {
                $table->boolean('listo_siguiente_partida')
                    ->default(false)
                    ->after('time_banks_restantes_jugador');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jugadores_partida', function (Blueprint $table) {
            if (Schema::hasColumn('jugadores_partida', 'listo_siguiente_partida')) {
                $table->dropColumn('listo_siguiente_partida');
            }
        });

        Schema::table('partidas', function (Blueprint $table) {
            if (Schema::hasColumn('partidas', 'ready_deadline_at')) {
                $table->dropColumn('ready_deadline_at');
            }
        });
    }
};
