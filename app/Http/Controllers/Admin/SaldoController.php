<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaldoRequest;
use App\Repositories\MonedasPredefinidasRepository;
use App\Repositories\MotivoRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;
use App\Services\Monedas\MonedasPredefinidasService;
use App\Services\SaldoService;
use App\Services\TransaccionService;
use App\Services\UsuarioService;
use App\Utils\RespuestaMensaje;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Throwable;


class SaldoController extends Controller
{
    private $saldoRepository, $monedasPredefRepository, $motivosRetiroRepository, $transacionesRepository;
    public function __construct(protected
        SaldoService $saldoService, protected
        TransaccionService $transaccionService, protected
        UsuarioService $usuarioService,
        SaldoRepository $saldoRepository,
        MonedasPredefinidasRepository $monedasPredefRepository,
        MotivoRepository $motivosRetiroRepository,
        TransaccionRepository $transacionesRepository, private
        MonedasPredefinidasService $monedasPredefService

        )
    {
        $this->saldoRepository = $saldoRepository;
        $this->monedasPredefRepository = $monedasPredefRepository;
        $this->motivosRetiroRepository = $motivosRetiroRepository;
        $this->transacionesRepository = $transacionesRepository;
    }

    public function listar(Request $request)
    {
        try {
            return Inertia::render('Admin/Saldo/index', [
                'monedas_agregar' => $this->monedasPredefService->obtenerMonedasIngreso(),
                'monedas_retiro' => $this->monedasPredefService->obtenerMonedasRetiro(),
                'motivos' => $this->motivosRetiroRepository->listar(),
                //   'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO
                'mensaje' => $request->get('mensaje', null),
                'status' => $request->get('status', null)
            ]);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }

    public function index()
    {
        try {
            return Inertia::render('Admin/Saldo/index', [
                'lista' => $this->saldoService->allp()
            ]);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function paginar(Request $request)
    {
        try {
            $query = $this->saldoService->obtenerJugadores();
            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $query
            );
            $listaExcel = $resultados->getCollection()->toArray();

            return response()->json(
            [
                'data' => $resultados,
                'listaExcel' => $listaExcel
            ]
            );
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function create()
    {
        try {
            $users = $this->usuarioService->listarPorAtributos([['rol', '=', 'jugador']]);
            return Inertia::render('Admin/Saldo/nuevo', [
                'users' => $users
            ]);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function show($usuarioId)
    {
        try {
            $transacciones = $this->usuarioService->obtenerTransaccion($usuarioId);

            return Inertia::render('Admin/Saldo/show', [
                'lista' => $transacciones
            ]);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function edit($usuarioId)
    {
        try {
            $transaciones = $this->usuarioService->listarTransacciones($usuarioId);
            return Inertia::render('Admin/Saldo/show', [
                'lista' => $transaciones
            ]);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function saldo_show_paginar(Request $request, $id)
    {
        try {
            $transaciones = $this->transaccionService->listarPorUsuario($id);
            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $transaciones
            );
            $listaExcel = $resultados->getCollection()->toArray();

            return response()->json(
            [
                'data' => $resultados,
                'listaExcel' => $listaExcel
            ]
            );
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function store(Request $request)
    {
        try {
            $this->saldoService->guardar($request->user_id, $request->saldo);

            return to_route('saldo.listar');
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function ingresar(SaldoRequest $request)
    {
        try {

            $this->saldoService->ingresar($request->user_id, $request->saldo, $request->motivo_id);

            return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
        }
        catch (Throwable $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
    public function retirar(SaldoRequest $request)
    {
        try {
            $this->saldoService->retirar($request->user_id, $request->motivo_id, $request->saldo);

            return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
        }
        catch (Throwable $e) {

            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }

    public function delete(Request $request)
    {
        try {
            $this->saldoService->eliminar($request->id);
            return to_route('saldo.listar', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO, 'status' => 'success']);
        }
        catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }

    public function obtenerSaldos($usuarioId)
    {
        try {
            $data = $this->saldoService->mostrar($usuarioId);

            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'dato' => $data,
                'estado' => 'success'
            ]);
        }
        catch (Throwable $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], 500);
        }
    }
}
