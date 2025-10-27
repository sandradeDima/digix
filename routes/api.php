<?php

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

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });
Route::group([
    'prefix' => 'auth',
    'namespace' => 'ApiClient',
], function () {
    /* login */
    Route::post('/login', [AuthController::class, 'login']);     ///login usuario  ok
    Route::post('/vincular_dispositivo', [LinkCodeController::class, 'verify'])->name('link_code.verify');   //ok
    Route::middleware('auth:api')->group(function () {
        Route::get('/verificarToken', [AuthController::class, 'verificarToken']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::post('/emitir_evento', [PartidaController::class, 'emitir_evento'])->withoutMiddleware(['auth:api']);  //emite eventos [Laravel Broadcasting]
        Route::post('/actualizar_informacion_partida', [PartidaController::class, 'actualizar_informacion_partida'])->withoutMiddleware(['auth:api']);    // actualiza  mesa,partida, ronda,carta_comunitaria,pozos,accion_permitida,pozo_ganador
        Route::post('/registrar_historial_partida', [HistorialPartidaController::class, 'registrar_historial_partida'])->withoutMiddleware(['auth:api']); // registra historial de la partida
        Route::post("/enviar_informacion_partida", [PartidaController::class, 'enviar_informacion_partida'])->withoutMiddleware(['auth:api']);

 
    });

 
   
});




 
