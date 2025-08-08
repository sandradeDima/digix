<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Inertia\Inertia;
use App\Models\Saldo;
use App\Models\Transaccion;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Utils\RespuestaMensaje;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\SaldoRequest;
use App\Http\Controllers\Controller;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;
use App\Repositories\MotivoRetiroRepository;
use App\Repositories\MonedasPredefinidasRepository;
use App\Services\Monedas\MonedasPredefinidasService;



class SaldoController extends Controller
{
    private $saldoRepository, $monedasPredefRepository,$motivosRetiroRepository,$transacionesRepository;
    public function __construct(SaldoRepository $saldoRepository, MonedasPredefinidasRepository $monedasPredefRepository,
                MotivoRetiroRepository $motivosRetiroRepository, TransaccionRepository $transacionesRepository,
                private MonedasPredefinidasService $monedasPredefSrv

    )
    {
        $this->saldoRepository = $saldoRepository;
        $this->monedasPredefRepository = $monedasPredefRepository;
        $this->motivosRetiroRepository = $motivosRetiroRepository;
        $this->transacionesRepository = $transacionesRepository;
    }

    public function listar(Request $request)
    {



        return Inertia::render('Admin/Saldo/index',[
            'monedas_agregar'=>$this->monedasPredefSrv->get_monedas_ingreso(),
            'monedas_retiro'=>$this->monedasPredefSrv->get_monedas_retiro(),
            'motivos'=>$this->motivosRetiroRepository->listar(),
          //   'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO
             'mensaje' => $request->get('mensaje', null),
             'status'=>$request->get('status', null)

        ]);
    }

    public function index()
    {
        //return $this->saldoRepository->allp();
        return Inertia::render('Admin/Saldo/index', [
            'lista' => $this->saldoRepository->allp()
        ]);
    }
    public function paginar(Request $request)
    {
        $query = $this->saldoRepository->obtenerJugadores();
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $query
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }
    public function create()
    {
        $users = User::active()->where('rol', 'jugador')->get();
        return Inertia::render('Admin/Saldo/nuevo', [
            'users' => $users
        ]);
    }
    public function show($id)
    {
        $transaciones = User::where('id', $id)->withSum('saldo', 'saldo')
            ->with(['transacciones' => function ($query) {
                $query->orderBy('fecha_transaccion', 'desc');
            }])

            ->first();
        // return $transaciones;
        return Inertia::render('Admin/Saldo/show', [
            'lista' => $transaciones
        ]);
    }

    public function edit($id)
    {

        $transaciones = User::where('id', '=', $id)->withSum('saldo', 'saldo')
            ->with(['transacciones' => function ($query) {
                $query->orderBy('fecha_transaccion', 'desc');
            }])

            ->first();
        // return $transaciones;
        return Inertia::render('Admin/Saldo/show', [
            'lista' => $transaciones
        ]);
    }

    public function saldo_show_paginar(Request $request, $id)
    {
        $transaciones = Transaccion::where('user_id', $id)->orderBy('fecha_transaccion', 'desc');
        
        //verificar si es necesario devolver solo un registro como estaba antes
        //code: ->first();
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $transaciones
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->saldoRepository->first_codigo('user_id', $request->user_id);
            if ($fndsaldo) {
                $item =  Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $request->saldo;
                $item->fecha_actualizacion = $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;
                //$item->update();

                $this->saldoRepository->save($item);
            } else {
                $item = new Saldo();
                $item->saldo = $request->saldo;
                $item->fecha_actualizacion = $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;
                //$item->save();
                $this->saldoRepository->save($item);
            }

            $itemTransac = new Transaccion();
            $itemTransac->monto = $request->saldo;
            $itemTransac->tipo_transaccion = 'ingreso';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $request->user_id;
            //$itemTransac->save();
            $this->transacionesRepository->save($itemTransac);


            DB::commit();
            return to_route('saldo.listar');
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'message' => $e->getMessage(),
                'errors' => 'Ups ocurrio una excepción',
            ], 405);
            // Manejar la excepción
        } catch (\Throwable $th) {
            DB::rollback();
            //throw $th;
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function ingresar(SaldoRequest $request)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->saldoRepository->first_codigo('user_id', $request->user_id);
            if ($fndsaldo) {
                $item =  Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $request->saldo;
                $item->fecha_actualizacion = $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;
                //  $item->update();
                $this->saldoRepository->save($item);
            } else {
                $item = new Saldo();
                $item->saldo = $request->saldo;
                $item->fecha_actualizacion = $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;

                $this->saldoRepository->save($item);
                //$item->save();
            }

            $itemTransac = new Transaccion();
            $itemTransac->monto = $request->saldo;
            $itemTransac->tipo_transaccion = 'ingreso';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $request->user_id;
            $itemTransac->save();


            DB::commit();
            return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'message' => $e->getMessage(),
                'errors' => 'Ups ocurrio una excepción',
            ], 405);
            // Manejar la excepción
        } catch (\Throwable $th) {
            DB::rollback();
            //throw $th;
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function retirar(SaldoRequest $request)
    {
        try {
            DB::beginTransaction();

            $fndsaldo = $this->saldoRepository->first_codigo('user_id', $request->user_id);

            if ($fndsaldo) {
                $item =  Saldo::find($fndsaldo->id);
                $saldo_op = $item->saldo - $request->saldo;

                if ($saldo_op >= 0) {
                    $item->saldo = $saldo_op;
                    $item->fecha_actualizacion = $this->saldoRepository->get_current_date();
                    $item->user_id = $request->user_id;
                    $motivo = $this->motivosRetiroRepository->first_key($request->motivo_id);
                    //  return $motivo;
                    //$item->motivo_retiro="listado retiro";
                    $item->update();

                    $this->saldoRepository->saveBitacora($item, $motivo);
                } else {

                    DB::rollback();
                    return to_route('saldo.listar', ['mensaje' => 'Saldo insuficiente para realizar el retiro.', 'status' => 'error']);
                }
            }
            $itemTransac = new Transaccion();
            $itemTransac->monto = $request->saldo;
            $itemTransac->tipo_transaccion = 'retiro';
            $itemTransac->fecha_transaccion = $item->fecha_actualizacion;
            $itemTransac->user_id = $request->user_id;
            $itemTransac->save();


            DB::commit();
            return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'message' => $e->getMessage(),
                'errors' => 'Ups ocurrio una excepción',
            ], 405);
            // Manejar la excepción
        } catch (\Throwable $th) {
            DB::rollback();
            //throw $th;
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        $item = $this->saldoRepository->first_key($request->id);
        /* $item->estado= 'inactivo';
        $item->update();
        */
        $this->saldoRepository->delete($item);
        // return to_route('ficha.index');
        return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
    }
}
