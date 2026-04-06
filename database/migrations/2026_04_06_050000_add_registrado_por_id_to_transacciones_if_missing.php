<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('transacciones')) {
            return;
        }

        if (!Schema::hasColumn('transacciones', 'registrado_por_id')) {
            Schema::table('transacciones', function (Blueprint $table) {
                $table->foreignId('registrado_por_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('transacciones') || !Schema::hasColumn('transacciones', 'registrado_por_id')) {
            return;
        }

        Schema::table('transacciones', function (Blueprint $table) {
            $table->dropForeign(['registrado_por_id']);
            $table->dropColumn('registrado_por_id');
        });
    }
};

