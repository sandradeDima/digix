<?php

use App\Http\Controllers\Admin\PartidaController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BitacoraController;
use App\Http\Controllers\Admin\DispositivoControlller;
use App\Http\Controllers\Admin\MesaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\CartaController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\LinkCodeController;
use App\Http\Controllers\Admin\FichaController;
use App\Http\Controllers\Admin\MonedasPredefinidasController;
use App\Http\Controllers\Admin\SaldoController;
use App\Http\Controllers\Admin\MotivoController;
use App\Http\Controllers\PruebaController;
use Illuminate\Support\Facades\Auth;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/prueba-channel/{mesaId}', [App\Http\Controllers\ApiClient\PartidaController::class, 'get_partida_mesa_local']);


Route::get('/', function () {
     if (Auth::check()) {
        return redirect()->route('admin.home');
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});


Route::group(
    [
        'prefix'=>'admin',
        'namespace'=>'Admin'
    ], function(){

   // Route::post('/pausar_partida', [PartidaController::class, 'pausar_partida'])->name('partida.pausar');
    Route::middleware(['auth:sanctum','admin'])->group(function () {
        Route::get('/home', [AdminController::class, 'index'])->name('admin.home');

        Route::get('/dispositivos', [DispositivoControlller::class, 'index'])->name('dispositivo.index');
        Route::get('/dispositivo-listar', [DispositivoControlller::class, 'listar'])->name('dispositivo.listar');
        Route::get('/dispositivo-paginar', [DispositivoControlller::class, 'paginar'])->name('dispositivo.paginar');
        Route::get('/create-dispositivo', [DispositivoControlller::class, 'create'])->name('dispositivo.create');
        Route::post('/store-dispositivo', [DispositivoControlller::class, 'store'])->name('dispositivo.store');
        Route::get('/edit-dispositivo/{slug}', [DispositivoControlller::class, 'edit'])->name('dispositivo.edit');
        Route::post('/update-dispositivo', [DispositivoControlller::class, 'update'])->name('dispositivo.update');
        Route::post('/delete-dispositivo', [DispositivoControlller::class, 'delete'])->name('dispositivo.delete');
        Route::post('/desvincular-dispositivos', [DispositivoControlller::class, 'desvincular_dispositivo'])->name('dispositivo.desvincular');
        Route::get('/dispositivos-inactivos', [DispositivoControlller::class, 'get_inactivo'])->name('dispositivo.inactivo');
        Route::post('/dispositivos-activate', [DispositivoControlller::class, 'activate'])->name('dispositivo.activate');

        Route::get('/mesas', [MesaController::class, 'index'])->name('mesa.index');
        Route::get('/mesa-listar', [MesaController::class, 'listar'])->name('mesa.listar');
        Route::get('/mesa-paginar', [MesaController::class, 'paginar'])->name('mesa.paginar');
        Route::get('/create-mesa', [MesaController::class, 'create'])->name('mesa.create');
        Route::post('/store-mesa', [MesaController::class, 'store'])->name('mesa.store');
        Route::get('/edit-mesa/{slug}', [MesaController::class, 'edit'])->name('mesa.edit');
        Route::post('/update-mesa', [MesaController::class, 'update'])->name('mesa.update');
        Route::post('/delete-mesa', [MesaController::class, 'delete'])->name('mesa.delete');
        Route::get('/dispositivos-mesa/{slug}', [MesaController::class, 'mesa_dipositivos'])->name('mesa.dispositivos');
        Route::post('/store-dispositivos-mesa', [MesaController::class, 'estore_dispositivo'])->name('mesa.estore_dispositivo');
        Route::get('/sillas-mesa/{slug}', [MesaController::class, 'mesa_sillas'])->name('mesa.sillas');
        Route::get('/mesa-sillas-paginar/{slug}', [MesaController::class, 'mesa_sillas_paginar'])->name('mesa.sillas.paginar');
        Route::post('/finalizar_grupo', [MesaController::class, 'finalizar_grupo'])->name('mesa.finalizar_grupo');
        Route::post('/cerrar_mesa', [MesaController::class, 'cerrar_mesa'])->name('mesa.cerrar_mesa');
        Route::post('/abrir_mesa', [MesaController::class, 'abrir_mesa'])->name('mesa.abrir_mesa');
        Route::get('/mesa-controlar-juego/{slug}', [MesaController::class, 'controlar_juego'])->name('mesa.controlar_juego');
        Route::get('/get-modalidades', [MesaController::class, 'get_modalidades'])->name('mesa.get_modalidades');





        Route::post('/create_partida', [PartidaController::class, 'crear_partida'])->name('partida.create');
        Route::get('/partida-listar', [PartidaController::class, 'listar'])->name('partida.listar');
        Route::get('/filtrado-partida/{modalidad}/{fecha_inicio}/{fecha_fin}', [PartidaController::class, 'filtrado_partidas'])->name('partida.filtrado_partidas');
        Route::get('/partida-paginar', [PartidaController::class, 'paginar'])->name('partida.paginar');
        Route::post('/iniciar_partida', [PartidaController::class, 'iniciar_partida'])->name('partida.iniciar');
        Route::post('/iniciar_partida_nueva', [PartidaController::class, 'reiniciar_y_iniciar_partida'])->name('partida.iniciar_nueva');
        Route::post('/pausar_partida', [PartidaController::class, 'pausar_partida'])->name('partida.pausar');
        Route::post('/continuar_partida', [PartidaController::class, 'continuar_partida'])->name('partida.continuar');
        Route::post("/get_cartas_comunitarias",[PartidaController::class, 'get_cartas_comunitarias'])->name('partida.get_cartas_comunitarias');
        Route::post("/asignar_ganador_bote",[PartidaController::class, 'asignar_ganador_bote'])->name('partida.asignar_ganador_bote');
      //   Route::get('/test', [PartidaController::class, 'test'])->name('partida.test');


        Route::get('/users', [UsuarioController::class, 'index'])->name('user.index');
        Route::get('/user-listar', [UsuarioController::class, 'listar'])->name('user.listar');
        Route::get('/user-paginar', [UsuarioController::class, 'paginar'])->name('user.paginar');
        Route::get('/user-vista360', [UsuarioController::class, 'vista_360'])->name('user.vista_360');
        Route::get('/users-create', [UsuarioController::class, 'create'])->name('user.create');
        Route::post('/users-store', [UsuarioController::class, 'store'])->name('user.store');
        Route::get('/users-edit/{id}', [UsuarioController::class, 'edit'])->name('user.edit');
        Route::post('/users-update', [UsuarioController::class, 'update'])->name('user.update');
        Route::post('/user-delete', [UsuarioController::class, 'eliminar'])->name('user.delete');
        Route::get('/cartas', [CartaController::class, 'index'])->name('carta.index');
        Route::get('/carta-listar', [CartaController::class, 'listar'])->name('carta.listar');
        Route::get('/carta-paginar', [CartaController::class, 'paginar'])->name('carta.paginar');



        Route::post('/generate-code', [LinkCodeController::class, 'generate'])->name('link_code.generate');
        // Route::post('/verify_code', [LinkCodeController::class, 'verify'])->name('link_code.verify');


        Route::get('/fichas', [FichaController::class, 'index'])->name('ficha.index');
        Route::get('/create-ficha', [FichaController::class, 'create'])->name('ficha.create');
        Route::post('/store-ficha', [FichaController::class, 'store'])->name('ficha.store');
        Route::post('/delete-ficha', [FichaController::class, 'delete'])->name('ficha.delete');

        Route::get('/saldos', [SaldoController::class, 'index'])->name('saldo.index');
        Route::get('/saldo-listar', [SaldoController::class, 'listar'])->name('saldo.listar');
        Route::get('/saldo-paginar', [SaldoController::class, 'paginar'])->name('saldo.paginar');
        Route::get('/create-saldo', [SaldoController::class, 'create'])->name('saldo.create');
        Route::get('/edit-saldo/{id}', [SaldoController::class, 'edit'])->name('saldo.edit');
        Route::post('/store-saldo', [SaldoController::class, 'store'])->name('saldo.store');
        Route::post('/delete-saldo', [SaldoController::class, 'delete'])->name('saldo.delete');
        Route::get('/saldo-show/{id}', [SaldoController::class, 'show'])->name('saldo.show');
        Route::get('/saldo-show-paginar/{id}', [SaldoController::class, 'saldo_show_paginar'])->name('saldo.show.paginar');

         Route::post('/ingresar-saldo', [SaldoController::class, 'ingresar'])->name('saldo.ingresar');
         Route::post('/retirar-saldo', [SaldoController::class, 'retirar'])->name('saldo.retirar');


        Route::post('/get_ganador', [PartidaController::class, 'get_ganador2']);
        Route::post('get_botes', [PartidaController::class, 'get_botes_partida']);
        Route::post('/designarGanador',[PartidaController::class, 'designarGanador'])->name('partida.designarGanador');
        Route::post("/get_cartas_comunitarias_finalizadas",[PartidaController::class, 'get_cartas_comunitarias_finalizadas'])->name('partida.get_cartas_comunitarias_finalizadas');
        Route::post('/determinar_ganador_bote', [PartidaController::class, 'determinar_ganador_bote']);




        Route::get('/motivos', [MotivoController::class, 'index'])->name('motivos.index');
        Route::get('/listar_motivos/{tipo}', [MotivoController::class, 'listar'])->name('motivos.listar');


        Route::get('/motivos-paginar', [MotivoController::class, 'paginar'])->name('motivos.paginar');
        Route::get('/create-motivos', [MotivoController::class, 'create'])->name('motivos.create');
        Route::post('/store-motivos', [MotivoController::class, 'store'])->name('motivos.store');
        Route::get('/edit-motivos/{slug}', [MotivoController::class, 'edit'])->name('motivos.edit');
        Route::post('/delete-motivos', [MotivoController::class, 'delete'])->name('motivos.delete');
        Route::post('/update-motivos', [MotivoController::class, 'update'])->name('motivos.update');


        Route::get('/monedas-predef', [MonedasPredefinidasController::class, 'index'])->name('monedas_predefinidas.index');
        Route::post('/store-monedas-predef', [MonedasPredefinidasController::class, 'store'])->name('monedas_predefinidas.store');
        Route::post('/update-monedas-predef', [MonedasPredefinidasController::class, 'update'])->name('monedas_predefinidas.update');
        Route::post('/delete-monedas-predef', [MonedasPredefinidasController::class, 'delete'])->name('monedas_predefinidas.delete');

        Route::get('/bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');
        Route::get('/bitacora-paginar', [BitacoraController::class, 'paginar'])->name('bitacora.paginar');

        Route::get('/configuracion-show', [ConfiguracionController::class, 'index'])->name('configuracion.index');
        Route::post('/configuracion-update', [ConfiguracionController::class, 'update'])->name('configuracion.update');
        Route::get('/configuracion-get-dato', [ConfiguracionController::class, 'get_dato'])->name('configuracion.getdato');




    });
}
);

Route::get('/prueba', [PruebaController::class, 'index'])->name('prueba.index');
