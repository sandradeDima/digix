<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HistorialPartidaService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Mesa;
class MonitoreoController extends Controller
{
    public function __construct(
        protected HistorialPartidaService $historialPartidaService,
    ) {
    }
    public function index()
    {
        $lista = Mesa::active()->orderBy("created_at", "desc")->paginate(10);
        return Inertia::render('Admin/Monitoreo/index', ['lista' => $lista]);

    }
    public function listar()
    {
        $lista = Mesa::active()
            ->with(['partidas.jugadores_partidas', 'partidas.rondas.carta_comunitarias'])
            // ->with(['partidas.jugadores_partidas', 'partidas.cartas_comunitarias']) 
            ->orderBy("created_at", "desc")
            ->paginate(12);

        // $lista = Mesa::active()->orderBy("created_at", "desc")->paginate(10);
        return Inertia::render('Admin/Monitoreo/index', ['lista' => $lista]);

    }

    public function historial_partidas()
    {
        $lista = $this->historialPartidaService->all();
        return Inertia::render('Admin/Monitoreo/HistorialPartida', ['lista' => $lista]);
    }

    public function historial_partidas_listar()
    {
        $lista = Mesa::active()
            ->with(['partidas.jugadores_partidas', 'partidas.rondas.carta_comunitarias'])
            // ->with(['partidas.jugadores_partidas', 'partidas.cartas_comunitarias']) 
            ->orderBy("created_at", "desc")
            ->paginate(12);

        // $lista = Mesa::active()->orderBy("created_at", "desc")->paginate(10);
        return Inertia::render('Admin/Monitoreo/HistorialPartida', ['lista' => $lista]);
    }

    public function historial_partidas_paginar(Request $request)
    {
        $query = $this->historialPartidaService->obtenerTodos();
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
}
