<?php

use App\Http\Controllers\CartasController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});


Route::get('/get_cartas', [CartasController::class, 'getCartas']);
Route::get('/get_salas',[UserController::class, 'getSalas']);
Route::post('/get_sala',[UserController::class, 'getSala']);
Route::post('/get_user', [UserController::class, 'getUser']);
Route::post('/ingresar_sala', [UserController::class, 'ingresarSala']);
Route::post('/iniciar_juego', [UserController::class, 'iniciarJuego']);

////funciones solo para la demostracion
Route::post('/declarar_ganador_rival', [UserController::class, 'declararGanadorRival']);
Route::post('/pasar_turno', [UserController::class, 'pasarTurno']);
Route::post('/igualar_apuesta', [UserController::class, 'igualarApuesta']);

//solo para probar desde la web
Route::get("/iniciar_partida", [UserController::class, 'comenzarPartida']);



Route::get("/get_cartas_partida", [UserController::class, 'getCartasPartida']);
Route::get('/disparar_evento', function (){
    $partida=\App\Models\Partida::find(1);
    event(new \App\Events\PartidaStatusChanged($partida));
    return "Iniciando Canales de Partidas";
});
