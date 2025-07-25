<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Saldo;
use App\Models\Transaccion;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Repositories\SaldoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaldoController extends Controller
{
    private $saldoRepository;
    public function __construct(SaldoRepository $saldoRepository)
    {
        $this->saldoRepository = $saldoRepository;
    }

    public function listar(){
        return Inertia::render('Admin/Saldo/index',[
        ]);
    }

    public function index(){
        //return $this->saldoRepository->allp();
        return Inertia::render('Admin/Saldo/index',[
            'lista'=>$this->saldoRepository->allp()
        ]);
    }
    public function paginar(Request $request)
    {
        $query = $this->saldoRepository->obtenerTodos();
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
        $users= User::active()->where('rol','jugador')->get();
        return Inertia::render('Admin/Saldo/nuevo',[
            'users'=>$users
        ]);
    }
    public function show($id){
        $transaciones= User::where('id',$id)->withSum('saldo', 'saldo')
        ->with(['transacciones' => function($query){
            $query->orderBy('fecha_transaccion','desc');
        }])

        ->first();
       // return $transaciones;
        return Inertia::render('Admin/Saldo/show',[
            'lista'=>$transaciones
        ]);

    }
 
    public function edit($id){
       
        $transaciones= User::where('id','=',$id)->withSum('saldo', 'saldo')
        ->with(['transacciones' => function($query){
            $query->orderBy('fecha_transaccion','desc');
        }])

        ->first();
       // return $transaciones;
        return Inertia::render('Admin/Saldo/show',[
            'lista'=>$transaciones
        ]);

    }

    public function saldo_show_paginar(Request $request,$id)
    {
        $transaciones= Transaccion::where('user_id',$id)->orderBy('fecha_transaccion','desc');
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

            $fndsaldo= $this->saldoRepository->first_codigo('user_id',$request->user_id);
            if($fndsaldo){
                $item=  Saldo::find($fndsaldo->id);
                $item->saldo = $item->saldo + $request->saldo;
                $item->fecha_actualizacion= $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;
                $item->update();

            }else{
                $item= new Saldo();
                $item->saldo = $request->saldo;
                $item->fecha_actualizacion= $this->saldoRepository->get_current_date();
                $item->user_id = $request->user_id;
                $item->save();
            }

            $itemTransac= new Transaccion();
            $itemTransac->monto= $request->saldo;
            $itemTransac->tipo_transaccion= 'ingreso';
            $itemTransac->fecha_transaccion= $item->fecha_actualizacion;
            $itemTransac->user_id= $request->user_id;
            $itemTransac->save();


            DB::commit();
            return to_route('saldo.listar');


        }catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'code'=>404,
                'message' => $e->getMessage(),
                'errors' => 'Ups ocurrio una excepción',
            ], 405);
            // Manejar la excepción
        }
        catch (\Throwable $th) {
            DB::rollback();
            //throw $th;
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

    }

    public function delete(Request $request)
    {
        $item= $this->saldoRepository->first_key($request->id);
        $item->estado= 'inactivo';
        $item->update();
        return to_route('ficha.index');
    }


}
