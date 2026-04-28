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
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\MonitoreoController;
/* |-------------------------------------------------------------------------- | Web Routes |-------------------------------------------------------------------------- | | Here is where you can register web routes for your application. These | routes are loaded by the RouteServiceProvider within a group which | contains the "web" middleware group. Now create something great! | */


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
        'prefix' => 'admin',
        'namespace' => 'Admin'
    ],
    function () {

        // Route::post('/pausar_partida', [PartidaController::class, 'pausar_partida'])->name('partida.pausar');
        Route::middleware(['auth:sanctum', 'admin'])->group(
            function () {
            Route::get('/home', [AdminController::class, 'index'])->name('admin.home');

            Route::get('/dispositivos', [DispositivoControlller::class, 'index'])->name('dispositivo.index'); //muestra la vista del los dispositivos en el panel admin 
            Route::get('/dispositivo-listar', [DispositivoControlller::class, 'listar'])->name('dispositivo.listar'); //muestra la vista Dispositivos
            Route::get('/dispositivo-paginar', [DispositivoControlller::class, 'paginar'])->name('dispositivo.paginar'); //muestra listado filtrado dispositivos
            Route::get('/create-dispositivo', [DispositivoControlller::class, 'create'])->name('dispositivo.create'); // muestra vista para crear Dispositivos   
            Route::post('/store-dispositivo', [DispositivoControlller::class, 'store'])->name('dispositivo.store'); //  guarda datos de Dispositivos   
            Route::get('/edit-dispositivo/{slug}', [DispositivoControlller::class, 'edit'])->name('dispositivo.edit'); // muestra vista para editar Dispositivos   
            Route::post('/update-dispositivo', [DispositivoControlller::class, 'update'])->name('dispositivo.update'); // actualiza los datos Dispositivos   
            Route::post('/delete-dispositivo', [DispositivoControlller::class, 'delete'])->name('dispositivo.delete'); // eliminado logico  de item  Dispositivo   
            Route::post('/desvincular-dispositivos', [DispositivoControlller::class, 'desvincular_dispositivo'])->name('dispositivo.desvincular'); // desvincula dispositivo de la mesa [vinculado=0]
            Route::get('/dispositivos-inactivos', [DispositivoControlller::class, 'get_inactivo'])->name('dispositivo.inactivo'); //listado paginado de dispositivos inactivos
            Route::post('/dispositivos-activate', [DispositivoControlller::class, 'activate'])->name('dispositivo.activate'); //activa un dispositivo valor [vinculado=0]
    
            Route::get('/mesas', [MesaController::class, 'index'])->name('mesa.index'); // //muestra la vista con el listado paginado del los mesa en el panel admin
            Route::get('/mesa-listar', [MesaController::class, 'listar'])->name('mesa.listar'); //muestra la vista sin datos del los mesa en el panel admin
            Route::get('/mesa-paginar', [MesaController::class, 'paginar'])->name('mesa.paginar'); //muestra el listado paginado de los datos de mesa
            Route::get('/create-mesa', [MesaController::class, 'create'])->name('mesa.create'); // muestra vista para crear Mesa   
            Route::post('/store-mesa', [MesaController::class, 'store'])->name('mesa.store'); //  guarda datos de Mesa   
            Route::get('/edit-mesa/{slug}', [MesaController::class, 'edit'])->name('mesa.edit'); // muestra vista para editar Dispositivos 
            Route::post('/update-mesa', [MesaController::class, 'update'])->name('mesa.update'); //actualiza los datos de Mesa
            Route::post('/delete-mesa', [MesaController::class, 'delete'])->name('mesa.delete'); // eliminado logico  de item  Mesa 
            Route::get('/dispositivos-mesa/{slug}', [MesaController::class, 'mesa_dipositivos'])->name('mesa.dispositivos'); // obtiene los dispositivos activos relacionados a la mesa
            Route::post('/store-dispositivos-mesa', [MesaController::class, 'estore_dispositivo'])->name('mesa.estore_dispositivo'); //vincula los dispositivos con la mesa  // se puede validar que sea una mesa activa
            Route::get('/sillas-mesa/{slug}', [MesaController::class, 'mesa_sillas'])->name('mesa.sillas'); //obtiene un listado sillas relacionados a una mesa
            Route::get('/mesa-sillas-paginar/{slug}', [MesaController::class, 'mesa_sillas_paginar'])->name('mesa.sillas.paginar'); // retorna las sillas filtrando y paginando 
            Route::post('/finalizar_grupo', [MesaController::class, 'finalizar_grupo'])->name('mesa.finalizar_grupo'); // selecciona las partidas de la mesa y las actualiza en estado_partida == 'en_espera'
            Route::post('/cerrar_mesa', [MesaController::class, 'cerrar_mesa'])->name('mesa.cerrar_mesa'); /// actualiza el valor de las partidas de la mesa con el valor estado_partida='cerrada'
            Route::post('/abrir_mesa', [MesaController::class, 'abrir_mesa'])->name('mesa.abrir_mesa'); /// actualiza el valor de las partidas de la mesa con el valor estado_partida='en_curso'
            Route::get('/mesa-controlar-juego/{slug}', [MesaController::class, 'controlar_juego'])->name('mesa.controlar_juego');
            Route::get('/mesa-vista-grafica/{slug}', [MesaController::class, 'vista_grafica'])->name('mesa.vista_grafica');
            Route::get('/get-modalidades', [MesaController::class, 'get_modalidades'])->name('mesa.get_modalidades'); // obtiene un listado de las modalidades
            Route::post('/mesa-actualizar-modo-juego', [MesaController::class, 'actualizar_modo_juego'])->name('mesa.actualizar_modo_juego');

            Route::get('/mesa-configuracion-partida-actual/{slug}', [MesaController::class, 'configuracion_partida_actual'])->name('mesa.configuracion_partida_actual');



            Route::post('/create_partida', [PartidaController::class, 'crear_partida'])->name('partida.create'); // se crea la partida
            Route::get('/partida-listar', [PartidaController::class, 'listar'])->name('partida.listar'); //Muestra la vista Partida/index sin datos 
            Route::get('/filtrado-partida/{modalidad}/{fecha_inicio}/{fecha_fin}', [PartidaController::class, 'filtrado_partidas'])->name('partida.filtrado_partidas');
            Route::get('/partida-paginar', [PartidaController::class, 'paginar'])->name('partida.paginar'); //listado paginado de partidas 
            Route::post('/iniciar_partida', [PartidaController::class, 'iniciar_partida'])->name('partida.iniciar'); //cambia esl estado de la partida ='activa'
            Route::post('/iniciar_partida_nueva', [PartidaController::class, 'reiniciar_y_iniciar_partida'])->name('partida.iniciar_nueva');
            Route::post('/pausar_partida', [PartidaController::class, 'pausar_partida'])->name('partida.pausar'); //ok
            Route::post('/continuar_partida', [PartidaController::class, 'continuar_partida'])->name('partida.continuar'); //revisar posiblemen no se usa
            Route::post("/get_cartas_comunitarias", [PartidaController::class, 'get_cartas_comunitarias'])->name('partida.get_cartas_comunitarias'); //si se usa
            Route::post("/asignar_ganador_bote", [PartidaController::class, 'asignar_ganador_bote'])->name('partida.asignar_ganador_bote'); //conservar para el manejo manual
            Route::post("/repartir_saldos", [PartidaController::class, 'repartir_saldos'])->name('partida.repartir_saldos');
            Route::get('/partida-historial', [PartidaController::class, 'historial'])->name('partida.historial');
            Route::get('/partida-detalle/{codigo}', [PartidaController::class, 'partida_detalle'])->name('partida.detalle');
            Route::post('/asignar_ganador', [PartidaController::class, 'asignar_ganador'])->name('partida.asignar_ganador');
            Route::post('/finalizar_partida', [PartidaController::class, 'finalizar_partida'])->name('partida.finalizar');

            Route::post('/partida_avanzar_ronda', [PartidaController::class, 'avanzar_ronda_nueva'])->name('partida.avanzar_ronda_nueva');
            Route::post('/ejecutar_timer_jugador_turno', [PartidaController::class, 'ejecutar_timer_jugador_turno'])->name('partida.ejecutar_timer_jugador_turno');
            Route::post('/pasar_turno_jugador', [PartidaController::class, 'pasar_turno_jugador'])->name('partida.pasar_turno_jugador');
            Route::post('/retroceder_turno_jugador', [PartidaController::class, 'retroceder_turno_jugador'])->name('partida.retroceder_turno_jugador');

            Route::post('mesa-actualizar-modo-juego', [MesaController::class, 'mesa_actualizar_modo_juego'])->name('mesa.mesa_actualizar_modo_juego');

            ///mantener
    

            Route::get('/users', [UsuarioController::class, 'index'])->name('user.index');
            Route::get('/user-listar', [UsuarioController::class, 'listar'])->name('user.listar');
            Route::get('/user-paginar', [UsuarioController::class, 'paginar'])->name('user.paginar');
            Route::get('/user-vista360', [UsuarioController::class, 'vista_360'])->name('user.vista_360');
            Route::get('/users-create', [UsuarioController::class, 'create'])->name('user.create');
            Route::post('/users-store', [UsuarioController::class, 'store'])->name('user.store');
            Route::get('/users-edit/{id}', [UsuarioController::class, 'edit'])->name('user.edit');
            Route::post('/users-update', [UsuarioController::class, 'update'])->name('user.update');
            Route::post('/user-delete', [UsuarioController::class, 'eliminar'])->name('user.delete');
            Route::post('/user-update-photo', [UsuarioController::class, 'updatePhoto'])->name('user.update_photo'); // sube/reemplaza foto de perfil
            Route::post('/user-delete-photo', [UsuarioController::class, 'deletePhoto'])->name('user.delete_photo'); // elimina foto de perfil
            Route::get('/saldo-obtener/{id}', [UsuarioController::class, 'obtenerSaldos'])->name('saldo.obtener');
            Route::get('/user-movimientos-paginar/{usuarioId}', [UsuarioController::class, 'paginarMovimientos'])->name('user.movimientos.paginar');
            Route::get('/user-partidas-paginar/{usuarioId}', [UsuarioController::class, 'paginarPartidas'])->name('user.partidas.paginar');



            Route::get('/cartas', [CartaController::class, 'index'])->name('carta.index');
            Route::get('/carta-listar', [CartaController::class, 'listar'])->name('carta.listar');
            Route::get('/carta-paginar', [CartaController::class, 'paginar'])->name('carta.paginar');
            ///se mantiene 
            //   Route::get('/test', [PartidaController::class, 'test'])->name('partida.test');
    
            Route::post('/generate-code', [LinkCodeController::class, 'generate'])->name('link_code.generate'); // se mantinene 
            // Route::post('/verify_code', [LinkCodeController::class, 'verify'])->name('link_code.verify');
    

            Route::get('/fichas', [FichaController::class, 'index'])->name('ficha.index'); // ok
            Route::get('/create-ficha', [FichaController::class, 'create'])->name('ficha.create'); // ok
            Route::post('/store-ficha', [FichaController::class, 'store'])->name('ficha.store'); // ok
            Route::post('/delete-ficha', [FichaController::class, 'delete'])->name('ficha.delete'); // ok
    

            Route::get('/saldos', [SaldoController::class, 'index'])->name('saldo.index'); // ok    
            Route::get('/saldo-listar', [SaldoController::class, 'listar'])->name('saldo.listar'); // ok
            Route::get('/saldo-paginar', [SaldoController::class, 'paginar'])->name('saldo.paginar'); // ok
            Route::get('/create-saldo', [SaldoController::class, 'create'])->name('saldo.create'); // ok
            Route::get('/edit-saldo/{id}', [SaldoController::class, 'edit'])->name('saldo.edit'); // ok// ok
            Route::post('/store-saldo', [SaldoController::class, 'store'])->name('saldo.store'); // ok
            Route::post('/delete-saldo', [SaldoController::class, 'delete'])->name('saldo.delete'); // ok
            Route::get('/saldo-show/{id}', [SaldoController::class, 'show'])->name('saldo.show'); // ok
            Route::get('/saldo-show-paginar/{id}', [SaldoController::class, 'saldo_show_paginar'])->name('saldo.show.paginar'); // ok
    

            Route::post('/ingresar-saldo', [SaldoController::class, 'ingresar'])->name('saldo.ingresar'); // ok
            Route::post('/retirar-saldo', [SaldoController::class, 'retirar'])->name('saldo.retirar'); // ok
            Route::get('/monitoreo', [MonitoreoController::class, 'index'])->name('monitoreo.index');
            Route::get('/monitoreo-listar', [MonitoreoController::class, 'listar'])->name('monitoreo.listar');
            Route::get('/monitoreo-paginar', [MonitoreoController::class, 'paginar'])->name('monitoreo.paginar');
            Route::get('/monitoreo-show/{id}', [MonitoreoController::class, 'show'])->name('monitoreo.show');

            // prueba para json actualizado
            Route::get('/historial-partidas', [MonitoreoController::class, 'historial_partidas'])->name('monitoreo.historial_partidas');
            Route::get('/historial-partidas-listar', [MonitoreoController::class, 'historial_partidas_listar'])->name('monitoreo.historial_partidas_listar');
            Route::get('/historial-partidas-paginar', [MonitoreoController::class, 'historial_partidas_paginar'])->name('monitoreo.historial_partidas_paginar');


            Route::post('get_botes', [PartidaController::class, 'get_botes_partida']);
            Route::post('get_snapshot_mesa', [PartidaController::class, 'get_snapshot_mesa'])->name('partida.get_snapshot_mesa');
            Route::post("/get_cartas_comunitarias_finalizadas", [PartidaController::class, 'get_cartas_comunitarias_finalizadas'])->name('partida.get_cartas_comunitarias_finalizadas');
            Route::post('/determinar_ganador_bote', [PartidaController::class, 'determinar_ganador_bote']);

            Route::get('/motivos', [MotivoController::class, 'index'])->name('motivos.index');
            Route::get('/listar_motivos/{tipo}', [MotivoController::class, 'listar'])->name('motivos.listar');
            Route::get('/motivos-paginar', [MotivoController::class, 'paginar'])->name('motivos.paginar'); //lista los motivos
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


        }
        );
    }
);
