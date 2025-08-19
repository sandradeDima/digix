<?php

namespace App\Http\Controllers\Admin;

use App\Events\MesaCreated;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use Inertia\Inertia;
use App\Models\Mesa;
use App\Models\Silla;
use App\Models\Dispositivo;
use App\Models\User;
use App\Models\ApuestaEnRonda;
use App\Models\PartidaCartas;
use App\Http\Requests\MesaRequest;
use App\Models\UserDispositivo;
use App\Repositories\BaseRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\RondaRepository;
use Exception;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class MesaController extends Controller
{
    private $mesaRepository, $dispositivoRepository, $sillaRepository, $partidaRepository, $rondaRepository;
    public function __construct(
        MesaRepository $mesaRepository,
        DispositivoRepository $dispositivoRepository,
        SillaRepository $sillaRepository,
        PartidaRepository $partidaRepository,
        RondaRepository $rondaRepository
    ) {
        // $this->middleware('auth:sanctum');
        // $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository = $dispositivoRepository;
        $this->sillaRepository = $sillaRepository;
        $this->partidaRepository = $partidaRepository;
        $this->rondaRepository = $rondaRepository;
    }
    public function index()
    {
        return Inertia::render('Admin/Mesa/index', ['lista' => $this->mesaRepository->allp()]);
    }
    public function listar()
    {
        return Inertia::render('Admin/Mesa/index', []);
    }
    public function paginar(Request $request)
    {
        $query = $this->mesaRepository->obtenerTodos();
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $query
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        /*$resultados = $this->mesaRepository->allp();
            $listaExcel =  $resultados->items();*/
        return response()->json(
            [
                'data' =>  $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }
    public function create()
    {
        return Inertia::render('Admin/Mesa/nuevo');
    }
    public function store(MesaRequest $request)
    {
        error_log("llega antes del create");
        $item = new Mesa();
        $maxId = Mesa::max('id');
        $item->codigo = 'mesa-' . ($maxId + 1);
        $item->descripcion = $request->descripcion . ' ' . ($maxId + 1);
        $item->max_jugadores = $request->max_jugadores;
        $item->small_blind = $request->small_blind;
        $item->big_blind = $request->big_blind;
        $item->straddle = $request->straddle;
        //$item->save();
        $this->mesaRepository->save($item);
        error_log("llega despues del create");
        MesaCreated::dispatch($item);
        error_log("llega despues del dispatch");
        for ($i = 1; $i < 10; $i++) {
            $maxIdS = Silla::max('id');
            Silla::create([
                'nro_silla' => $i,
                'codigo' => 'S0' . ($maxIdS + 1),
                'orden' => $i,
                'ganador' => false,
                'estado_silla' => "disponible",
                'mesa_id' => $item->id,
            ]);
        }
        error_log('llega hasta aqui');
        return to_route('mesa.listar');
    }
    public function edit($slug)
    {
        $mesa = $this->mesaRepository->first_slug($slug);

        return Inertia::render('Admin/Mesa/editar', ['mesa' => $mesa]);
    }
    public function update(MesaRequest $request)
    {
        $item = Mesa::find($request->id);
        $item->codigo = $request->codigo;
        $item->descripcion = $request->descripcion;
        $item->max_jugadores = $request->max_jugadores;

        $item->straddle = $request->straddle;
        $item->small_blind = $request->small_blind;
        $item->big_blind = $request->big_blind;
        $item->time_bank = $request->time_bank;
        $item->max_time_bank = $request->max_time_bank;
        $item->tiempo_turno = $request->tiempo_turno;

        //$item->update();
        $this->mesaRepository->update($item);
        return to_route('mesa.listar');
    }
    public function delete(Request $request)
    {
        try {
            DB::beginTransaction();

            $item = Mesa::find($request->id);
            /* $item->estado = 'inactivo';
            $item->update();*/
            $this->mesaRepository->delete($item);

            //desvincular dispositivos
            $dispositivos = Dispositivo::where('mesa_id', $item->id)
                ->where('estado', 'activo')
                ->get();
            foreach ($dispositivos as $dispositivo) {
                $item_silla = $this->sillaRepository->first_codigo('dispositivo_id', $dispositivo->id);
                $item_silla->dispositivo_id = null;
                $item_silla->update();

                $dispositivo->vinculado = 0;
                $dispositivo->estado = 'inactivo';
                $dispositivo->update();
            }
 
            DB::commit();

            return to_route('mesa.listar');
        } catch (Exception $e) {
            DB::rollback();
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function mesa_dipositivos($slug)
    {
        $mesa = $this->mesaRepository->first_slug($slug);


        $dispositivos = $this->dispositivoRepository->dispositivo_disponible();
        $device_relacionado = $this->dispositivoRepository->get_relation_id('mesa_id', $mesa->id);

        return Inertia::render('Admin/Mesa/Partials/Mesa_dispositivo', [
            'mesa' => $mesa,
            'dispositivos' => $dispositivos,
            'device_relacionado' => $device_relacionado
        ]);
    }
    public function estore_dispositivo(Request $request)
    {
        $dispositivos = $request->selected_dispositivos;
        $mesa_id = $request->mesa_id;
        foreach ($dispositivos as $valor) {
            $model = $this->dispositivoRepository->first_key($valor);
            $model->mesa_id = $mesa_id;
            $model->vinculado = true;
            $model->update();
        }

        return to_route('mesa.listar');
    }
    public function mesa_sillas($slug)
    {
        $mesa = $this->mesaRepository->first_slug($slug);
        $sillas = $this->sillaRepository->get_relation_id('mesa_id', $mesa->id);


        //return $sillas;
        return Inertia::render('Admin/Mesa/Partials/Mesa_silla', [
            'mesa' => $mesa,
            'lista' => $sillas,
        ]);
    }

    public function mesa_sillas_paginar(Request $request, $slug)
    {
        $mesa = $this->mesaRepository->first_slug($slug);
        $sillas = $this->sillaRepository->active()->with('mesa', 'dispositivo')
            ->where('mesa_id', $mesa->id);

        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $sillas
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
                'mesa' => $mesa,
                'listaExcel' => $listaExcel
            ]
        );
    }
    public function finalizar_grupo(Request $request)
    {
        $partidas = $this->partidaRepository->get_partidas_finalizado_grupo_iniciado_mesa($request->id);
        foreach ($partidas as $key => $value) {
            if ($value->estado_partida == 'en_espera') {
                $value->estado_partida = 'cancelado';
            }
            $value->estado_juego = 'finalizado';
            $value->update();

          $this->partidaRepository->registrarBitacora($value,BaseRepository::ACCION_ACTUALIZAR);  
        }
        return to_route('mesa.listar');
    }
    public function controlar_juego($slug)
    {
        
        $mesa = $this->mesaRepository->first_slug($slug);

        // informacion de la partida
        //$mesa= $this->mesaRepository->first_codigo('codigo',$mesa->codigo_mesa);

        $partida = $this->partidaRepository->first_partida($mesa->id);


        $users = DB::table('users')
            ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
            ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
            ->join('saldos as s', 'users.id', '=', 's.user_id')
            ->where('partidas.id', $partida->id)
            ->where('jp.user_retirado','no')
            ->where('jp.estado_jugador', '=', 'activo')
            ->select(
                'users.id',
                'users.name',
                'users.username',
                'users.email',
                'users.profile_photo_path',
                's.saldo',
                'jp.id as jp_id',
                'jp.is_dealer',
                'jp.is_small_blind',
                'jp.is_big_blind',
                'jp.es_turno',
                'jp.es_ganador',
                'jp.user_id',
                'jp.partida_id',
                'jp.monto_apuesta',
                'jp.posicion_jugador_en_silla'
            )
            ->get();


        $resultado = [];
        $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partida->id);

        $cartas_cumunitarias = [];

        $cartas_cumunitarias = [];
        if ($partida->estado_partida != 'en_espera') {
            if ($ronda_en_curso !== null) {
                $cartas_cumunitarias = $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                // $cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id,4);
            } else {
                //$cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
            }
        }

        foreach ($users as $jugador) {
            $jugadorId = $jugador->id;

            if (!isset($resultado[$jugadorId])) {
                $resultado[$jugadorId] = [
                    'id' => $jugador->id,
                    'name' => $jugador->name,
                    'username' => $jugador->username,
                    'email' => $jugador->email,
                    'saldo' => $jugador->saldo,
                    'profile_photo_path' => $jugador->profile_photo_path,
                    'detalle' => [] // Subobjeto para jugadores_partida
                ];
            }

            $apuesta = null;
            if (!is_null($ronda_en_curso)) {
                $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
            }
            $cartas_user = [];
            if ($partida->estado_partida != 'en_espera') {
                $cartas_user = $this->get_cartas_preflop_user($partida->id, $jugador->id);
            }
            $resultado[$jugadorId]['detalle'] = (object)[
                'id' => $jugador->jp_id,
                'partida_id' => $jugador->partida_id,
                'user_id' => $jugador->user_id,
                'is_dealer' => $jugador->is_dealer,
                'is_small_blind' => $jugador->is_small_blind,
                'is_big_blind' => $jugador->is_big_blind,
                'es_turno' => $jugador->es_turno,
                'es_ganador' => $jugador->es_ganador,
                'monto_apuesta' => $jugador->monto_apuesta,
                'posicion_jugador_en_silla' => $jugador->posicion_jugador_en_silla,
                'apuesta' => $apuesta ? $apuesta->monto : 0,
                'cartas' => $cartas_user,

            ];
        }
        $jugadoresConDetalles = collect($resultado)->values();

        error_log("ronda en curso: $ronda_en_curso");
        return Inertia::render('Admin/Mesa/Partials/Mesa_controlJuego', [
            'mesa' => $mesa,
            'partida' => $partida, //object
            'jugadores_partida' => $jugadoresConDetalles,  //array
            'cartas_comunitarias' => $cartas_cumunitarias,
            'ronda_disponible' => $ronda_en_curso ? $ronda_en_curso->nro_ronda + 1 : 1,
        ]);
    }
    public function get_cartas_preflop_user($partidaId, $userId)
    {
        $jugadoresCartas = PartidaCartas::with('carta')->where('partida_id', $partidaId)->where('user_id', $userId)->get();
        $cartas = $jugadoresCartas->map(function ($item, $key) {
            return $item['carta'];
        });
        return $cartas;
    }
}
