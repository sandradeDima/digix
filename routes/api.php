<?php

use App\Http\Controllers\Admin\MesaController;
use App\Http\Controllers\ApiClient\AuthController;


use App\Http\Controllers\ApiClient\HistorialPartidaController;
use App\Http\Controllers\ApiClient\LinkCodeController;
use App\Http\Controllers\ApiClient\PartidaController;
use Illuminate\Support\Facades\Route;




/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::group([
    'prefix' => 'auth',
    'namespace' => 'ApiClient',
], function () {


    Route::post('/login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('/verificarToken', [AuthController::class, 'verificarToken']);

    Route::post('/vincular_dispositivo', [LinkCodeController::class, 'verify'])->name('link_code.verify');
    Route::post('/verificar_vinculacion', [LinkCodeController::class, 'verify_is_vinculado']);


    Route::post('/emitir_evento', [PartidaController::class, 'emitir_evento'])->withoutMiddleware(['auth:api']);
    Route::post('/emitir_evento_mesa_agente', [MesaController::class, 'emitir_evento_mesa_agente'])->withoutMiddleware(['auth:api']);
    // TODO(compat-rollout): unified gameplay adapter route, keep legacy endpoints active during migration.
    Route::post('/accion', [PartidaController::class, 'accion'])->name('partida.accion');

    Route::post('/actualizar_informacion_partida', [PartidaController::class, 'actualizar_informacion_partida'])->withoutMiddleware(['auth:api']);
    Route::post('/registrar_historial_partida', [HistorialPartidaController::class, 'registrar_historial_partida'])->withoutMiddleware(['auth:api']);
    Route::post("/obtener_informacion_partida", [PartidaController::class, 'obtener_informacion_partida'])->withoutMiddleware(['auth:api']);
    Route::post("/enviar_informacion_partida", [PartidaController::class, 'enviar_informacion_partida'])->withoutMiddleware(['auth:api']);

    Route::post('/actualizar_apuesta_jugador', [PartidaController::class, 'actualizar_apuesta_jugador'])->withoutMiddleware(['auth:api']);






});

// TODO(compat-rollout): thin dealer adapter for community-card progression.
Route::post('/dealer/next_round', [PartidaController::class, 'dealer_next_round'])->name('dealer.next_round');
// TODO(compat-rollout): thin dealer adapter for deterministic winner resolution.
Route::post('/dealer/determine_winner', [PartidaController::class, 'dealer_determine_winner'])->name('dealer.determine_winner');
// TODO(compat-rollout): thin dealer adapter for restarting partida lifecycle.
Route::post('/dealer/restart_partida', [PartidaController::class, 'dealer_restart_partida'])->name('dealer.restart_partida');
