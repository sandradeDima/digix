<?php

namespace App\Services;

use App\Repositories\SaldoRepository;
use App\Repositories\UsuarioDispositivoRepository;
use Exception;
use App\Models\Mesa;
use App\Enums\Estado;
use App\Models\Silla;
use App\Events\MesaCreated;
use App\Models\Dispositivo;
use App\Models\CartaPrivada;
use App\Services\PozoService;
use App\Models\ApuestaEnRonda;
use App\Services\CartaService;
use App\Services\RondaService;
use App\Models\UserDispositivo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Repositories\BaseRepository;
use App\Repositories\MesaRepository;
use App\Repositories\RondaRepository;
use App\Repositories\SillaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\AccionPermitidaRepository;
use App\Services\JugadoresPartidaService;
use Illuminate\Validation\ValidationException;
use App\Utils\RespuestaHelper;

class MesaService extends MesaRepository
{
    public function __construct(
        protected Mesa $mesa,
        protected SaldoRepository $saldoRepository,
        protected SillaRepository $sillaRepository,
        protected DispositivoService $dispositivoService,
        protected PartidaRepository $partidaRepository,
        protected RondaRepository $rondaRepository,
        protected AccionPermitidaRepository $accionPermitidaRepository,
        protected JugadoresPartidaService $jugadoresPartidaService,
        protected PozoService $pozoService,
        protected CartaService $cartaService,
        protected RondaService $rondaService,
        protected PartidaService $partidaService,
        protected UsuarioDispositivoRepository $ususarioDispositivoRepository,
    ) {
        parent::__construct($mesa);
    }
    public function guardar(Mesa $model)
    {
        try {
            DB::beginTransaction();
            $this->save($model);
            MesaCreated::dispatch($model);
            for ($i = 1; $i < 10; $i++) {
                $maxIdS = Silla::max('id');
                Silla::create([
                    'nro_silla' => $i,
                    'codigo' => 'S0' . ($maxIdS + 1),
                    'orden' => $i,
                    'ganador' => false,
                    'estado_silla' => "disponible",
                    'mesa_id' => $model->id,
                ]);
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }

    public function eliminar($mesaId)
    {
        try {
            DB::beginTransaction();
            $itemMesa = Mesa::find($mesaId);

            if ($itemMesa->estado_mesa != Estado::CERRADA->value) {
                throw new Exception("Solo se permite eliminar una mesa cuando está cerrada");
            }

            //desactivar partidas

            $this->eliminarPartida($itemMesa);

            //desvincular dispositivos
            $dispositivos = Dispositivo::where('mesa_id', $itemMesa->id)
                ->where('estado', 'activo')
                ->get();
            foreach ($dispositivos as $dispositivo) {
                $this->dispositivoService->eliminar($dispositivo->id);
            }

            $this->eliminarSillas($itemMesa);

            //elimina la mesa
            $this->delete($itemMesa);

            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }
    public function eliminarPartida($mesa)
    {
        $partidas = $mesa->partidas;
        foreach ($partidas as $partida) {
            $this->eliminarPartidaCompleta($partida);
            $this->partidaRepository->eliminar($partida);
        }
    }
    public function eliminarPartidaCompleta($partida)
    {
        try {
            if (!$partida) {
                return;
            }

            //Eliminar rondas y sus cartas comunitarias
            $this->eliminarRonda($partida);

            $this->eliminarCartaPrivada($partida);

            //eliminar pozos, pozo jugador y pozo ganador
            $this->eliminarPozo($partida);

            $this->eliminarJugadoresPartida($partida);
        } catch (\Throwable $th) {
            Log::error('Error al eliminar la partida: ' . $th->getMessage());
            throw $th;
        }
    }

    public function eliminarJugadoresPartida($partida): void
    {
        $jugadoresPartida = $partida->jugadores_partidas;
        foreach ($jugadoresPartida as $jugadorPartida) {
            $this->jugadoresPartidaService->eliminar($jugadorPartida);
        }
    }
    public function eliminarPozo($partida): void
    {

        $pozos = $partida->pozos()
            ->with('jugadores:id,pozo_id', 'ganadores:id,pozo_id', 'ganadores.cartas_finales')
            ->get(['id']);

        $idsPozoJugadores = $pozos->flatMap(fn($r) => $r->jugadores->pluck('id'))->unique();
        $idsPozoGanadores = $pozos->flatMap(fn($r) => $r->ganadores->pluck('id'))->unique();

        $idsCartasFinales = $pozos
            ->flatMap(
                fn($pozo) =>
                $pozo->ganadores->flatMap(
                    fn($g) =>
                    $g->cartas_finales->pluck('id')
                )
            )
            ->unique();

        if ($idsCartasFinales->isNotEmpty()) {
            $this->eliminarCartasFinales($idsCartasFinales->toArray());
        }
        if ($idsPozoJugadores->isNotEmpty()) {
            $this->eliminarPozoJugador($idsPozoJugadores->toArray());
        }
        if ($idsPozoGanadores->isNotEmpty()) {
            $this->eliminarPozoGanador($idsPozoGanadores->toArray());
        }

        // $pozos = $partida->pozos;
        foreach ($pozos as $pozo) {
            $this->pozoService->eliminar($pozo);
        }
    }
    public function eliminarRonda($partida): void
    {
        $rondas = $partida->rondas()
            ->with('carta_comunitarias:id,ronda_id', 'apuestas_en_rondas:id,ronda_id', 'acciones_permitidas:id,ronda_id')
            ->get(['id']);

        $idsCartasComunitarias = $rondas
            ->flatMap(fn($r) => $r->carta_comunitarias->pluck('id'))
            ->unique();



        $idsApuestasEnRonda = $rondas
            ->flatMap(fn($r) => $r->apuestas_en_rondas->pluck('id'))
            ->unique();

        $idsAccionesPermitidas = $rondas
            ->flatMap(fn($r) => $r->acciones_permitidas->pluck('id'))
            ->unique();

        if ($idsApuestasEnRonda->isNotEmpty()) {
            $this->eliminarApuestasEnRonda($idsApuestasEnRonda->toArray());
        }
        if ($idsCartasComunitarias->isNotEmpty()) {
            $this->eliminarCartasComunitarias($idsCartasComunitarias->toArray());
        }
        if ($idsAccionesPermitidas->isNotEmpty()) {
            $this->eliminarAccionesPermitidas($idsAccionesPermitidas->toArray());
        }

        foreach ($rondas as $ronda) {
            $this->rondaRepository->eliminar($ronda);
        }
    }
    public function eliminarCartasComunitarias($idsCartasComunitarias)
    {
        return $this->cartaService->eliminarCartaComunitariaDeRonda($idsCartasComunitarias);
    }
    public function eliminarCartaPrivada($partida)
    {
        $idsCartaPrivada = $partida->cartas_privadas()->pluck('id')->toArray();
        return $this->cartaService->eliminarCartaPrivadaDePartida($idsCartaPrivada);
    }
    public function eliminarApuestasEnRonda($idsApuestasEnRonda)
    {
        return $this->rondaService->eliminarApuestasEnRonda($idsApuestasEnRonda);
    }
    public function eliminarPozoGanador($idsPozoGanadores)
    {
        return $this->pozoService->eliminarPozoGanador($idsPozoGanadores);
    }

    public function eliminarPozoJugador($idsPozoJugadores)
    {
        return $this->pozoService->eliminarPozoJugador($idsPozoJugadores);
    }
    public function eliminarCartasFinales($idsCartasFinales)
    {
        return $this->cartaService->eliminarCartasFinales($idsCartasFinales);
    }
    public function eliminarSillas($mesa)
    {
        $idsSillas = $mesa->sillas()->pluck('id')->toArray();
        return $this->sillaRepository->eliminarArrayId($idsSillas);
    }
    public function eliminarAccionesPermitidas($idsAccionesPermitidas)
    {
        return $this->accionPermitidaRepository->eliminarArrayId($idsAccionesPermitidas);
    }



    public function obtenerDispositivos($mesaId)
    {
        $mesa = $this->obtenerPorId($mesaId);

        $dispositivos = $this->dispositivoService->dispositivo_disponible();
        $device_relacionado = $this->dispositivoService->get_relation_id('mesa_id', $mesa->id);

        return [
            'mesa' => $mesa,
            'dispositivos' => $dispositivos,
            'device_relacionado' => $device_relacionado
        ];
    }
    public function vincularDispositivo($mesaId, $dispositivos)
    {
        try {
            DB::beginTransaction();
            foreach ($dispositivos as $valor) {
                $model = $this->dispositivoService->first_key($valor);
                $model->mesa_id = $mesaId;
                $model->vinculado = true;
                $model->update();
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }
    public function obtenerSillas($mesaId)
    {
        $mesa = $this->obtenerPorId($mesaId);
        $sillas = $this->sillaRepository->get_relation_id('mesa_id', $mesa->id);

        return [
            'mesa' => $mesa,
            'lista' => $sillas,
        ];
    }

    public function finalizarGrupo($mesaId)
    {
        try {
            DB::beginTransaction();
            $partidas = $this->partidaRepository->get_partidas_finalizado_grupo_iniciado_mesa($mesaId);
            foreach ($partidas as $key => $value) {
                if ($value->estado_partida == 'en_espera') {
                    $value->estado_partida = 'Cerrada';
                }
                $value->estado_juego = 'Cerrada';
                $value->update();

                $this->partidaRepository->registrarBitacora($value, BaseRepository::ACCION_ACTUALIZAR);
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }

    public function abrirMesa($mesaId)
    {
        try {
            DB::beginTransaction();
            $mesa = $this->obtenerPorId($mesaId);
            $mesa->estado_mesa = Estado::ACTIVA->value;
            $mesa->update();
            $partidas = $this->partidaRepository->get_partidas_mesa($mesaId, 'cerrada');
            foreach ($partidas as $key => $value) {
                $value->estado_partida = Estado::ACTIVA->value;
                $value->update();

                $this->partidaRepository->registrarBitacora($value, BaseRepository::ACCION_ACTUALIZAR);
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }

    public function cerrarMesa($mesaId)
    {
        try {
            DB::beginTransaction();
            $mesa = $this->obtenerPorId($mesaId);
            $this->actualizar($mesa, [
                'estado_mesa' => Estado::CERRADA->value,
            ]);

            $partidas = $this->partidaRepository->get_partidas_mesa($mesaId, Estado::FINALIZADA->value);
            foreach ($partidas as $key => $value) {
                $this->partidaRepository->actualizar($value, [
                    'estado_partida' => Estado::CERRADA->value,
                ]);
            }
            DB::commit();

            return $mesa;

        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }
    public function informacionPartida($partida)
    {

        try {
            $users = DB::table('users')
                ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                ->join('saldos as s', 'users.id', '=', 's.user_id')
                ->where('partidas.id', $partida->id)
                ->whereIn('jp.estado_jugador', [
                    Estado::ACTIVO->value,
                    Estado::SALA_ESPERA->value,
                ])
                ->where('jp.estado', Estado::ACTIVO->value)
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
                    'jp.posicion_jugador_en_silla',
                    'jp.estado_jugador',
                    'jp.estado'
                )
                ->orderBy('jp.posicion_jugador_en_silla', 'asc')
                ->get();

            $resultado = [];
            $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partida->id);



            $cartas_cumunitarias = [];
            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                } else {
                    $cartas_cumunitarias = $this->partidaRepository->get_cartas_comunitarias_finalizadas($partida->id);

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
                if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                    $cartas_user = $this->obtenerCartasPreFlop($partida->id, $jugador->id);
                }
                $resultado[$jugadorId]['detalle'] = (object) [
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

            $estado_ronda_finalizada = $this->rondaRepository->verificarFinalizado($partida->id);
            $jugadoresConDetalles = collect($resultado)->values();

            return [
                'jugadoresConDetalles' => $jugadoresConDetalles,
                'cartas_cumunitarias' => $cartas_cumunitarias,
                'estado_ronda_finalizada' => $estado_ronda_finalizada,
            ];
        } catch (\Throwable $th) {
            //throw $th;
            Log::error('Error en informacionPartida: ' . $th->getMessage());
        }
    }
    public function controlarJuego($mesaId)
    {

        $mesa = $this->obtenerPorId($mesaId);

        $partida = $this->partidaRepository->first_partida($mesa->id);

        $datos = $partida ? $this->informacionPartida($partida) : [
            'jugadoresConDetalles' => [],
            'cartas_cumunitarias' => [],
            'estado_ronda_finalizada' => false,
        ];


        // Compute ronda_disponible for the admin panel.
        // With auto-advance the manual card buttons are rarely needed, but
        // they serve as a fallback and orient the admin about the current phase.
        $ronda_en_curso = $partida
            ? $this->rondaRepository->first_ronda_en_curso($partida->id)
            : null;
        $rondaDisponible = $ronda_en_curso ? $ronda_en_curso->nro_ronda + 1 : 1;

        return [
            'mesa' => $mesa,
            'partida' => $partida,
            'jugadores_partida' => $datos['jugadoresConDetalles'],
            'cartas_comunitarias' => $datos['cartas_cumunitarias'],
            'estado_ronda_finalizada' => $datos['estado_ronda_finalizada'],
            'ronda_disponible' => $rondaDisponible,
        ];
    }


    public function vista_test($mesaId)
    {
        $data = [
            "status" => "success",
            "code" => 200,
            "message" => "Datos recuperados exitosamente!",
            "mesa" => [
                "id" => 1,
                "mesa_id" => "mesa-1",
                "estado_mesa" => "activa",
                "modalidad" => "texas_holdem",
                "small_blind" => 10,
                "big_blind" => 20,
                "bote_total" => 1200,
                "ronda_actual" => "river",
                "tiempo_turno" => 20
            ],
            "partida" => [
                "id" => 6,
                "mesa_id" => 1,
                "estado_partida" => "finalizada",
                "ronda_actual" => "river",
                "jugadores" => [
                    [
                        "id" => 2,
                        "name" => "player 1",
                        "username" => "player1",
                        "email" => "player1@player.com",
                        "saldo" => 1500,
                        "avatar" => "/images/default_user.jpg",
                        "estado_jugador" => "activo",
                        "posicion_silla" => "1",
                        "is_dealer" => 1,
                        "is_small_blind" => 1,
                        "is_big_blind" => 0,
                        "apuesta_ronda" => 0,
                        "apuesta_partida" => 900,
                        "es_turno" => 0,
                        "time_banks_restantes" => 3,
                        "accion_jugador" => "call",
                        "cartas_privadas" => [
                            ["valor" => "10", "palo" => "corazones"],
                            ["valor" => "10", "palo" => "picas"]
                        ]
                    ],
                    [
                        "id" => 3,
                        "name" => "player 2",
                        "username" => "player2",
                        "email" => "player2@player.com",
                        "saldo" => 200,
                        "avatar" => "/images/default_user.jpg",
                        "estado_jugador" => "activo",
                        "posicion_silla" => "2",
                        "is_dealer" => 0,
                        "is_small_blind" => 0,
                        "is_big_blind" => 1,
                        "apuesta_ronda" => 0,
                        "apuesta_partida" => 300,
                        "accion_jugador" => "raise",
                        "es_turno" => 1,
                        "time_banks_restantes" => 2,
                        "cartas_privadas" => [
                            ["valor" => "2", "palo" => "corazones"],
                            ["valor" => "2", "palo" => "picas"]
                        ]
                    ]
                ],
                "cartas_comunitarias" => [
                    "ronda_actual" => "river",
                    "flop" => [
                        ["valor" => "10", "palo" => "corazones"],
                        ["valor" => "10", "palo" => "picas"],
                        ["valor" => "10", "palo" => "diamantes"]
                    ],
                    "turn" => [
                        ["valor" => "10", "palo" => "treboles"]
                    ],
                    "river" => [
                        ["valor" => "2", "palo" => "corazones"]
                    ]
                ],
                "pozos" => [
                    [
                        "pot_id" => 1,
                        "tipo" => "main",
                        "monto" => 900,
                        "estado" => "cerrado",
                        "jugadores_elegibles" => [
                            ["user_id" => 2, "monto_contribuido" => 600],
                            ["user_id" => 3, "monto_contribuido" => 300]
                        ]
                    ],
                    [
                        "pot_id" => 2,
                        "tipo" => "side",
                        "monto" => 300,
                        "estado" => "cerrado",
                        "jugadores_elegibles" => [
                            ["user_id" => 2, "monto_contribuido" => 300]
                        ]
                    ]
                ],
                "ganadores" => [
                    [
                        "pot_id" => 1,
                        "user_id" => 2,
                        "monto_ganado" => 900,
                        "jugada" => "poker_de_10",
                        "cartas_finales" => [
                            ["valor" => "10", "palo" => "corazones"],
                            ["valor" => "10", "palo" => "picas"],
                            ["valor" => "10", "palo" => "diamantes"],
                            ["valor" => "10", "palo" => "treboles"],
                            ["valor" => "2", "palo" => "corazones"]
                        ]
                    ],
                    [
                        "pot_id" => 2,
                        "user_id" => 2,
                        "monto_ganado" => 300,
                        "jugada" => "poker_de_10",
                        "cartas_finales" => [
                            ["valor" => "10", "palo" => "corazones"],
                            ["valor" => "10", "palo" => "picas"],
                            ["valor" => "10", "palo" => "diamantes"],
                            ["valor" => "10", "palo" => "treboles"],
                            ["valor" => "2", "palo" => "corazones"]
                        ]
                    ]
                ],
                "turno_actual" => [
                    "jugador_id" => null,
                    "fase" => "showdown",
                    "acciones_permitidas" => ["collect_pot", "next_hand"]
                ]
            ]
        ];

        return response()->json([
            'data' => $data
        ]);
    }

    private function obtenerCartasPreFlop($partidaId, $userId)
    {
        $jugadoresCartas = CartaPrivada::with('carta')->where('partida_id', $partidaId)->where('user_id', $userId)->get();
        $cartas = $jugadoresCartas->map(function ($item, $key) {
            return $item['carta'];
        });
        return $cartas;
    }

    public function obtenerTodos()
    {
        return DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->join('sillas as s', 'mesas.id', '=', 's.mesa_id')
            ->where('mesas.estado', '=', 'activo')
            // ->where('dispositivos.estado', '=', 'activo')
            ->select(
                'mesas.id',
                'mesas.descripcion',
                'mesas.modalidad',
                'mesas.slug',
                'mesas.min_jugadores',
                'mesas.max_jugadores',
                'mesas.min_apuesta',
                'mesas.estado_mesa',
                DB::raw('COUNT(DISTINCT CASE WHEN dispositivos.estado = "activo" THEN dispositivos.id END  ) as total_user_dispositivos'),
                DB::raw("COUNT(DISTINCT CASE WHEN user_dispositivo.estado_conectado != 0 THEN user_dispositivo.dispositivo_id END) as total_user_dispositivos_conectados"),

                DB::raw("
                        COUNT(DISTINCT CASE
                            WHEN user_dispositivo.estado_conectado = 1
                            AND user_dispositivo.fecha_hr_desconectado IS NULL
                            THEN user_dispositivo.dispositivo_id
                        END) as total_usuario_conectado
                    "),


                DB::raw("
                    (SELECT COUNT(*)
                    FROM partidas
                    WHERE partidas.mesa_id = mesas.id
                    AND partidas.estado_partida = '" . Estado::FINALIZADA->value . "'
                    ) as partidas_finalizada
                "),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '" . Estado::ESPERANDO_INICIO->value . "') as partidas_esperando_inicio"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '" . Estado::ACTIVA->value . "') as partidas_activa"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '" . Estado::CERRADA->value . "') as partidas_cerrada"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '" . Estado::PAUSADA->value . "') as partidas_pausada"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_juego = '" . Estado::INICIADO->value . "') as estado_juego_participados"),
                DB::raw("(SELECT COUNT(*) FROM sillas WHERE sillas.mesa_id = mesas.id AND sillas.estado_silla = '" . Estado::OCUPADO->value . "') as cant_silla_ocupado"),

                DB::raw("(SELECT COUNT(*) 

                    FROM jugadores_partida 
                    INNER JOIN partidas ON partidas.id = jugadores_partida.partida_id
                    WHERE partidas.mesa_id = mesas.id
                    AND jugadores_partida.estado = '" . Estado::ACTIVO->value . "'
                    AND jugadores_partida.estado_jugador = '" . Estado::ACTIVO->value . "'
                ) as jugadores_activos")


            )
            ->groupBy('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa')
            ->orderBy('mesas.id', 'asc');



    }



    public function obtenerCantidadJugadoresConectadoEnMesa($mesa_id)
    {
        return UserDispositivo::whereIn('dispositivo_id', function ($query) use ($mesa_id) {
            $query->select('dispositivo_id')
                ->from('sillas')
                ->where('mesa_id', $mesa_id)
                ->where('estado_silla', Estado::OCUPADO->value)
                ->whereNotNull('dispositivo_id');
        })
            ->whereNull('fecha_hr_desconectado')
            ->where('estado_conectado', true)
            ->count();
    }

    public function obtenerJugadoresLogeados($mesaId)
    {
        $dispositivos = $this->dispositivoService->listarPorAtributos(
            [
                ["mesa_id", "=", $mesaId],
                ["estado_dispositivo", "=", "ocupado"],
            ]
        );
        $jugadores = array();
        foreach ($dispositivos as $dispositivo) {
            $userDisp = $this->ususarioDispositivoRepository->obtenerPorAtributos([
                ["dispositivo_id", "=", $dispositivo->id],
                ["estado_conectado", "=", 1]
            ]);
            $saldo = $this->saldoRepository->obtenerPorAtributos([
                ["user_id", "=", $userDisp->user_id],
            ]);
            $silla = $this->sillaRepository->obtenerPorAtributos([
                ["dispositivo_id", "=", $dispositivo->id],
                ["mesa_id", "=", $mesaId]
            ]);
            $elemento = [
                "id" => $userDisp->user->id,
                "username" => $userDisp->user->username,
                "avatar" => $userDisp->user->profile_photo_path,
                "posicion_silla" => $silla->nro_silla,
                "estado_jugador" => "logueado",
                "saldo" => $saldo->saldo
            ];
            array_push($jugadores, $elemento);
        }

        return $jugadores;
    }

    public function actualizar_modo_juego($mesa_id, $modo_juego)
    {
        try {
            $mesa = $this->obtenerPorId($mesa_id);
            if (!$mesa) {
                return RespuestaHelper::message(
                    'error',
                    404,
                    'La mesa no existe.',
                    ['data' => null]
                );
            }
            $this->actualizar($mesa, ['modo_juego' => $modo_juego]);
            $this->partidaService->emitirMatchUpdatedPublic((int) $mesa->id);

            return RespuestaHelper::message(
                "success",
                200,
                'Modalidad de juego actualizada correctamente.',
                ['data' => null]
            );

        } catch (Exception $e) {
            Log::error($e->getMessage());
            return RespuestaHelper::message("error", 500, 'Ocurrio un error.', [
                'data' => null,
                "error" => $e->getMessage(),
            ]);
        }
    }
}
