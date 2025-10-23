<?php

use App\Http\Controllers\ApiClient\AuthController;
use App\Http\Controllers\ApiClient\CartasController;
use App\Http\Controllers\ApiClient\FichaController;
use App\Http\Controllers\ApiClient\HistorialPartidaController;
use App\Http\Controllers\ApiClient\JugadasController;
use App\Http\Controllers\ApiClient\LinkCodeController;
use App\Http\Controllers\ApiClient\PartidaController;
use App\Http\Controllers\ApiClient\UserController;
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
    Route::post('/login', [AuthController::class, 'login']);     ///login usuario
    Route::post('/register', [AuthController::class, 'register']);  //crea un usuario



    Route::post('/vincular_dispositivo', [LinkCodeController::class, 'verify'])->name('link_code.verify');
    Route::post('/verificar_vinculacion', [LinkCodeController::class, 'verify_is_vinculado']); // retorna true si el dispositivo esta relacionado a una mesa y si existe ese codigo 
    Route::post('/test_pusher', [PartidaController::class, 'test_pusher']);  //test pusher
    Route::post('/finalizar_ronda', [PartidaController::class, 'finalizar_partida']); // busca la ronda de la partida y la actualiza con estado finalizado
    Route::post('/get_winner', [PartidaController::class, 'get_winner']);  // test *eliminar

    Route::post('/emitir_evento', [PartidaController::class, 'emitir_evento'])->withoutMiddleware(['auth:api']);  //emite eventos [Laravel Broadcasting]
    Route::post('/actualizar_informacion_partida', [PartidaController::class, 'actualizar_informacion_partida'])->withoutMiddleware(['auth:api']);    // actualiza  mesa,partida, ronda,carta_comunitaria,pozos,accion_permitida,pozo_ganador
    Route::post('/registrar_historial_partida', [HistorialPartidaController::class, 'registrar_historial_partida'])->withoutMiddleware(['auth:api']); // registra historial de la partida
    Route::post("/obtener_informacion_partida", [PartidaController::class, 'obtener_informacion_partida'])->withoutMiddleware(['auth:api']);
    Route::post("/enviar_informacion_partida", [PartidaController::class, 'enviar_informacion_partida'])->withoutMiddleware(['auth:api']);

    Route::middleware('auth:api')->group(function () {


        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('/verificarToken', [AuthController::class, 'verificarToken']);
        Route::get('/get_cartas', [CartasController::class, 'getCartas']);

        Route::get('/get_mesas', [UserController::class, 'getMesas']); //listado de mesas
        Route::post('/get_sala', [UserController::class, 'getSala']);   //
        Route::post('/get_user', [UserController::class, 'getUser']);
        Route::post('/ingresar_sala', [UserController::class, 'ingresarSala']);
        Route::post('/iniciar_juego', [UserController::class, 'iniciarJuego']);

        //funciones solo para la demostracion
        Route::post('/declarar_ganador_rival', [UserController::class, 'declararGanadorRival']);
        Route::post('/pasar_turno', [UserController::class, 'pasarTurno']);
        Route::post('/igualar_apuesta', [UserController::class, 'igualarApuesta']);

        //solo para probar desde la web
        Route::get("/iniciar_partida", [UserController::class, 'comenzarPartida']);
        Route::get("/get_cartas_partida", [UserController::class, 'getCartasPartida']);


        Route::get('/disparar_evento', function () {
            $partida = \App\Models\Partida::find(1);
            event(new \App\Events\PartidaStatusChanged($partida));
            return "Iniciando Canales de Partidas";
        });


        Route::post('/get_mesa_vinculado', [LinkCodeController::class, 'get_mesa_vinculado'])->name('link_code.get_mesa_vinculado');
        Route::post('/desvincular_dispositivo', [LinkCodeController::class, 'desvincular_dispositivo'])->name('link_code.desvincular_dispositivo');


        Route::get('/get_saldo', [FichaController::class, 'get_saldo']);
        Route::get('/get_fichas', [FichaController::class, 'get_fichas'])->name('ficha.get_fichas');
        Route::post('/crear_ficha', [FichaController::class, 'create_ficha']);

        Route::post("/get_cartas_partida_jugador", [UserController::class, 'get_cartas_partida_jugador']);
        //  Route::post("/get_ganador", [FichaController::class, 'get_ganador']);
        Route::post("/actualizar_bote", [FichaController::class, 'actualizar_bote']);



        //Route::post("/get_partida_mesa",[PartidaController::class, 'get_partida_mesa']);
        Route::post("/get_info_mesa", [PartidaController::class, 'get_partida_mesa']);
        Route::post("/get_cartas_comunitarias", [PartidaController::class, 'get_cartas_comunitarias']);
        Route::post("/get_rondas_partida", [PartidaController::class, 'get_rondas_partida']);
        Route::post("/get_repartir_cartas_preflop", [PartidaController::class, 'get_repartir_cartas_preflop']);
        Route::post("/iniciar_partida", [PartidaController::class, 'iniciar_partida']);



        Route::post("/apostar_ficha_en_partida_obligatoria", [PartidaController::class, 'apostar_ficha_en_partida_obligatoria']);
        Route::post("/apostar_ficha_en_partida", [PartidaController::class, 'apostar_ficha_en_partida']);
        Route::post("/guardar_apuestas_jugador", [PartidaController::class, 'guardar_apuestas_jugador']);






        Route::post('/get_ganador2', [JugadasController::class, 'get_ganador2']);
        Route::post('/usar_time_bank', [PartidaController::class, 'utilizar_time_bank_jugador']);
    });
});




Route::post('/get_ganador', [JugadasController::class, 'get_ganador']);
