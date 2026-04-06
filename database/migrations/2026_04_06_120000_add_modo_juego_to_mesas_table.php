<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mesas', function (Blueprint $table) {
            if (!Schema::hasColumn('mesas', 'modo_juego')) {
                $table->enum('modo_juego', ['manual', 'semi_automatica', 'automatica'])
                    ->default('semi_automatica')
                    ->after('modalidad');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mesas', function (Blueprint $table) {
            if (Schema::hasColumn('mesas', 'modo_juego')) {
                $table->dropColumn('modo_juego');
            }
        });
    }
};
