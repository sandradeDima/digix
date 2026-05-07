<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Enums\Estado;
use App\Models\Ronda;
use App\Models\Partida;
use App\Models\CartaPrivada;
use App\Models\ApuestaEnRonda;
use App\Models\JugadoresPartida;
use Illuminate\Support\Facades\DB;
use App\Repositories\MesaRepository;
use App\Repositories\RondaRepository;
use App\Events\MostrarCartasComunitarias;
use App\Events\MostrarCartasComunitariasTurn;
use App\Events\MostrarCartasComunitariasRiver;
use App\Services\CartaService;

class PartidaRepository extends BaseRepository
{

    private $mesaRepository, $partidaRepository, $rondaRepository, $cartaService;
    public function __construct(Partida $partida, MesaRepository $mesaRepository, RondaRepository $rondaRepository, CartaService $cartaService)
    {
        parent::__construct($partida);
        $this->mesaRepository = $mesaRepository;
        $this->rondaRepository = $rondaRepository;
        $this->cartaService = $cartaService;
    }

    public function allp()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }
    public function obtenerPartida($mesaId)
    {
        return $this->model->active()->activas()->where('mesa_id', $mesaId)->first();
    }
    public function get_partida_actual($mesaId)
    {
        return $this->model->active()->partidaActual()->where('mesa_id', $mesaId)->first();
    }
    public function partidaDisponibleParaIngreso($mesaId)
    {
        return $this->model->active()->conEstados()->where('mesa_id', $mesaId)->latest('id')->first();
    }

    public function first_partida($mesa_id)
    {
        $partidasConMesas = DB::table('partidas as p')
            ->join('mesas as m', 'p.mesa_id', '=', 'm.id')

            ->where('p.mesa_id', '=', $mesa_id)


            ->where(function ($query) {
                $query->where('p.estado_partida', Estado::ESPERANDO_INICIO->value)
                    // ->orWhere('p.estado_partida', 'en_espera')
                    ->orWhere('p.estado_partida', Estado::ACTIVA->value)
                    ->orWhere('p.estado_partida', Estado::PAUSADA->value)
                    ->orWhere('p.estado_partida', Estado::ESPERANDO_GANADOR->value)
                    ->orWhere('p.estado_partida', Estado::FINALIZADA->value);
            })
            ->select(
                'p.id',
                'p.codigo',
                'p.monto_total_bote',
                'p.estado_partida',
                'p.mesa_id',
                'p.modalidad',
                'p.estado_juego',
                'p.ready_deadline_at',
                'm.descripcion as nombre_mesa',
                'm.tiempo_turno',
                'm.time_bank',
                'm.max_time_bank'
            )
            ->orderByDesc('p.id')
            ->first();

        return $partidasConMesas;

    }
    public function actualizarBotePartida($partidaId, $valorFicha)
    {
        $m_p = $this->model->active()->where('id', $partidaId)->first();

        $monto = $m_p->monto_total_bote + $valorFicha;
        return $this->actualizar($m_p, ['monto_total_bote' => $monto]);
    }
    public function get_partida_ronda($partida_id)
    {
        return $this->model->active()->where('id', $partida_id)->with('rondas')
            ->orderBy('created_at', 'asc')
            ->first();
    }

    public function get_partida_ronda_cartas($partidaId, $nroRonda)
    {
        return $this->model->active()->where('id', $partidaId)

            ->with([
                'rondas' => function ($query) use ($nroRonda) {
                    $query->where('nro_ronda', '<=', $nroRonda)->orderBy('nro_ronda', 'asc');
                }
            ])

            ->orderBy('created_at', 'asc')
            ->first();
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }


    public function get_partidas_activo_en_mesa($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->where('estado_juego', Estado::INICIADO->value)
            ->count();
    }

    public function get_partidas_finalizado_grupo_iniciado_mesa($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->where('estado_juego', 'en_curso')
            ->get();
    }

    public function get_partidas_mesa($mesa_id, $estado = null)
    {
        $query = $this->model->active()->where('mesa_id', $mesa_id);

        if ($estado !== null) {
            $query->where('estado_partida', $estado);
        }

        return $query->get();
    }


    public function get_ganador($partida_id)
    {

        $jugadores = CartaPrivada::with('carta')->where('partida_id', $partida_id)->get();

        $agrupadoPorUsuario = collect($jugadores)->groupBy('user_id')->map(function ($items, $key) {
            return [
                'nivel' => 0,
                'user_id' => $key,
                'cartas' => $items->map(
                    function ($item) {
                        return $item['carta'];
                    }
                )->toArray()
            ];
        })->values()->toArray();



        $rondas = Ronda::active()->where('nro_ronda', '>', 1)->where('partida_id', '=', $partida_id)->pluck('cartas_comunitarias');

        $resp = $rondas->map(function ($cartas) {
            return json_decode($cartas, true);
        });

        $cartas = array();

        foreach ($resp as $items) {
            foreach ($items as $carta) {
                array_push($cartas, $carta);
            }
        }

        return $cartas;
    }
    function actualizar_bote($ronda_id)
    {

        $apuestas_rondas = ApuestaEnRonda::where('ronda_id', '=', $ronda_id)->where('accion_jugador', '=', 'subir')->get();

        $apuesta_total = 0;
        foreach ($apuestas_rondas as $apuesta) {
            $apuesta_total = floatval($apuesta_total) + floatval($apuesta->monto);
        }


        $ronda = Ronda::where('id', '=', $ronda_id)->first();
        $ronda->monto_bote = floatval($apuesta_total);
        $ronda->save();

        $total_bote = Ronda::Encurso()->where('partida_id', '=', $ronda->partida_id)->sum('monto_bote');

        $partida = Partida::where('id', '=', $ronda->partida_id)->first();
        $partida->monto_total_bote = $total_bote;
        $partida->save();
    }



    public function get_partida_mesa_jugadores($mesa_id)
    {
        return $this->model->active()

            ->with([
                'jugadores_partidas' => function ($query) {
                    $query->where('estado', '=', 'activo')->with('user');
                }
            ])

            ->where('mesa_id', $mesa_id)
            ->where('estado_partida', 'en_espera')
            ->orwhere('estado_partida', 'en_curso')
            ->first();
    }
    public function emitir_evento_get_partida_mesa($codigoMesa)
    {

        try {
            error_log("entra a emitir_evento_get_partida_mesa");
            $mesa = $this->mesaRepository->first_codigo('codigo', $codigoMesa);
            error_log("mesa: " . $mesa);
            $partida = $this->first_partida($mesa->id);
            $users = DB::table('users')
                ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                ->join('saldos as s', 'users.id', '=', 's.user_id')
                ->where('partidas.id', $partida->id)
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

            if ($partida->estado_partida != 'en_espera') {
                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);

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
                error_log("ronda en curso---------------------: " . $ronda_en_curso);
                if (!is_null($ronda_en_curso)) {
                    error_log("ronda en curso: " . $ronda_en_curso->id);
                    error_log("jugador id: " . $jugador->id);
                    $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                    error_log("apuesta: " . $apuesta);
                }
                $cartas_user = [];
                if ($partida->estado_partida != 'en_espera') {
                    $cartas_user = $this->get_cartas_preflop_user($partida->id, $jugador->id);
                }

                $resultado[$jugadorId]['detalle'][] = [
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
            $jugadores = collect($resultado)->values();


            return true;
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }
    }
    public function get_cartas_preflop_user($partidaId, $userId)
    {
        $jugadoresCartas = CartaPrivada::with('carta')->where('partida_id', $partidaId)->where('user_id', $userId)->get();
        $cartas = $jugadoresCartas->map(function ($item, $key) {
            return $item['carta'];
        });
        return $cartas;
    }


    public function get_cartas_comunitarias_finalizadas($partidaId)
    {
        $cartas = $this->rondaRepository->get_cartas_comunitarias_finalizadas($partidaId);
        $cartas_comunitarias = [];

        foreach ($cartas as $key => $value) {
            $cartas_de_esta_ronda = $value->carta_comunitarias->pluck('carta')->all();
            $cartas_comunitarias = array_merge($cartas_comunitarias, $cartas_de_esta_ronda);
        }
        return $cartas_comunitarias;
    }
    public function get_cartas_comunitarias_ronda_en_curso($partidaId, $nroRonda)
    {
        try {

            $partida_ronda = $this->get_partida_ronda_cartas($partidaId, $nroRonda);

            $resultado = null;
            if (is_null($partida_ronda)) {
                //error_log("No existe la ronda");
                return [];
            }

            $arrar_cartas_r = $partida_ronda->rondas;
            //            error_log(json_encode($arrar_cartas_r));
            foreach ($arrar_cartas_r as $key => $ronda) {
                //                error_log("Ronda: " . json_encode($ronda));

                if ($nroRonda == $ronda->nro_ronda) {
                    error_log("la ronda seleccionada es: " . $ronda);
                    error_log("llega antes de los if statements");
                    error_log($key);
                    $comunitarias = null;
                    if ($key == 1) {
                        $cartas_flop = $arrar_cartas_r[$key]->cartas_comunitarias;
                        $comunitarias = json_decode($cartas_flop);
                    }
                    if ($key == 2) {
                        $cartas_flop = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        $cartas_turn = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value) {
                            array_push($cartas_flop, (object) $value);
                        }
                        $comunitarias = $cartas_flop;
                    }
                    if ($key == 3) {
                        $cartas_flop = json_decode($arrar_cartas_r[$key - 2]->cartas_comunitarias);
                        $cartas_turn = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        $cartas_river = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value_t) {
                            array_push($cartas_flop, (object) $value_t);
                        }
                        foreach ($cartas_river as $key => $value) {
                            array_push($cartas_flop, (object) $value);
                        }
                        $comunitarias = $cartas_flop;
                    }

                    if (!isset($resultado[$key])) {
                        $resultado = (object) [
                            'id' => $ronda->id,
                            'nro_ronda' => $ronda->nro_ronda,
                            'nombre' => $ronda->nombre,
                            'monto_bote' => $ronda->monto_bote,
                            'cartas_comunitarias' => $comunitarias
                        ];
                    }
                }
            }
            error_log("llego aqui");
            if ($resultado == null) {
                error_log("Resultado es null");
            } else {
                error_log("Resultado es no null");
                error_log(json_encode($resultado));
            }
            return $resultado->cartas_comunitarias ?? [];



        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }
    }

    public function get_bote_partida($partidaId)
    {
        return $this->model->active()->where('id', $partidaId)->first();
    }

    public function emitir_evento_cartas_comunitarias($mesaId, $partida, $cartasComunitarias)
    {
        MostrarCartasComunitarias::dispatch($mesaId, $partida, $cartasComunitarias);
    }

    public function emitir_evento_cartas_comunitarias_turn($mesaId, $partida, $cartasComunitarias)
    {
        error_log("EMITIR EVENTO CARTAS COMUNITARIAS TURNO");
        MostrarCartasComunitariasTurn::dispatch($mesaId, $partida, $cartasComunitarias);
    }

    public function emitir_evento_cartas_comunitarias_river($mesaId, $partida, $cartasComunitarias)
    {
        error_log("EMITIR EVENTO CARTAS COMUNITARIAS RIVER");
        MostrarCartasComunitariasRiver::dispatch($mesaId, $partida, $cartasComunitarias);
    }

    public function emitir_evento_finalizar_ronda($mesaId)
    {
        error_log("EMITIR EVENTO FINALIZAR RONDA");
    }

    public function getCodigo($partidaId)
    {
        return $this->model->active()->where('id', $partidaId)->value('codigo');
    }

    public function cambiarEstadoDePartida($partidaId, string $estadoPartida, string $estadoJuego)
    {
        $partida = $this->first_key($partidaId);
        return $this->actualizar($partida, [
            'estado_partida' => $estadoPartida,
            'estado_juego' => $estadoJuego
        ]);
    }


    public function obtenerTodos()
    {
        return $this->model->active()->conEstados()
            ->with(['ganador', 'mesa', 'jugadores_partidas'])
            ->withCount([

                'jugadores_partidas as jugadores_partidas_count' => function ($query) {
                    $query->where('estado', 'activo');
                }
            ])
            ->addSelect([
                'jugador_small_blind' => JugadoresPartida::select('users.name')
                    ->join('users', 'users.id', '=', 'jugadores_partida.user_id')
                    ->whereColumn('jugadores_partida.partida_id', 'partidas.id')
                    ->where('jugadores_partida.is_small_blind', true)
                    ->limit(1),

                'jugador_big_blind' => JugadoresPartida::select('users.name')
                    ->join('users', 'users.id', '=', 'jugadores_partida.user_id')
                    ->whereColumn('jugadores_partida.partida_id', 'partidas.id')
                    ->where('jugadores_partida.is_big_blind', true)
                    ->limit(1)
            ])
            ->orderByDesc('created_at');


    }



    public function filtrado_partidas($modalidad, $fecha_inicio, $fecha_fin)
    {

        $query = $this->model->active()->conEstados()
            ->with(['ganador', 'mesa'])
            ->withCount([

                'jugadores_partidas as jugadores_partidas_count' => function ($query) {
                    $query->where('estado', 'activo');
                }
            ])
            ->addSelect([
                'jugador_small_blind' => JugadoresPartida::select('users.name')
                    ->join('users', 'users.id', '=', 'jugadores_partida.user_id')
                    ->whereColumn('jugadores_partida.partida_id', 'partidas.id')
                    ->where('jugadores_partida.is_small_blind', true)
                    ->limit(1),

                'jugador_big_blind' => JugadoresPartida::select('users.name')
                    ->join('users', 'users.id', '=', 'jugadores_partida.user_id')
                    ->whereColumn('jugadores_partida.partida_id', 'partidas.id')
                    ->where('jugadores_partida.is_big_blind', true)
                    ->limit(1)
            ])
            ->whereBetween('fecha_hora_iniciado', [
                Carbon::parse($fecha_inicio)->startOfDay(),
                Carbon::parse($fecha_fin)->endOfDay(),
            ]);


        if ($modalidad !== 'Todas') {
            $query->where('modalidad', $modalidad);
        }

        return $query->orderByDesc('created_at')->get();

    }

    public function obtenerJugadorConectadoEnDispositivo($mesaId, $userId)
    {
        return $this->model->active()->activas()

            ->with([
                'jugadores_partidas' => function ($query) use ($userId) {
                    $query->where('estado', '=', 'activo')->where('user_id', $userId);
                }
            ])

            ->where('mesa_id', $mesaId)
            ->first();


    }


    public function obtener_partidas_usuario($userId)
    {
        // Obtener IDs de partidas donde participó el usuario
        $partidaIds = JugadoresPartida::where('user_id', $userId)
            ->pluck('partida_id');

        // Cargar partidas con sus relaciones necesarias para evitar N+1
        return Partida::whereIn('id', $partidaIds)
            ->with([
                'mesa',
                'jugadores_partidas.user.saldo',
                'rondas' => function ($query) {
                    $query->orderBy('nro_ronda', 'asc');
                }
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Transformar cada partida en la colección del paginador
    }
    public function obtener_query_partidas_usuario($userId)
    {
        $partidaIds = JugadoresPartida::where('user_id', $userId)
            ->pluck('partida_id');

        return Partida::whereIn('id', $partidaIds)
            ->with([
                'mesa',
                'jugadores_partidas.user.saldo',
                'rondas' => function ($query) {
                    $query->orderBy('nro_ronda', 'asc');
                }
            ])
            ->orderBy('created_at', 'desc');
    }
    /*
     private function obtenerCartasComunitarias($partidaId)
     {
     $rondas = Ronda::active()->with('carta_comunitarias.carta')
     ->where('partida_id', $partidaId)
     ->where('nombre', '!=', Estado::PRE_FLOP->value)
     ->get();
     return $rondas->mapWithKeys(function ($ronda) {
     $nombre = strtolower($ronda->nombre); // flop, turn, river
     $cartas = $ronda->carta_comunitarias->map(function ($cc) {
     return [
     'valor' => $cc->carta->valor,
     'palo' => $cc->carta->palo,
     ];
     }
     );
     return [$nombre => $cartas];
     })->toArray();
     // return $comunitarias;
     }
     private function formatearEstructuraPartida(Partida $partida)
     {
     // Encontrar la ronda actual o la última ronda ejecutada
     $ronda_en_curso = $partida->rondas->where('estado_ronda', Estado::EN_CURSO->value)->first();
     if (!$ronda_en_curso) {
     $ronda_en_curso = $partida->rondas->sortByDesc('nro_ronda')->first();
     }
     $rondaActualNombre = $ronda_en_curso ? $ronda_en_curso->nombre : "";
     $jugadores = $partida->jugadores_partidas->map(function ($jugador) use ($partida, $ronda_en_curso) {
     $user = $jugador->user;
     // Obtener datos de apuesta en la ronda
     $apuesta = null;
     if ($ronda_en_curso) {
     // Usamos el método estático del modelo para consistencia
     $apuesta = ApuestaEnRonda::where('ronda_id', $ronda_en_curso->id)
     ->where('user_id', $user->id)
     ->select(DB::raw('SUM(monto) as monto'), 'accion_jugador')
     ->groupBy('user_id', 'accion_jugador')
     ->first();
     }
     // Obtener cartas privadas del jugador en esta partida
     // Nota: Aquí se mantiene la llamada al service para asegurar compatibilidad de formato
     $cartas_privadas = $this->cartaService->obtenerCartaPrivadaUsuarioPartida($partida->id, $user->id);
     // Obtener time banks restantes (columna en jugadores_partida)
     $timeBanksRestantes = $jugador->time_banks_restantes_jugador;
     return [
     'id' => $user->id,
     'name' => $user->name,
     'username' => $user->username,
     'email' => $user->email,
     'saldo' => $user->saldo->saldo ?? 0,
     'avatar' => $user->profile_photo_path,
     'estado_jugador' => $jugador->estado_jugador,
     'posicion_silla' => $jugador->posicion_jugador_en_silla,
     'is_dealer' => $jugador->is_dealer,
     'is_small_blind' => $jugador->is_small_blind,
     'is_big_blind' => $jugador->is_big_blind,
     'apuesta_ronda' => $apuesta ? $apuesta->monto : 0,
     'apuesta_partida' => $jugador->monto_apuesta,
     "es_turno" => $jugador->es_turno,
     "time_banks_restantes" => $timeBanksRestantes ?: 0,
     'accion_jugador' => $apuesta ? $apuesta->accion_jugador : null,
     'cartas_privadas' => $cartas_privadas,
     ];
     })->values();
     // Obtener cartas comunitarias usando la lógica existente
     $cartas_com = $this->obtenerCartasComunitarias($partida->id);
     $cartas_comunitarias = array_merge(
     ["ronda_actual" => $rondaActualNombre],
     $cartas_com
     );
     // Estructura idéntica a obtener_info_partida_mesa
     $informacionMesa = [
     "id" => $partida->mesa->id ?? null,
     "mesa_id" => $partida->mesa->codigo ?? null,
     "estado_mesa" => $partida->mesa->estado_mesa ?? null,
     "modalidad" => $partida->mesa->modalidad ?? null,
     "small_blind" => $partida->mesa->small_blind ?? null,
     "big_blind" => $partida->mesa->big_blind ?? null,
     "ronda_actual" => $rondaActualNombre,
     "bote_total" => $partida->monto_total_bote,
     "tiempo_turno" => $partida->mesa->tiempo_turno ?? null,
     ];
     $informacionPartida = [
     "id" => $partida->id,
     "mesa_id" => $partida->mesa_id,
     "estado_partida" => $partida->estado_partida,
     "ronda_actual" => $rondaActualNombre,
     "jugadores" => $jugadores,
     "cartas_comunitarias" => $cartas_comunitarias,
     "pozos" => $this->obtenerPozos($partida->id),
     "ganadores" => $this->obtenerGanadores($partida->id),
     "turno_actual" => $this->obtenerTurnoActual($partida->id)
     ];
     return [
     'mesa' => $informacionMesa,
     'partida' => $informacionPartida,
     ];
     }  */


    public function finalizarPartidaCompleta($partida)
    {
        return $this->actualizar(
            $partida,
            [
                'estado_partida' => Estado::FINALIZADA->value,
                'fecha_hora_finalizada' => now()
            ]
        );
    }

    public function retroceder_jugador($mesaId)
    {


        $partida = $this->get_partida_actual($mesaId);

        if (!$partida) {
            return [
                'status' => 'error',
                'code' => 404,
                'message' => 'No se encontró la partida para la mesa'
            ];
        }

        $jugadores = $partida->jugadores_partidas()
            ->where('estado', 'activo')
            ->with([
                'user' => function ($query) {
                    $query->with('saldo');
                }
            ])
            ->get();

        if ($jugadores->isEmpty()) {
            return [
                'status' => 'error',
                'code' => 400,
                'message' => 'No hay jugadores activos en la partida'
            ];
        }

        $jugadorActual = $jugadores->firstWhere('es_turno', true);

        if (!$jugadorActual) {
            return [
                'status' => 'error',
                'code' => 404,
                'message' => 'No se encontró el jugador actual'
            ];
        }

        $ronda = $this->rondaRepository->obtener_ronda_actual($partida->id);

        if (!$ronda) {
            return [
                'status' => 'error',
                'code' => 404,
                'message' => 'No se encontró la ronda actual'
            ];
        }

        $ronda_numero = $ronda->nro_ronda;

        if ($ronda_numero == 1) {
            return [
                'status' => 'error',
                'code' => 400,
                'message' => 'No se puede retroceder el turno en la ronda 1'
            ];
        }


        $jugadorActual->es_turno = false;
        $jugadorActual->save();


        $rondaAnterior = Ronda::where('partida_id', $partida->id)
            ->where('nro_ronda', $ronda_numero - 1)
            ->first();

        if (!$rondaAnterior) {
            return [
                'status' => 'error',
                'code' => 404,
                'message' => 'No se encontró la ronda anterior'
            ];
        }


        $jugadorAnteriorTurno = JugadoresPartida::where('partida_id', $partida->id)
            ->where('nro_ronda', $ronda_numero - 1)
            ->where('es_turno', true)
            ->first();


        if (!$jugadorAnteriorTurno) {
            $jugadoresRondaAnterior = JugadoresPartida::where('partida_id', $partida->id)
                ->where('nro_ronda', $ronda_numero - 1)
                ->where('estado', 'activo')
                ->get();

            $ultimoJugadorRondaAnterior = $jugadoresRondaAnterior->last();

            if (!$ultimoJugadorRondaAnterior) {
                return [
                    'status' => 'error',
                    'code' => 404,
                    'message' => 'No se encontró un jugador activo en la ronda anterior'
                ];
            }

            $jugadorAnteriorTurno = $ultimoJugadorRondaAnterior;
        }

        $jugadorAnteriorTurno->es_turno = true;
        $jugadorAnteriorTurno->save();

        $nombreJugador = $jugadorAnteriorTurno->user->name ?? 'sin jugador';

        return [
            'status' => 'success',
            'code' => 200,
            'message' => "Se retrocedió el turno al jugador $nombreJugador"
        ];
    }



}
