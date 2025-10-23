<?php

namespace App\Services;

use App\Enums\Estado;
use App\Events\ActualizarJuego;
use App\Events\EmitirEvento;
use App\Events\EsperandoDealer;
use App\Events\FinalizarRonda;
use App\Events\GanadorDesignado;
use App\Events\JugadorRetirado;
use App\Models\ApuestaEnRonda;
use App\Models\CartaPrivada;
use App\Models\Cartas;
use App\Models\JugadoresPartida;
use App\Models\Partida;
use App\Models\Pozo;
use App\Models\Ronda;
use App\Models\User;
use App\Models\UserDispositivo;
use App\Repositories\AccionPermitidaRepository;
use App\Repositories\AccionRepository;
use App\Repositories\ApuestaEnRondaRepository;
use App\Repositories\BaseRepository;
use App\Repositories\CartaComunitariaRepository;
use App\Repositories\CartaFinalRepository;
use App\Repositories\CartaPrivadaRepository;
use App\Repositories\CartasRepository;
use App\Repositories\JuegoRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\MesaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\PozoGanadorRepository;
use App\Repositories\PozoJugadorRepository;
use App\Repositories\PozoRepository;
use App\Repositories\RondaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CartaService;
use App\Services\Configuracion\ConfiguracionService;
use App\Services\PozoService;
use App\Services\RondaService;
use App\Utils\PokerHandEvaluator;
use App\Utils\RespuestaHelper;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;


class PartidaService extends PartidaRepository
{
    public function __construct(
        protected  Partida $partida,
        protected AccionPermitidaRepository $accionPermitidaRepository,
        protected MesaRepository $mesaRepository,
        protected RondaRepository $rondaRepository,
        protected CartasRepository $cartasRepository,
        protected CartaPrivadaRepository $cartaPrivadaRepository,
        protected CartaComunitariaRepository $cartaComunitariaRepository,
        protected CartaFinalRepository $cartaFinalRepository,
        protected JugadoresPartidaRepository $jugadoresPartidaRepository,
        protected PozoJugadorRepository $pozoJugadorRepository,
        protected PozoGanadorRepository $pozoGanadorRepository,
        protected PozoRepository $pozoRepository,
        protected SaldoRepository $saldoRepository,
        protected AccionRepository $accionesRepository,
        protected SillaRepository $sillaRepository,
        protected JuegoRepository $juegoRepository,
        protected ApuestaEnRondaRepository $apuestaEnRondaRepository,
        protected PartidaRepository $partidaRepository,
        protected UsuarioRepository $usuarioRepository,
        protected CartaService $cartaService,
        protected RondaService $rondaService,
        protected PozoService $pozoService,
        protected ConfiguracionService $configuracionSrv

    ) {
        parent::__construct($partida, $mesaRepository, $rondaRepository);
    }

    public function crearPartidaConJugadores($mesa){
        try {

            if(!$mesa){
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'No existe datos de la mesa',
                ];

            }
            DB::beginTransaction();

                $partida = $this->crearPartida($mesa);
                $mesa->load('partidas.rondas');

            DB::commit();

            return $partida;



        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }


    }
    public function iniciarPartidaPorId($mesaId)
    {
        try {
            DB::beginTransaction();
            $mesa = $this->mesaRepository->first_key($mesaId);

            $partida = $this->obtenerPartida($mesa->id);

            if ($partida === null) {
                $partida = $this->crearPartidaConJugadores($mesa);
            }

            $partida = Partida::where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ESPERANDO_INICIO->value);
                })
                ->latest()->first();


            $partida_encurso = Partida::where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ACTIVA->value) // 'en_curso'
                        ->orWhere('estado_partida', Estado::PAUSADA->value); //'en_pausa'
                })
                ->latest()->first();
            if ($partida_encurso !== null) {
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'La partida ya se encuentra en curso.',
                ];
            }



            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida->id);
            if (count($jugadores) < $mesa->min_jugadores) {
                return [
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'La cantidad mínima de jugadores conectados es ' . $mesa->min_jugadores,
                    'data' => '',
                ];
            }

            if ($partida) {
                $conSaldoInferior = false;
                foreach ($jugadores as $key => $item) {
                    $validate =  $this->saldoRepository->verifySaldoAceptado($item->user_id, $mesa->big_blind);
                    if ($validate) {
                        continue;
                    } else {
                        $conSaldoInferior = true;
                    }
                }
                if ($conSaldoInferior) {
                    return [
                        'status' => 'success',
                        'code' => 200,
                        'message' => 'Existe jugador con saldo insuficiente,por favor debe cargar su saldo.',
                    ];
                }


                //$mesa->estado_mesa = 'activa';
                //$mesa->update();
                $this->mesaRepository->actualizar($mesa, ['estado_mesa' => Estado::ACTIVA->value]);


                // $partida->estado_partida = 'activa';
                // $partida->update();
                $this->partidaRepository->actualizar($partida, ['estado_partida' => Estado::ACTIVA->value]);


                //cartas para jugadores
                $partidaId = $partida->id;
                //    $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
                //$jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
                // return $jugadores;
                /*
                $cartas_repartidas = Cartas::repartirCartasAJugadores(count($jugadores));

                $arr_cartas =  $cartas_repartidas['jugadorManos'];
                $cartas_restantes = $cartas_repartidas['cartasRestantes'];
                $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_restantes);

                $cartasFlop = $cartas_comunitarias['flop'];
                $cartasTurn = $cartas_comunitarias['turn'];
                $cartasRiver = $cartas_comunitarias['river'];
                $cartasComunitarias = $cartas_comunitarias['comunitarias'];
                */
                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];
                //se asigna 2  cartas a cada jugador

                /*
                //NO SE VA CREAR CARTAS PRIVADAS
                for ($i = 0; $i < count($arr_cartas); $i++) {
                    $cartas = $arr_cartas[$i];
                    $jugador = $jugadores[$i];
                    foreach ($cartas as $key => $carta) {
                        $partida_carta = new CartaPrivada();
                        $partida_carta->carta_id =   $carta['id'];
                        $partida_carta->user_id =    $jugador->user_id;
                        $partida_carta->partida_id = $jugador->partida_id;
                        // $partida_carta->save();
                        $this->cartaService->guardarCartaPrivada($partida_carta);
                        array_push($cartas_preflop, (object)['id' => $carta['id'], 'valor' => $carta['valor'], 'palo' => $carta['palo']]);
                    }
                }

                $cartas_flop = $this->cargarCartas($cartasFlop);
                $cartas_turn = $this->cargarCartas($cartasTurn);
                $cartas_river = $this->cargarCartas($cartasRiver);

                */


                /*
                $this->crearRondas($partidaId, 'preflop', 1, []);
                $this->crearRondas($partidaId, 'flop', 2, $cartas_flop);
                $this->crearRondas($partidaId, 'turn', 3, $cartas_turn);
                $this->crearRondas($partidaId, 'river', 4, $cartas_river);
                */

                $this->crearRondas($partidaId, Estado::PRE_FLOP->value, 1, []);
                $this->crearRondas($partidaId, Estado::FLOP->value, 2, $cartas_flop);
                $this->crearRondas($partidaId, Estado::TURN->value, 3, $cartas_turn);
                $this->crearRondas($partidaId, Estado::RIVER->value, 4, $cartas_river);


                //aplicar descuento de apuestas a ciega menor y ciega mayor

                $ronda = $this->rondaRepository->first_ronda_partida($partidaId);

                /*
                //NO SE CREARA APUESTAS INICIALES
                foreach ($jugadores as $key => $item) {

                    $roles = [
                        'small_blind' => [
                            'user'  => $this->jugadoresPartidaRepository->get_is_small_blind($item->partida_id, $item->user_id),
                            'monto' => $mesa->small_blind,
                        ],
                        'big_blind' => [
                            'user'  => $this->jugadoresPartidaRepository->get_is_big_blind($item->partida_id, $item->user_id),
                            'monto' => $mesa->big_blind,
                        ],
                    ];

                    foreach ($roles as $accion => $data) {
                        if ($data['user'] !== null) {

                            $this->jugadoresPartidaRepository->actualizar($data['user'], [
                                'monto_apuesta' => $data['monto'],
                            ]);

                            $apuesta = new ApuestaEnRonda();
                            $apuesta->monto = $data['monto'];
                            $apuesta->accion_jugador = $accion;
                            $apuesta->ronda_id = $ronda->id;
                            $apuesta->user_id = $item->user_id;
                            $this->apuestaEnRondaRepository->save($apuesta);

                            $this->rondaService->actualizar($ronda, [
                                'estado_ronda' => Estado::EN_CURSO->value,
                            ]);


                            $this->saldoRepository->descontarSaldoApuesta($item->user_id, $data['monto']);
                            $this->actualizarBotePartida($partidaId, $data['monto']);
                        }
                    }
                }
                */



                //asignar turno
                //NO SE ASIGNARA EL TURNO A LOS JUGADORES
                //$this->asignarPrimerTurno($partidaId);
                $this->jugadoresPartidaRepository->inicializar_time_banks_partida($partidaId, $mesa->time_bank);

                //crear pozo inicial
                $this->pozoService->crearPozoInicial($partidaId, $ronda->id);


                $dato = array();
                $dato["partida"] = $partida;
                $dato["jugadores"] = $jugadores;
                // $dato["cartas_comunitarias_pre_flop"] = $cartas_preflop;
                // $dato["cartas_usadas"] = $cartasComunitarias;
                $dato["cartas_privadas"] = CartaPrivada::where('partida_id', '=', $partida->id)->get();
                $dato["rondas"] = Ronda::where('partida_id', '=', $partida->id)->get();

                $this->accionesRepository->guardar_accion($dato);

                $this->registrarBitacora($partida, "Actualizar");

                //$resp = $this->emitir_evento_get_partida_mesa($partida->mesa_id);
                // $resp = $this->emitir_evento_get_partida_mesa($mesa->codigo);
                // if (!$resp) {
                //     return [
                //         'status' => 'success',
                //         'code' => 200,
                //         'message' => 'Ups.. ocurrio un error al emitir el evento',
                //     ];
                // }

                //enviar informacion inicial de partida - json
                $this->enviarInformacionPartida($mesaId);

                DB::commit();

                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => '¡Partida iniciada exitosamente!',
                    // 'cartas'=>$cartas_barajadas

                ];
            }

            DB::rollBack();
            return [
                'status' => 'success',
                'code' => 200,
                'message' => '¡No se encontró la partida!',

            ];
        } catch (Exception $e) {
            DB::rollback();
            throw new Exception($e->getMessage());
        }
    }
    public function enviarInformacionPartida($mesaId)
    {
        try {
            $webhookUrl = $this->configuracionSrv->obtenerPorAtributo("codigo", "N8N_URL_JSON_INICIAL");

            $datos = $this->obtener_info_partida_mesa($mesaId);

            // Enviar POST request
            $response = Http::post($webhookUrl->valor, $datos);

            if (!$response->successful()) {
                throw new Exception("Error al enviar información inicial de partida");
            }
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function reiniciarIniciarPartida($mesaId)
    {
        try {
            error_log("🔁 reiniciar_y_iniciar_partida()");
            error_log("Request Mesa ID: " . $mesaId);

            $mesa = $this->mesaRepository->first_key($mesaId);
            error_log("Mesa encontrada: ID={$mesa->id}, BB={$mesa->big_blind}, SB={$mesa->small_blind}");

            DB::beginTransaction();

            // Finalize current active partida
            $partida_activa = Partida::where('mesa_id', $mesa->id)
                ->whereIn('estado_partida', ['en_curso', 'en_pausa'])
                ->latest()
                ->first();

            if ($partida_activa) {
                error_log("Finalizando partida activa: ID {$partida_activa->id}");
                $partida_activa->estado_partida = 'finalizada';
                $partida_activa->estado = "finalizada";
                $partida_activa->fecha_hora_finalizado = now();
                $partida_activa->update();
                $this->registrarBitacora($partida_activa, BaseRepository::ACCION_ACTUALIZAR); //bitacora
            }

            // Create new partida
            $nueva_partida = new Partida();
            $nueva_partida->mesa_id = $mesa->id;
            $nueva_partida->codigo = "M";
            $nueva_partida->estado_partida = Estado::ESPERANDO_INICIO->value;
            $nueva_partida->fecha_hora_iniciado = now();
            $nueva_partida->save();

            $nueva_partida->codigo = 'M' . $mesa->id . 'P' . $nueva_partida->id;
            $nueva_partida->save();

            error_log("Nueva partida creada: ID={$nueva_partida->id}, Código={$nueva_partida->codigo}");

            // Copy players from previous partida
            if ($partida_activa) {
                $jugadores_anteriores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_activa->id);
                error_log("Copiando jugadores de la partida anterior...");

                foreach ($jugadores_anteriores as $jugador) {
                    error_log(" - Replicando jugador: user_id={$jugador->user_id}");
                    $nuevo_jugador = $jugador->replicate();
                    $nuevo_jugador->partida_id = $nueva_partida->id;
                    $nuevo_jugador->monto_apuesta = 0;
                    $nuevo_jugador->save();
                }
            }

            // Check player balances
            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($nueva_partida->id);
            error_log("Verificando saldos de jugadores...");
            foreach ($jugadores as $jugador) {
                $hasSaldo = $this->saldoRepository->verifySaldoAceptado($jugador->user_id, $mesa->big_blind);
                error_log(" - user_id={$jugador->user_id} -> " . ($hasSaldo ? "✅ OK" : "❌ Insuficiente"));
                if (!$hasSaldo) {
                    throw new \Exception('Jugador ' . $jugador->user_id . ' no tiene saldo suficiente');
                }
            }

            // Start the new partida
            $nueva_partida->estado_partida = 'en_curso';
            $nueva_partida->update();

            error_log("Partida actualizada a 'en_curso'");

            // Card distribution
            $cartas_repartidas = Cartas::repartirCartasAJugadores(count($jugadores));
            $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_repartidas['cartasRestantes']);
            error_log("Cartas repartidas a jugadores y comunitarias generadas");

            // Save player cards
            foreach ($cartas_repartidas['jugadorManos'] as $index => $mano) {
                $userId = $jugadores[$index]->user_id;
                error_log("Cartas para user_id={$userId}: " . json_encode($mano));
                foreach ($mano as $carta) {
                    $partida_carta = new CartaPrivada();
                    $partida_carta->carta_id = $carta['id'];
                    $partida_carta->user_id = $userId;
                    $partida_carta->partida_id = $nueva_partida->id;
                    $partida_carta->save();
                }
            }

            // Create rounds
            $this->crearRondas($nueva_partida->id, 'preflop', 1, $this->cargarCartas($cartas_comunitarias['flop']));
            $this->rondaRepository->cambiar_estado_ronda($nueva_partida->id, 'en_curso', 2);
            $this->crearRondas($nueva_partida->id, 'flop', 3, $this->cargarCartas($cartas_comunitarias['turn']));
            $this->crearRondas($nueva_partida->id, 'turn', 4, $this->cargarCartas($cartas_comunitarias['river']));
            error_log("Rondas creadas y preflop activado");

            // 🚨 Assign blinds here if not automatically handled
            //            $this->jugadoresPartidaRepository->asignarBlinds($nueva_partida->id); // ⚠️ Required!
            //            error_log("Blinds asignados a jugadores");

            // Apply blinds
            $ronda = $this->rondaRepository->first_ronda_partida($nueva_partida->id);
            foreach ($jugadores as $jugador) {
                error_log("Jugador: {$jugador->user_id}");

                if ($this->jugadoresPartidaRepository->get_is_small_blind($nueva_partida->id, $jugador->user_id)) {
                    error_log(" -> Small Blind aplicado");
                    $this->aplicarBlind($jugador, $mesa->small_blind, 'small_blind', $ronda, $nueva_partida->id);
                }

                if ($this->jugadoresPartidaRepository->get_is_big_blind($nueva_partida->id, $jugador->user_id)) {
                    error_log(" -> Big Blind aplicado");
                    $this->aplicarBlind($jugador, $mesa->big_blind, 'big_blind', $ronda, $nueva_partida->id);
                }
            }

            // Initialize game state
            $this->asignarPrimerTurno($nueva_partida->id);
            $this->jugadoresPartidaRepository->inicializar_time_banks_partida(
                $nueva_partida->id,
                $mesa->time_bank
            );
            error_log("Primer turno asignado y time banks inicializados");


            $this->registrarBitacora($nueva_partida, BaseRepository::ACCION_GUARDAR); //bitacora

            DB::commit();

            JugadorRetirado::dispatch($mesa->id, $nueva_partida->id, "-1");
            $this->emitir_evento_get_partida_mesa($mesa->codigo);
            error_log("🎉 Partida reiniciada exitosamente");

            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Partida reiniciada e iniciada exitosamente',
                'nueva_partida_id' => $nueva_partida->id,
                'bote_actual' => $nueva_partida->bote
            ];
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }


    public function pausarPartida($mesaId)
    {
        try {
            DB::beginTransaction();

            $partida = Partida::where('mesa_id', '=', $mesaId)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ACTIVA->value)
                        ->orWhere('estado_partida', Estado::PAUSADA->value);
                })
                ->latest()->first();
            if ($partida) {

                // $partida->estado_partida =  $partida->estado_partida ===  Estado::ACTIVA->value ? Estado::PAUSADA->value : Estado::ACTIVA->value;
                // $partida->save();
                $estado = $partida->estado_partida ===  Estado::ACTIVA->value ? Estado::PAUSADA->value : Estado::ACTIVA->value;
                $this->actualizar($partida, ['estado_partida' => $estado]);

                // $this->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
                DB::commit();
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => '¡Partida actualizada exitosamente!',

                ];
            }

            DB::rollBack();
            return [
                'status' => 'success',
                'code' => 200,
                'message' => '¡No se encontró la partida!',

            ];
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }
    public function continuarPartida($mesaId)
    {
        DB::beginTransaction();
        try {
            $partida = Partida::where('mesa_id', '=', $mesaId)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', 'en_pausa');
                })
                ->latest()->first();
            if ($partida) {

                $partida->estado_partida = 'en_curso';
                $partida->save();

                $this->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
                DB::commit();
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => '¡Partida actualizada exitosamente!',

                ];
            }

            DB::rollBack();
            return [
                'status' => 'success',
                'code' => 200,
                'message' => '¡No se encontró la partida!',

            ];
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }
    // public function crearPartida($mesaId)
    // {
    //     try {
    //         $mesa =  $this->mesaRepository->get_mesa_id($mesaId);
    //         if ($mesa->total_user_dispositivos < $mesa->min_jugadores) {
    //             return [
    //                 'status' => 'error',
    //                 'code' => 200,
    //                 'message' => 'La cantidad mínima de jugadores conectados es ' . $mesa->min_jugadores,
    //                 'data' => '',
    //             ];
    //         }
    //         $partida_en_curso = Partida::active()->where('mesa_id', '=', $mesa->id)->where('estado_partida', '=', 'en_espera')->first();

    //         if (!$partida_en_curso) {
    //             DB::beginTransaction();
    //             $dato =  Partida::max('id');
    //             $newid =     $dato + 1;
    //             $partida = new Partida();
    //             $partida->codigo = "M" . $mesa->id . "P" . $newid;
    //             $partida->mesa_id = $mesa->id;
    //             $partida->fecha_hora_iniciado = now();

    //             $partida->save();

    //             $this->crearJugadoresPartida($partida->id, $mesaId);

    //             //actualizar mesa
    //             $m_mesa =  $this->mesaRepository->first_key($mesaId);
    //             $m_mesa->estado_mesa = 'ocupado';
    //             $m_mesa->update();

    //             $dato = array();
    //             $dato["partida"] = Partida::where('id', '=', $partida->id)->first();
    //             $dato["mesa"] = $m_mesa;
    //             $this->accionesRepository->guardar_accion($dato);

    //             $this->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
    //             DB::commit();

    //             return
    //                 [
    //                     'status' => 'success',
    //                     'code' => 200,
    //                     'message' => '¡Partida creada exitosamente!',
    //                     'data' => $partida,
    //                 ];
    //         } else {
    //             DB::rollBack();
    //             return [
    //                 'estatus' => 'error',
    //                 'code' => 200,
    //                 'error' => 'Ocurrió un error',
    //                 'message' => 'La Mesa tiene una partida en proceso'
    //             ];
    //         }
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         throw new \Exception($e->getMessage(), $e->getCode());
    //     }
    // }


    public function listarCartasComunitarias($partidaId, $nroRonda, $mesaId, $estadoFinal)
    {
        try {
            DB::beginTransaction();
            error_log("Es te es el numero de ronda que llega aqui: " . $nroRonda);
            $partida_ronda = $this->get_partida_ronda_cartas($partidaId, $nroRonda);

            $ronda_eje = $this->rondaRepository->get_ronda_ejecutado($partidaId, $nroRonda);
            if ($estadoFinal) {

                $this->finalizarRonda($partidaId, $nroRonda);
                FinalizarRonda::dispatch($mesaId);

                // $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
                $this->registrarBitacora($partida_ronda, BaseRepository::ACCION_ACTUALIZAR);  //bitacora

                DB::commit();
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' fue finalizado',
                    'ronda' => null,
                ];
            }

            if ($ronda_eje->estado_ronda === 'finalizado' || $ronda_eje->estado_ronda === 'en_curso') {

                //    $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
                return [
                    'status' => 'success',
                    'code' => 403,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' ya fueron consultados',
                    'ronda' => null,
                ];
            }


            $resultado = null;
            $estadoRonda = '';
            $arrar_cartas_r = $partida_ronda->rondas;
            foreach ($arrar_cartas_r as $key => $ronda) {

                if ($ronda->nro_ronda < $nroRonda) {
                    $this->actualizarRonda($ronda->id, $ronda->estado_ronda);
                }

                if ($nroRonda == $ronda->nro_ronda) {

                    $this->actualizarRonda($ronda->id, 'pendiente');
                    $comunitarias = null;
                    if ($key == 1) {
                        // $cartas_flop = $arrar_cartas_r[$key]->cartas_comunitarias;
                        // $comunitarias = json_decode($cartas_flop);
                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);
                        // dd($cartas_flop);
                        // $comunitarias = $cartas_flop;
                        // $comunitarias =
                    }
                    if ($key == 2) {
                        // $cartas_flop = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        // $cartas_turn = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        // $cartas_flop= $this->rondaService->obtenerCartasComunitariasDeRonda($ronda->id,Estado::FLOP->value);
                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);
                        // $comunitarias = array_merge($cartas_flop, $cartas_turn);
                    }
                    if ($key == 3) {

                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);

                        /*
                        $cartas_flop = json_decode($arrar_cartas_r[$key - 2]->cartas_comunitarias);
                        $cartas_turn = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        $cartas_river = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value_t) {
                            array_push($cartas_flop, (object)$value_t);
                        }
                        foreach ($cartas_river as $key => $value) {
                            array_push($cartas_flop, (object)$value);
                        }
                        $comunitarias = $cartas_flop;
                        */
                    }

                    if (!isset($resultado[$key])) {
                        $resultado = (object)[
                            'id' => $ronda->id,
                            'nro_ronda' => $ronda->nro_ronda,
                            'nombre' => $ronda->nombre,
                            // 'estado_ronda'=>$estadoRonda->estado_ronda,
                            'monto_bote' => $ronda->monto_bote,
                            'cartas_comunitarias' => $comunitarias
                        ];
                    }
                }
            }
            $this->rondaRepository->registrarBitacora($ronda_eje, BaseRepository::ACCION_ACTUALIZAR);  //bitacora
            DB::commit();
            //            error_log("Este es el mesaID antes de emitir evento: ".$mesaId);
            //            error_log(json_encode($resultado));

            // Remove the 'id' variable from all cards and store it into a new variable
            error_log("llega a cartasSinmId");
            $cartasSinId = [];
            foreach ($resultado->cartas_comunitarias as $carta) {
                $filteredCarta = (array)$carta;
                unset($filteredCarta['id']);
                $cartasSinId[] = (object)$filteredCarta;
            }
            error_log("El numero de cartas sin id es: " . count($cartasSinId) . "");
            error_log("llega antes de evento esperando dealer");
            EsperandoDealer::dispatch($mesaId, $partidaId, false);
            error_log("se emitio evento esperando dealer");
            if (count($cartasSinId) == 3) {
                $this->emitir_evento_cartas_comunitarias($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 4) {
                $this->emitir_evento_cartas_comunitarias_turn($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 5) {
                $this->emitir_evento_cartas_comunitarias_river($mesaId, $partidaId, $cartasSinId);
            }

            //           $ronda_cartas_comunitarias = collect($resultado)->values();
            //            error_log("llega aqui");


            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
                'ronda' => $resultado,
            ];
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }


    public function obtenerGanador2($partidaId, $mesaId)
    {
        try {
            $jugadores = CartaPrivada::with('carta')->where('partida_id', $partidaId)->get();
            $agrupadoPorUsuario = collect($jugadores)->groupBy('user_id')->map(function ($items, $key) {
                return [
                    'user_id' => $key,
                    'cartas' => $items->map(function ($item) {
                        return $item['carta'];
                    })->toArray()
                ];
            })->values()->toArray();
            error_log("llega despues del collect");
            error_log(json_encode($agrupadoPorUsuario));
            $rondas = Ronda::where('nro_ronda', '>', 1)->where('partida_id', '=', $partidaId)->pluck('cartas_comunitarias');

            $resp = $rondas->map(function ($cartas) {
                return  json_decode($cartas, true);
            });
            $cartas = array();

            foreach ($resp as $items) {
                foreach ($items as $carta) {
                    array_push($cartas, $carta);
                }
            }

            $dato = array();
            foreach ($agrupadoPorUsuario  as  $item) {
                $dato[$item["user_id"]] = $item["cartas"];
            }
            $dato["mesa"] = $cartas;
            $jugadorGanador = $this->juegoRepository->get_ganador($dato);
            if (array_is_list($jugadorGanador)) {
                error_log("es una lista");
                if (isset($jugadorGanador[0])) {
                    error_log(json_encode($jugadorGanador[0]));
                    $jugadorGanador = $jugadorGanador[0]; // Access the first element
                } else {
                    error_log("La lista está vacía o no tiene índice 0.");
                }
            } else {
                error_log("no es una lista");
            }


            // $calor = collect($jugadorGanador)->values();
            //    if(count($jugadorGanador)==1){
            GanadorDesignado::dispatch($mesaId, $jugadorGanador['user_id']);
            $this->jugadoresPartidaRepository->actualizarJugadorGanador($partidaId, $jugadorGanador['user_id']);
            $partida = $this->get_bote_partida($partidaId);
            $this->saldoRepository->agregarSaldoApuestaPartida($jugadorGanador['user_id'], $partida->monto_total_bote);
            // }else{
            //     return "mal";
            //     foreach ($jugadorGanador as $key => $value) {
            //         $itemjugador= (object)$value;
            //         $this->jugadoresPartidaRepository->actualizarJugadorGanador($request->partida_id,$itemjugador->user_id);
            //     }
            // }


            /*
        if(!is_object($jugadorGanador)){
            foreach ($jugadorGanador as $key => $value) {
                $itemjugador= (object)$value;
                $this->jugadoresPartidaRepository->actualizarJugadorGanador($request->partida_id,$itemjugador->user_id);
            }
        }
       */
            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
                'ganador' => $jugadorGanador
            ];
        } catch (\Exception $e) {
            DB::rollback();
            throw new \Exception($e->getMessage(), $e->getCode());
        }
    }
    public function listarCartasComunitariasFinalizadas($partidaId)
    {
        // $rondas=Ronda::where('nro_ronda','>',1)->where('partida_id','=',10)->pluck('cartas_comunitarias');
        // $rondas = Ronda::where('nro_ronda', '>', 1)
        // ->where('partida_id', '=', $partidaId)
        // ->pluck('cartas_comunitarias');

        $cartas_comunitarias = $this->rondaService->obtenerCartasComunitariasUnificado($partidaId);

        // return $cartas_comunitarias;

        // $comunitarias = $rondas->map(function ($cartas) {
        //     return  json_decode($cartas, true);
        // });
        // return $comunitarias;
        // $cartas_comunitarias = [];
        // foreach ($comunitarias as $key => $value) {
        //     foreach ($value as $key => $itemcarta) {
        //         array_push($cartas_comunitarias, (object)$itemcarta);
        //     }
        // }
        return [
            'status' => 'success',
            'code' => 200,
            'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
            'cartas_comunitarias' => $cartas_comunitarias
        ];
    }
    public function designarGanador($partidaId, $userId)
    {
        //dd($request);
        $validate = $this->jugadoresPartidaRepository->verify_ganador($partidaId);
        if ($validate) {
            return [
                'status' => 'success',
                'code' => 403,
                'message' => 'No se puede continuar, ya se ha determinado el jugador ganador de esta partida.',
            ];
        }

        $this->jugadoresPartidaRepository->actualizarJugadorGanador($partidaId, $userId);

        $partida = $this->get_bote_partida($partidaId);
        $this->saldoRepository->agregarSaldoApuestaPartida($userId, $partida->monto_total_bote);

        return [
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
        ];
    }

    public function listarBotesPartida($partidaId)
    {
        $partida_id = $partidaId;

        $pozo = DB::table('pozo as p')
            ->selectRaw("
            p.id            AS pozo_id,
            p.ronda_id,
            p.monto,
            p.estado_pozo,

            /* ───── winner object OR null ───── */
            CASE
                WHEN p.ganador_id IS NULL THEN NULL
                ELSE JSON_OBJECT(
                    'ganador_id',         p.ganador_id,
                    'name',               w.name,
                    'username',           w.username,
                    'profile_photo_path', w.profile_photo_path
                )
            END AS ganador,

            /* ───── elegible players ───── */
            JSON_ARRAYAGG(
                JSON_OBJECT(
                    'user_id',            u.id,
                    'name',               u.name,
                    'username',           u.username,
                    'profile_photo_path', u.profile_photo_path,
                    'monto_contribuido',        pp.monto_contribuido
                )
            ) AS elegible_players
        ")
            ->join('pozo_jugador as pp', function ($j) {
                $j->on('pp.pozo_id', '=', 'p.id')
                    ->where('pp.elegible', 1);
            })
            ->join('users as u', 'u.id', '=', 'pp.user_id')
            ->leftJoin('users as w', 'w.id', '=', 'p.ganador_id')   // winner (nullable)
            ->where('p.partida_id', $partida_id)
            ->groupBy(
                'p.id',
                'p.ronda_id',
                'p.monto',
                'p.estado_pozo',
                'p.ganador_id',
                'w.name',
                'w.username',
                'w.profile_photo_path'
            )
            ->orderBy('p.id')
            ->get()
            ->map(function ($row) {
                $row->elegible_players = json_decode($row->elegible_players, true);
                $row->ganador          = $row->ganador ? json_decode($row->ganador, true) : null;
                return $row;
            });

        return $pozo;
    }

    public function determinarGanadorBote($partidaId, $potId)
    {

        //get cartas Comunitarias
        $rondas = Ronda::where('nro_ronda', '>', 1)->where('partida_id', '=', $partidaId)->pluck('cartas_comunitarias');
        $comunitarias = $rondas->map(function ($cartas) {
            return  json_decode($cartas, true);
        });
        // return $comunitarias;
        $cartas_comunitarias = [];
        foreach ($comunitarias as $key => $value) {
            foreach ($value as $key => $itemcarta) {
                array_push($cartas_comunitarias, (object)$itemcarta);
            }
        }
        error_log("Cartas Comunitarias");
        error_log(json_encode($cartas_comunitarias));
        //obtener cartas de cada jugador en el bote
        $cartas_jugadores = DB::table('pozo as p')
            ->join('pozo_jugador      as pp', 'pp.pozo_id',   '=', 'p.id')
            ->join('cartas_privadas  as cj', function ($j) {
                // same player AND same hand/partida
                $j->on('cj.user_id',    '=', 'pp.user_id')
                    ->on('cj.partida_id', '=', 'p.partida_id');
            })
            ->join('cartas          as c',  'c.id',        '=', 'cj.carta_id')
            ->where('p.id', $potId)
            ->groupBy('cj.user_id')
            ->selectRaw("
        cj.user_id,
        JSON_ARRAYAGG(
            JSON_OBJECT(
                'valor', c.valor,
                'palo',  c.palo
            )
        ) AS cartas
    ")
            ->get()
            ->map(function ($row) {
                // turn the JSON string into a PHP array
                $row->cartas = json_decode($row->cartas, true);
                return $row;
            });
        error_log("cartas jugadores");
        error_log($cartas_jugadores);
        $normalize = fn($c) => is_array($c)
            ? $c
            : ['valor' => $c->valor, 'palo' => $c->palo];   // drop the id

        $community = array_map($normalize, $cartas_comunitarias);

        $players = $cartas_jugadores
            ->map(fn($row) => [
                'user_id' => $row->user_id,
                'cartas'  => $row->cartas,
            ])
            ->toArray();
        error_log(json_encode($players));
        $winner = PokerHandEvaluator::getWinner($community, $players);
        error_log(json_encode($winner));
        return [
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
            'winner' => $winner
        ];
    }
    public function contenido_congelado_conservado()
    {
        /*
                        $m_jp_sm = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida->id);
                        $m_jp_big = $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partida->id);
                        if(!$m_jp_sm || !$m_jp_big){
                            return response()->json([
                                'status' => 'success',
                                'code'=>200,
                                'message' => 'La apuesta de small blind y big blind aún no se ha completado, primero debe realizarse para continuar.',
                            ], 200);
                        }
        */

        /*
                $this->crear_rondas($partidaId,'flop',1,$cartas_flop);
                $this->crear_rondas($partidaId,'turn',2,$cartas_turn);
                $this->crear_rondas($partidaId,'river',3,$cartas_river);
            */

        /*
                $cartas_por_jugador=2;
                    $index=0;
                    $cartas_preflop=[];

                foreach ($jugadores as $jugador ){
                $contador=0;
                    while ($contador<$cartas_por_jugador ){
                        $partida_carta=new CartaPrivada();
                        $partida_carta->carta_id=$cartas_barajadas[$index]->id;
                        $partida_carta->user_id=$jugador->user_id;
                        $partida_carta->partida_id=$jugador->partida_id;
                        $partida_carta->save();
                        $contador++;
                        array_push( $cartas_preflop,$cartas_barajadas[$index] );
                        $index++;
                    }
                }


                $cartas_usadas= array();
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$cartas_preflop);
                $this->crear_rondas($partida->id, 'preflop',1,$cartas_preflop);

                $flop=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,3);
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$flop);
                $this->crear_rondas($partida->id, 'flop',2,$flop);

                $turn=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
                $this->crear_rondas($partida->id, 'turn',3,$turn );
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$turn);

                $river=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$river);
                $this->crear_rondas($partida->id, 'river',4,$river );

*/
    }
    private function test()
    {
        $cartas_preflop =  array();
        $cartas_barajadas = Cartas::barajar();
        $contador = 0;
        while ($contador < 4) {

            array_push($cartas_preflop, $cartas_barajadas[$contador]);
            $contador++;
        }
        $cartas_usadas = array();
        $cartas_usadas = $this->actualizarCartasUsadas($cartas_usadas, $cartas_preflop);
        $flop = $this->listarNextCartas($cartas_barajadas, $cartas_usadas, 3);
        $cartas_usadas = $this->actualizarCartasUsadas($cartas_usadas, $flop);
        $turn = $this->listarNextCartas($cartas_barajadas, $cartas_usadas, 1);
        $cartas_usadas = $this->actualizarCartasUsadas($cartas_usadas, $turn);
        $river = $this->listarNextCartas($cartas_barajadas, $cartas_usadas, 1);
        $cartas_usadas = $this->actualizarCartasUsadas($cartas_usadas, $river);

        $cartas_comunitarias = array_merge_recursive($flop, $turn, $river);

        return [
            'cartas_preflop' => $cartas_preflop,
            'flop' => $flop,
            'turn' => $turn,
            'river' => $river,
            'cartas_usadas' => $cartas_usadas,
            'cartas' => $cartas_barajadas,
            'cartas_comunitarias' => $cartas_comunitarias

        ];
    }

    private  function crearRondas($partida_id, $name_ronda, $nro_ronda, $cartas_comunitarias)
    {

        $ronda = new Ronda();
        $ronda->nombre = $name_ronda;
        $ronda->nro_ronda = $nro_ronda;

        if ($nro_ronda === 1) {
            $ronda->estado_ronda =  Estado::EN_CURSO->value; // 'pendiente';
        }

        if ($nro_ronda > 1) {
            $ronda->estado_ronda =  Estado::PENDIENTE->value; // 'pendiente';
        }

        // $ronda->cartas_comunitarias = json_encode($cartas_comunitarias);
        $ronda->partida_id = $partida_id;
        // $ronda->save();
        $this->rondaService->save($ronda);

        /*
        //no se va crear las cartas comunitarias
        $cartas_comunitarias = collect($cartas_comunitarias)->toArray();
        foreach ($cartas_comunitarias as $key => $value) {

            $cartaComunitaria = new CartaComunitaria();
            $cartaComunitaria->ronda_id=    $ronda->id;
            $cartaComunitaria->carta_id=    $value->id;
            // $cartaComunitaria->save();
            $this->cartaService->guardarCartaComunitaria($cartaComunitaria);;
        }

        */
    }

    private function actualizarCartasUsadas($cartas_ini_usuadas, $cartas)
    {
        $aux = $cartas_ini_usuadas;
        foreach ($cartas as $carta) {
            array_push($aux, $carta);
        }
        return $aux;
    }
    private  function listarNextCartas($cartas_iniciales, $cartas_usadas, $nro_cartas)
    {
        $cartas = array();

        $cartas_usadas_aux = $cartas_usadas;
        for ($i = 0; $i < ($nro_cartas); $i++) {
            $ultima_carta = $this->cartasRepository->obtenerUltimoItemExcluyendo2($cartas_iniciales, $cartas_usadas_aux);
            array_push($cartas, $ultima_carta);
            array_push($cartas_usadas_aux, $ultima_carta);
        }
        return $cartas;
    }
    private function aplicarBlind($jugador, $monto, $tipo, $ronda, $partida_id)
    {
        $jugador->monto_apuesta = $monto;
        $jugador->update();

        $apuesta = new ApuestaEnRonda();
        $apuesta->monto = $monto;
        $apuesta->accion_jugador = $tipo;
        $apuesta->ronda_id = $ronda->id;
        $apuesta->user_id = $jugador->user_id;
        $apuesta->save();

        $this->saldoRepository->descontarSaldoApuesta($jugador->user_id, $monto);
        $this->actualizarBotePartida($partida_id, $monto);
    }

    private  function asignarPrimerTurno($partidaId)
    {
        // Obtener al jugador que tiene el Big Blind
        $jugadorBigBlind = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
        if ($jugadorBigBlind) {
            $siguienteJugador = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $jugadorBigBlind->posicion_jugador_en_silla);
            if (!$siguienteJugador) {
                $siguienteJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
            }

            if ($siguienteJugador) {
                // $siguienteJugador->es_turno = true;
                // $siguienteJugador->update();
                $this->jugadoresPartidaRepository->actualizar($siguienteJugador, ['es_turno' => true]);
            }
        }
    }
    public  function cargarCartas($cartas)
    {
        $carta_ronda = [];
        foreach ($cartas as $key => $carta) {
            $id   =   $carta['id'];
            $valor =    $carta['valor'];
            $palo =      $carta['palo'];
            array_push($carta_ronda, (object)['id' => $id, 'valor' => $valor, 'palo' => $palo]);
        }
        return $carta_ronda;
    }

    //NO BORRAR COMPARAR CON EL OTRO METODO SIMILAR
    //private  function crearJugadoresPartida($partida_id, $mesa_id)
    // {
    //     $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
    //     $max_time_banks = $this->mesaRepository->get_max_time_bank($mesa_id);
    //     foreach ($m_sillas as $key => $item_s) {
    //         $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
    //         if ($m_user) {
    //             $item = new JugadoresPartida();
    //             $item->cantidad_ficha_jugador = 0;
    //             $item->posicion_jugador_en_silla = $item_s->orden;
    //             $item->is_small_blind = false;
    //             $item->is_big_blind = false;
    //             $item->monto_apuesta = 0;
    //             $item->partida_id = $partida_id;
    //             $item->user_id = $m_user->id;
    //             $item->time_banks_restantes_jugador = $max_time_banks;
    //             $item->save();
    //         }
    //     }
    //     $this->asignarRoles($partida_id, $mesa_id);
    // }
    //NO BORRAR COMPARAR CON EL OTRO METODO SIMILAR
    // private  function asignarRoles($partida_id, $mesa_id)
    // {
    //     $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
    //     $totalPartidas = $this->get_partidas_activo_en_mesa($mesa_id);

    //     if ($totalPartidas >= 1 && !empty($jugadores)) {
    //         if (count($jugadores) == 2) {
    //             $partida = $totalPartidas - 1;
    //             $numJugadores = count($jugadores);
    //             $dealerIndex = $partida % $numJugadores;
    //             $smallBlindIndex = ($dealerIndex) % $numJugadores;
    //             $bigBlindIndex = ($dealerIndex + 1) % $numJugadores;

    //             $dealer = $jugadores[$dealerIndex];
    //             $smallBlind = $jugadores[$smallBlindIndex];
    //             $bigBlind = $jugadores[$bigBlindIndex];

    //             $dealer->is_dealer = true;
    //             $dealer->update();

    //             $smallBlind->is_small_blind = true;
    //             $smallBlind->update();

    //             $bigBlind->is_big_blind = true;
    //             $bigBlind->update();
    //         } else if (count($jugadores) >= 3) {
    //             $partida = $totalPartidas - 1;
    //             $numJugadores = count($jugadores);
    //             $dealerIndex = $partida % $numJugadores;
    //             $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
    //             $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;

    //             $dealer = $jugadores[$dealerIndex];
    //             $smallBlind = $jugadores[$smallBlindIndex];
    //             $bigBlind = $jugadores[$bigBlindIndex];

    //             $dealer->is_dealer = true;
    //             $dealer->update();

    //             $smallBlind->is_small_blind = true;
    //             $smallBlind->update();

    //             $bigBlind->is_big_blind = true;
    //             $bigBlind->update();
    //         }
    //     }
    // }
    private  function limpiarRolesAsignados($partida_id, $mesa_id)
    {
        $sillas = $this->sillaRepository->get_sillas_para_asignar_rol_mesa($mesa_id);
        foreach ($sillas as $key => $item_s) {
            $item_s->es_asignado_rol = 'no';
            $item_s->update();
        }
    }
    private  function messageError($cod_error, $message)
    {
        return response()->json([
            'status' => 'errors',
            'code' => $cod_error,
            'message' => $message,
            'data' => null,
        ], $cod_error);
    }
    private function actualizarRonda($rondaId, $estado)
    {
        $itemR = Ronda::find($rondaId);
        $itemR->estado_ronda = $estado === 'pendiente' ? 'en_curso' : 'finalizado';
        $itemR->update();
        return $itemR;
    }
    private function finalizarRonda($partida_id, $ronda_id)
    {
        $this->rondaRepository->finalizar_ultima_ronda($partida_id, $ronda_id);
    }

    //api

    public function obtenerInformacionPartidaActual()
    {
        try {

            return RespuestaHelper::message(
                'success',
                200,
                'Datos recuperado exitosamente!.',
                [
                    'partida' => '',
                ]
            );
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function actualizarInformacionPartida($datos)
    {
        try {
            DB::beginTransaction();

            //validar json
            if (!isset($datos->mesa) || !isset($datos->partida)) {
                throw new \Exception("Datos de información de partida no válidos.");
            }


            //actualizar datos mesa
            if ($datos->mesa->id && $datos->mesa->id > 0) {
                $mesaId = $datos->mesa->id;
                $mesa = $this->mesaRepository->obtenerPorId($mesaId);
                if ($mesa) {
                    $valor = [
                        'small_blind' => $datos->mesa->small_blind,
                        'big_blind' => $datos->mesa->big_blind,
                        'estado_mesa' => $datos->mesa->estado_mesa,
                        'modalidad' => $datos->mesa->modalidad,
                        'tiempo_turno' => $datos->mesa->tiempo_turno,
                    ];
                    $this->mesaRepository->actualizar($mesa, $valor);
                } else {
                    throw new \Exception("El Id de la mesa no existe.");
                }
            } else {
                throw new \Exception("El Id de la mesa no es válido.");
            }

            //actualizar datos partida
            if ($datos->partida->id && $datos->partida->id > 0) {
                //actualizar partida
                $partida = $this->partidaRepository->obtenerPorId($datos->partida->id);
                if ($partida) {
                    //actualizar ronda
                    $rondaActual = $this->rondaRepository->actualizar_estado($datos->partida->id, $datos->mesa->ronda_actual);

                    $valor = [
                        'monto_total_bote' => $datos->mesa->bote_total,
                        'estado_partida' => $datos->partida->estado_partida,
                    ];
                    $this->partidaRepository->actualizar($mesa, $valor);

                    // actualizar jugadores
                    $this->actualizarInformacionJugadores($datos->partida->jugadores, $partida->id, $rondaActual->id);

                    // actualizar cartas comunitarias
                    if (isset($datos->partida->cartas_comunitarias)) {
                        $this->actualizarInformacionCartasComunitarias(
                            $datos->partida->cartas_comunitarias->flop,
                            'flop',
                            $datos->partida->id
                        );
                        $this->actualizarInformacionCartasComunitarias(
                            $datos->partida->cartas_comunitarias->turn,
                            'turn',
                            $datos->partida->id
                        );

                        $this->actualizarInformacionCartasComunitarias(
                            $datos->partida->cartas_comunitarias->river,
                            'river',
                            $datos->partida->id
                        );
                    }


                    // actualizar pozos
                    if (isset($datos->partida->pozos)) {
                        $this->actualizarInformacionPozos($datos->partida->id, $datos->partida->pozos);
                    }

                    // actualizar ganadores
                    if (isset($datos->partida->ganadores)) {
                        $this->actualizarInformacionPozoGanadores($datos->partida->ganadores);
                    }

                    // actualizar acciones permitidas
                    if (isset($datos->partida->turno_actual)) {
                        $this->actualizarInformacionAccionesPermitidas(
                            $rondaActual->id,
                            $datos->partida->turno_actual->jugador_id,
                            $datos->partida->turno_actual->acciones_permitidas
                        );
                    }
                } else {
                    throw new \Exception("El Id de la partida no existe.");
                }
            } else {
                throw new \Exception("El Id de la partida no es válido.");
            }


            DB::commit();
            return RespuestaHelper::message(
                'success',
                200,
                'Datos recuperado exitosamente!.',
                [
                    'partida' => '',
                ]
            );
        } catch (Throwable $th) {
            DB::rollBack();
            throw new Exception($th->getMessage());
        }
    }

    private function actualizarInformacionJugadores($jugadores, $partidaId, $ronda_id)
    {
        foreach ($jugadores as $jugador) {
            //actualizar datos jugador
            $jugadorModel = $this->usuarioRepository->obtenerPorId($jugador->id);
            if ($jugadorModel) {
                $valor = [
                    'name' => $jugador->name,
                    'username' => $jugador->username,
                    'email' => $jugador->email,
                    'profile_photo_path' => $jugador->avatar,
                ];
                $this->usuarioRepository->actualizar($jugadorModel, $valor);
                //actualizar datos saldo
                $saldoModel = $this->saldoRepository->obtenerPorAtributo("user_id", $jugador->id);
                $saldoModel->saldo = $jugador->saldo;
                $this->saldoRepository->update($saldoModel);
                //actualizar datos jugador partida
                $jugadorPartidaModel = $this->jugadoresPartidaRepository->obtenerPorAtributos([
                    ["user_id", "=", $jugador->id],
                    ["partida_id", "=", $partidaId],
                    ["estado_jugador", "=", 'activo'],
                ]);
                if ($jugadorPartidaModel) {
                    $valor = [
                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_jugador_en_silla' => $jugador->posicion_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'monto_apuesta' => $jugador->apuesta_partida,
                        'es_turno' => $jugador->es_turno,
                        'time_banks_restantes_jugadores' => $jugador->time_banks_restantes,
                    ];
                    $this->jugadoresPartidaRepository->actualizar($jugadorPartidaModel, $valor);
                    if ($jugador->apuesta_ronda > 0) {
                        $valor = [
                            'ronda_id' => $ronda_id,
                            'user_id' => $jugador->id,
                            'monto' => $jugador->apuesta_ronda,
                            'accion_jugador' => ""
                        ];
                        $this->apuestaEnRondaRepository->crear($valor);
                    }
                }

                $this->actualizarInformacionCartasPrivadas($jugador->cartas_privadas, $partidaId, $jugador->id);
            } else {
                throw new \Exception("El Id del jugador no es válido.");
            }
        }
    }

    private function actualizarInformacionCartasPrivadas($cartasPrivadas, $partidaId, $userId)
    {
        $this->cartaPrivadaRepository->eliminarPorAtributos([
            ["partida_id", "=", $partidaId],
            ["user_id", "=", $userId]
        ]);

        foreach ($cartasPrivadas as $cartaPrivada) {
            //consulta cartas
            $carta = $this->cartasRepository->obtenerPorAtributos([
                ["valor", "=", $cartaPrivada->valor],
                ["palo", "=", $cartaPrivada->palo],
            ]);

            //crear datos carta privada
            $valor = [
                'partida_id' => $partidaId,
                'user_id' => $userId,
                'carta_id' => $carta->id,
            ];
            $this->cartaPrivadaRepository->crear($valor);
        }
    }

    private function actualizarInformacionCartasComunitarias($cartas, $rondaNombre, $partidaId)
    {

        //consulta ronda
        $ronda = $this->rondaRepository->obtenerPorAtributos([
            ["nombre", "=", $rondaNombre],
            ["partida_id", "=", $partidaId],
        ]);
        if ($cartas && $ronda) {
            $this->cartaComunitariaRepository->eliminarPorAtributos([
                ["ronda_id", "=", $ronda->id],
            ]);
            foreach ($cartas as $carta) {
                //consulta cartas
                $carta = $this->cartasRepository->obtenerPorAtributos([
                    ["valor", "=", $carta->valor],
                    ["palo", "=", $carta->palo],
                ]);

                //crear datos carta
                $valor = [
                    'ronda_id' => $ronda->id,
                    'carta_id' => $carta->id,
                ];
                $this->cartaComunitariaRepository->crear($valor);
            }
        }
    }


    private function actualizarInformacionPozos($partidaId, $datos)
    {
        foreach ($datos as $dato) {
            $valor = [
                'tipo' => $dato->tipo,
                'monto' => $dato->monto,
                'estado_pozo' =>  $dato->estado,
                'partida_id' =>  $partidaId,
            ];
            if (!isset($dato->pot_id) && $dato->pot_id > 0) {
                $pozo = $this->pozoRepository->obtenerPorAtributos([
                    ["id", "=", $dato->pot_id],
                ]);
                //existe pozo
                if ($pozo) {
                    $this->pozoRepository->actualizar($pozo, $valor);
                } else {
                    throw new \Exception("El Id del pozo no es válido.");
                }
            } else {
                $pozo = $this->pozoRepository->crear($valor);
            }
            $this->actualizarInformacionJugadorElegible($dato->jugadores_elegibles, $pozo->id);
        }
    }

    private function actualizarInformacionJugadorElegible($datos, $pozo_id)
    {
        $this->pozoJugadorRepository->eliminarPorAtributos([
            ["pozo_id", "=", $pozo_id],
        ]);

        foreach ($datos as $dato) {
            $valor = [
                'user_id' => $dato->user_id,
                'monto_contribuido' => $dato->monto_contribuido,
                'pozo_id' =>  $pozo_id,
            ];
            $this->pozoJugadorRepository->crear($valor);
        }
    }

    private function actualizarInformacionPozoGanadores($pozosGanadores)
    {
        foreach ($pozosGanadores as $pozoGanador) {
            $pozo = $this->pozoRepository->obtenerPorAtributos([
                ["id", "=", $pozoGanador->pot_id],
            ]);
            $usuario = $this->usuarioRepository->obtenerPorAtributos([
                ["id", "=", $pozoGanador->user_id],
            ]);
            if (!$pozo) {
                throw new \Exception("El Id del pozo ganador no es válido.");
            }
            if (!$usuario) {
                throw new \Exception("El Id del usuario ganador del pozo no es válido.");
            }

            $pozoGanadorExiste = $this->pozoGanadorRepository->obtenerPorAtributos([
                ["pozo_id", "=", $pozoGanador->pot_id],
                ["user_id", "=", $pozoGanador->user_id],
            ]);
            $valor = [
                'pozo_id' => $pozoGanador->pot_id,
                'user_id' => $pozoGanador->user_id,
                'monto' => $pozoGanador->monto_ganado,
                'jugada' => $pozoGanador->jugada,
            ];
            if ($pozoGanadorExiste) {
                $this->pozoGanadorRepository->actualizar($pozoGanadorExiste, $valor);
            } else {
                $pozoGanadorExiste = $this->pozoGanadorRepository->crear($valor);
            }
            $this->actualizarInformacionCartasFinales($pozoGanador->cartas_finales, $pozoGanadorExiste->id);
        }
    }

    private function actualizarInformacionAccionesPermitidas($rondaId, $userId, $accionesPermitidas)
    {
        $usuario = $this->usuarioRepository->obtenerPorAtributos([
            ["id", "=", $userId],
        ]);
        if (!$usuario) {
            throw new \Exception("El Id del jugador del turno actual no es válido.");
        }
        $this->accionPermitidaRepository->eliminarPorAtributos([
            ["ronda_id", "=", $rondaId],
            ["user_id", "=", $userId],
        ]);
        foreach ($accionesPermitidas as $acciones) {

            $valor = [
                'ronda_id' => $rondaId,
                'user_id' => $userId,
                'accion_jugador' => $acciones,
            ];
            $this->accionPermitidaRepository->crear($valor);
        }
    }

    private function actualizarInformacionCartasFinales($cartas, $pozo_ganador_id)
    {
        $this->cartaFinalRepository->eliminarPorAtributos([
            ["pozo_ganador_id", "=", $pozo_ganador_id],
        ]);

        foreach ($cartas as $carta) {
            //consulta cartas
            $carta = $this->cartasRepository->obtenerPorAtributos([
                ["valor", "=", $carta->valor],
                ["palo", "=", $carta->palo],
            ]);

            if ($carta) {
                //crear datos carta
                $valor = [
                    'pozo_ganador_id' => $pozo_ganador_id,
                    'carta_id' => $carta->id,
                ];
                $this->cartaFinalRepository->crear($valor);
            }
        }
    }

    public function obtenerPartidaMesaLocal($codigoMesa)
    {
        try {

            $mesa = $this->mesaRepository->first_codigo('codigo', $codigoMesa);
            $partida = $this->first_partida($mesa->id);

            $user = User::find(2);
            //user nuevo no existe partida , crea la partida
            if (is_null($partida)) {
                $partida = $this->crearPartida($mesa->id);
            }

            //user se conecta si ya existe la partida se une a la partida en espera
            if ($partida->estado_partida === Estado::ESPERANDO_INICIO->value) {
                $this->crearJugadoresPartida($partida->id, $mesa->id);
            }
            //si un usuario se conecta y la partida ya esta en curso , no podra unirse
            if ($partida->estado_partida === 'en_curso') {
                //  $userId = $request->user()->id;
                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id, $user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id, $user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if (!$verify_jugador) {
                    $this->crearJugadorPartidaSalaEspera($partida->id, $mesa->id, $user->id);
                    return RespuestaHelper::message(
                        'success',
                        200,
                        'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!.',
                        [
                            'partida' => $partida,
                            'jugadores_partida' => []
                        ]
                    );
                }
                if ($verify_jugador_sala_espera) {
                    return RespuestaHelper::message(
                        'success',
                        200,
                        'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!.',
                        [
                            'partida' => $partida,
                            'jugadores_partida' => []
                        ]
                    );
                }
            }


            $users = DB::table('users')
                ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                ->join('saldos as s', 'users.id', '=', 's.user_id')
                ->where('partidas.id', $partida->id)
                ->where('jp.estado_jugador', '=', 'activo')
                // ->where('partidas.estado_partida', 'en_espera')
                //->orWhere('partidas.estado_partida', 'en_curso')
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

            //  return $users;
            $resultado = [];
            //$ronda= Ronda::where('partida_id',$partida->id)->first();
            $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partida->id);
            $cartas_cumunitarias = [];
            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                    // $cartas_cumunitarias= $this->get_cartas_comunitarias_ronda_en_curso($partida->id,4);
                } else {
                    //$cartas_cumunitarias= $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                }
            }
            //return $users;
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

            //ActualizarJuego::dispatch($mesa, $partida, $jugadores, $cartas_cumunitarias, null);

            return RespuestaHelper::message(
                'success',
                200,
                'Datos recuperado exitosamente!.',
                [
                    'partida' => $partida,
                    'jugadores_partida' => $jugadores,
                    'cartas_comunitarias' => $cartas_cumunitarias
                ]
            );
        } catch (Throwable $th) {
            throw new Exception($th->getMessage());
        }
    }

    public function emitir_evento($canalId, $eventoNombre, $eventoDatos)
    {
        try {
            event(new EmitirEvento($canalId, $eventoNombre, $eventoDatos));
        } catch (Throwable $th) {
            throw new Exception($th->getMessage());
        }
    }

    public function obtenerPartidaMesa($codigoMesa)
    {
        try {
            $mesa = $this->mesaRepository->first_codigo('codigo', $codigoMesa);

            if (!$mesa) {
                error_log("no hay mesa");
            } else {
                error_log("hay mesa");
            }
            $partida = $this->first_partida($mesa->id);

            // if(is_null($partida)){
            //      return  $this->mensaje_error("No se encontró la partida");
            //  }


            // return $partidaM;


            // return $resultadoMesa;

            error_log("Entra a el log de get_partida_mesa");
            error_log(json_encode($partida));
            $user = auth("api")->user();
            if (!$user) {
                error_log("no hay user");
            } else {
                error_log("hay user");
            }
            error_log("llega despues de auth");
            //user nuevo no existe partida , crea la partida

            if ($partida === null) {
                // return "va crear";
                $partida = $this->crearPartida($mesa->id);
            }


            error_log("llega despues de partida");
            //user se conecta si ya existe la partida se une a la partida en espera


            if ($partida->estado_partida === Estado::ESPERANDO_INICIO->value) {
                $this->crearJugadoresPartida($partida->id, $mesa->id);
            }
            error_log("llega despues de partida en espera");

            //si un usuario se conecta y la partida ya esta en curso , no podra unirse
            if ($partida->estado_partida === Estado::ACTIVA->value) {
                //  $userId = $request->user()->id;
                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id, $user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id, $user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if (!$verify_jugador) {
                    $this->crearJugadorPartidaSalaEspera($partida->id, $mesa->id, $user->id);
                    return response()->json([
                        'status' => 'success',
                        'code' => 200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida' => []
                    ], 200);
                }
                if ($verify_jugador_sala_espera) {
                    return response()->json([
                        'status' => 'success',
                        'code' => 200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida' => []
                    ], 200);
                }
            }

            // $partida_ronda = $this->rondaRepository->first_ronda_en_curso($partida->id);


            $users = DB::table('users')
                ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                ->join('saldos as s', 'users.id', '=', 's.user_id')
                ->where('partidas.id', '=', $partida->id)
                ->where('jp.estado_jugador', '=', Estado::ACTIVO->value)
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
                    'jp.estado_jugador'
                )
                ->get();



            $resultado = [];
            //$ronda= Ronda::where('partida_id',$partida->id)->first();
            $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partida->id);
            $cartas_cumunitarias = [];

            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                //                error_log("Entra a el log de cartas cumunitarias");
                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                    // $cartas_cumunitarias= $this->get_cartas_comunitarias_ronda_en_curso($partida->id,4);
                } else {
                    //$cartas_cumunitarias= $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                }
            }

            foreach ($users as $jugador) {
                $jugadorId = $jugador->id;
                $partidaId = $partida->id;
                $timeBanksRestantes = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($jugadorId, $partidaId);
                if ($ronda_en_curso != null && $ronda_en_curso->id != null) {
                    error_log("ronda en curso : $ronda_en_curso");
                    $ultimaApuestaJugador = $this->apuestaEnRondaRepository->get_ultima_apuesta($ronda_en_curso->id, $jugadorId);
                    error_log("esta es la ronda en curso: $ronda_en_curso->id");
                    error_log("este es el jugadorId : $jugadorId");
                    error_log("esta es la ultima apuesta : $ultimaApuestaJugador");
                } else {
                    $ultimaApuestaJugador = "";
                }

                $apuesta = null;
                if (!is_null($ronda_en_curso)) {
                    $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                }

                $cartas_privadas = $this->cartaService->obtenerCartaPrivadaUsuarioPartida($partidaId, $jugador->id);

                if (!isset($resultado[$jugadorId])) {
                    $resultado[$jugadorId] = [
                        'id' => $jugador->id,
                        'name' => $jugador->name,
                        'username' => $jugador->username,
                        'email' => $jugador->email,
                        'saldo' => $jugador->saldo,
                        'avatar' => $jugador->profile_photo_path,

                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_silla' => $jugador->posicion_jugador_en_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'apuesta_ronda' => $apuesta ? $apuesta->monto : 0,
                        'apuesta_partida' => $jugador->monto_apuesta,
                        "es_turno" => $jugador->es_turno,
                        "time_banks_restantes" => $timeBanksRestantes ?: 0,
                        'cartas_privadas' => [],

                        // 'detalle' => [] // Subobjeto para jugadores_partida
                    ];
                }

                $apuesta = null;
                if (!is_null($ronda_en_curso)) {
                    $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                }
                $cartas_user = [];
                if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                    $cartas_user = $this->get_cartas_preflop_user($partida->id, $jugador->id);
                }
                /*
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
                    'time_banks_restantes' => $timeBanksRestantes ?: 0,
                    'ultima_accion' => $ultimaApuestaJugador ?: null,
                    'cartas' => $cartas_user,

                ];
                */
            }
            error_log("llega a antes de pozo");
            $partidaId = $partida->id;
            error_log("partida id: $partidaId");
            $pozo = DB::table('pozo as p')
                ->selectRaw('
                p.id                   AS pozo_id,
                p.ronda_id,
                p.monto,
                p.estado_pozo,
                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        "user_id",            u.id,
                    "name",               u.name,
                    "username",           u.username,
                    "profile_photo_path", u.profile_photo_path,
                    "monto_contribuido",        pp.monto_contribuido
                        )
                     )                        AS elegible_players
                ')
                ->join('pozo_jugador as pp', function ($j) {
                    $j->on('pp.pozo_id', '=', 'p.id')
                        ->where('pp.elegible', 1);
                })
                ->join('users as u', 'u.id', '=', 'pp.user_id')
                ->where('p.partida_id', $partidaId)
                ->groupBy('p.id', 'p.ronda_id', 'p.monto', 'p.estado_pozo')
                ->orderBy('p.id')
                ->get()
                ->map(function ($row) {
                    // 🔑  convert the JSON string to a PHP array
                    $row->elegible_players = json_decode($row->elegible_players, true);
                    return $row;
                });
            $jugadores = collect($resultado)->values();
            //             error_log(json_encode($mesa));
            //             error_log(json_encode($partida));
            //             error_log(json_encode($jugadores));
            //             error_log(json_encode($cartas_cumunitarias));
            //             if($ronda_en_curso != null){
            //             error_log(json_encode($ronda_en_curso->nro_ronda));
            //             }

            //si la cantidad de jugadores es mayor a 2, cambia a estado de la mesa a "Lista"
            if (count($jugadores) > 1) {
                $mesa->estado_mesa = 'lista';
                $mesa->update();
            }

            error_log("This is a console message llego antes.\n");
            //ActualizarJuego::dispatch($mesa, $partida, $jugadores, $cartas_cumunitarias, $ronda_en_curso ? $ronda_en_curso->nro_ronda : 0, $pozo);
            error_log("This is a console message llego despues.\n");

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Datos recuperado exitosamente!',
                'partida' => $partida,
                'nro_ronda' => $ronda_en_curso ? $ronda_en_curso->nro_ronda : 0,
                'jugadores_partida' => $jugadores,
                'cartas_comunitarias' => $cartas_cumunitarias,
            ], 200);
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function obtenerCartasComunitarias($partidaId)
    {
        return $this->rondaService->obtenerCartasComunitarias($partidaId);
    }
    public function obtenerPozos($partidaId)
    {
        return $this->pozoService->obtenerPozos($partidaId);
    }
    public function obtenerGanadores($partidaId)
    {
        return $this->pozoService->obtenerGanadores($partidaId);
    }
    public function obtenerTurnoActual($partidaId)
    {
        return $this->rondaService->obtenerTurnoRondaActiva($partidaId);
    }

    public function obtener_info_partida_mesa($mesaId)
    {

        try {
            $mesa = $this->mesaRepository->first_codigo('id', $mesaId);
           

            if (!$mesa) {
                error_log("no hay mesa");
                return RespuestaHelper::message(
                    'error',
                    200,
                    'La mesa a la cual desea obtener información no existe.',
                    [
                        'data' => null
                    ]
                );

            } else {
                error_log("hay mesa");
            }
            $partida = $this->first_partida($mesa->id);



            $users = DB::table('users')
                ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                ->join('saldos as s', 'users.id', '=', 's.user_id')
                ->where('partidas.id', '=', $partida->id)
                ->where('jp.estado_jugador', '=', Estado::ACTIVO->value)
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
                    'jp.estado_jugador'
                )
                ->get();



            $resultado = [];
            $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partida->id);
            $cartas_cumunitarias = [];

            /*
            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {

                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                } else {

                }
            }
                */


            foreach ($users as $jugador) {
                $jugadorId = $jugador->id;
                $partidaId = $partida->id;
                $timeBanksRestantes = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($jugadorId, $partidaId);
                if (!empty($ronda_en_curso?->id)) {
                    error_log("ronda en curso : $ronda_en_curso");
                    $ultimaApuestaJugador = $this->apuestaEnRondaRepository->get_ultima_apuesta($ronda_en_curso->id, $jugadorId);
                    error_log("esta es la ronda en curso: $ronda_en_curso->id");
                    error_log("este es el jugadorId : $jugadorId");
                    error_log("esta es la ultima apuesta : $ultimaApuestaJugador");
                } else {
                    $ultimaApuestaJugador = "";
                }

                $apuesta = null;
                if ($ronda_en_curso !== null) {
                    $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                }

                $cartas_privadas = $this->cartaService->obtenerCartaPrivadaUsuarioPartida($partidaId, $jugador->id);

                if (!isset($resultado[$jugadorId])) {
                    $resultado[$jugadorId] = [
                        'id' => $jugador->id,
                        'name' => $jugador->name,
                        'username' => $jugador->username,
                        'email' => $jugador->email,
                        'saldo' => $jugador->saldo,
                        'avatar' => $jugador->profile_photo_path,

                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_silla' => $jugador->posicion_jugador_en_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'apuesta_ronda' => $apuesta ? $apuesta->monto : 0,
                        'apuesta_partida' => $jugador->monto_apuesta,
                        "es_turno" => $jugador->es_turno,
                        "time_banks_restantes" => $timeBanksRestantes ?: 0,
                        'cartas_privadas' => $cartas_privadas,
                    ];
                }
                /*
                $apuesta = null;
                if (!is_null($ronda_en_curso)) {
                    $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                }
                $cartas_user = [];
                if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
                    $cartas_user = $this->get_cartas_preflop_user($partida->id, $jugador->id);
                }
                */
            }

            $pozo = [];
            error_log("llega a antes de pozo");
            $partidaId = $partida->id;
            error_log("partida id: $partidaId");

            $jugadores = collect($resultado)->values();


            error_log("This is a console message llego antes.\n");
            // ActualizarJuego::dispatch($mesa, $partida, $jugadores, $cartas_cumunitarias, $ronda_en_curso ? $ronda_en_curso->nro_ronda : 0,$pozo);
            error_log("This is a console message llego despues.\n");



            $mesa = $this->mesaRepository->first_codigo('id', $mesaId); //llamare nuevamente
            $partidaM =     $mesa->partidas?->first();
            $rondaActual = $partidaM?->rondas?->first()?->nombre ?? "";


            $cartas_com = $this->obtenerCartasComunitarias($partidaId);
            $cartas_comunitarias = array_merge(
                ["ronda_actual" => $rondaActual],
                $cartas_com
            );

            $pozos =         $this->obtenerPozos($partidaId);
            $ganadores =     $this->obtenerGanadores($partidaId);
            $turno_actual =  $this->obtenerTurnoActual($partidaId);
            //parametros entrada
            $informacionMesa = [
                "id" => $mesa->id,
                "mesa_id" => $mesa->codigo,
                "estado_mesa" => $mesa->estado_mesa,
                "modalidad" => $mesa->modalidad,
                "small_blind" => $mesa->small_blind,
                "big_blind" => $mesa->big_blind,
                "ronda_actual" => $rondaActual,
                "bote_total" => $partidaM->monto_total_bote,
                "tiempo_turno" => $mesa->tiempo_turno,
            ];
            $informacionPartida = [
                "id" => $partida->id,
                "mesa_id" => $partida->mesa_id,
                "estado_partida" => $partida->estado_partida,
                "ronda_actual" => $rondaActual,
                "jugadores" => $jugadores,
                "cartas_comunitarias" => $cartas_comunitarias,
                "pozos" => $pozos,
                "ganadores" => $ganadores,
                "turno_actual" => $turno_actual
            ];




            return
                [
                    'mesa' => $informacionMesa,
                    'partida' => $informacionPartida,
                    // 'nro_ronda' => $ronda_en_curso ? $ronda_en_curso->nro_ronda : 0,
                    // 'jugadores_partida' => $jugadores,
                    // 'cartas_comunitarias' => $cartas_cumunitarias,
                    // 'pozos'=>[],
                ];
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    private function mensaje_error($mensaje)
    {
        return RespuestaHelper::message(
            'error',
            200,
            $mensaje,
            [

                "data" => []

            ]
        );
    }
    // NO BORRAR COMPARAR CON EL OTRO METODO SIMILAR
    public function crearPartida($mesa)
    {

        try {
                $mesaId= $mesa->id;
        //$mesa =  $this->mesaRepository->first_key($mesaId);
            // $partida_en_curso = Partida::active()
            // ->where('mesa_id', '=', $mesa->id)
            // ->where('estado_partida', '=', Estado::ESPERANDO_INICIO->value)->first();
            // if (!$partida_en_curso) {
                DB::beginTransaction();
                $dato =  Partida::max('id');
                $newid =     $dato + 1;
                $partida = new Partida();
                $partida->codigo = "M" . $mesa->id . "P" . $newid;
                $partida->mesa_id = $mesa->id;
                $partida->estado_partida = Estado::ESPERANDO_INICIO->value;
                $partida->monto_total_bote = 0;
                $partida->modalidad = $mesa->modalidad;
                // $partida->tipo_poker = ;
                $partida->estado_juego = Estado::INICIADO->value; // 'iniciado';
                $partida->fecha_hora_iniciado = now();
                $partida->save();
               // $partida = $this->first_partida($mesa->id);



                $this->crearJugadoresPartida($partida->id, $mesaId);
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida->id);

                //actualizar mesa
                $mesa =  $this->mesaRepository->first_key($mesaId);
                //si la cantidad de jugadores es mayor a 2, cambia a estado de la mesa a "Lista"
                if (count($jugadores) > 1) {
                    $mesa->estado_mesa = Estado::LISTA->value; // 'lista';
                    $mesa->update();
                }


                $dato = array();
                $dato["partida"] = Partida::where('id', '=', $partida->id)->first();
                $dato["mesa"] = $mesa;
                $this->accionesRepository->guardar_accion($dato);

                DB::commit();

                return $partida;
            // }
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    /*
    private function obtenerCantidadJugadoresConectadoEnMesa(){
            $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key => $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);

    }
    */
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

    private function crearJugadoresPartida($partida_id, $mesa_id)
    {
        try {
            DB::beginTransaction();
            // $user = auth("api")->user();
            $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key => $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if ($m_user !== null) {
                    $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id, $m_user->id);
                    if ($user_en_espera) {
                        $item_jugador =  JugadoresPartida::active()->jugadorSalaEspera($partida_id, $m_user->id)->first();
                        if (!is_null($item_jugador)) {
                            $item_jugador->estado_jugador = Estado::ACTIVO->value; // 'activo';
                            $item_jugador->update();
                        }
                        continue;
                    } else {
                        $item = new JugadoresPartida();
                        $item->cantidad_ficha_jugador = 0;
                        $item->posicion_jugador_en_silla = $item_s->orden;
                        $item->is_small_blind = false;
                        $item->is_big_blind = false;
                        $item->monto_apuesta = 0;
                        $item->partida_id = $partida_id;
                        $item->user_id = $m_user->id;
                        $item->estado_jugador = Estado::ACTIVO->value;
                        // $item->estado_jugador = $m_user->id === $user->id ? Estado::ACTIVO->value : Estado::SALA_ESPERA->value;
                        $item->save();
                    }
                }
            }

            DB::commit();

        } catch (\Throwable $th) {
            DB::rollback();
            throw new \Exception($th->getMessage());
        }
    }

    private function crearJugadoresPartida1($partida_id, $mesa_id)
    {
        try {
            DB::beginTransaction();
            $user = auth("api")->user();
            $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key => $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if (!is_null($m_user)) {
                    $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id, $m_user->id);
                    if ($user_en_espera) {
                        $item_jugador =  JugadoresPartida::active()->jugadorSalaEspera($partida_id, $user->id)->first();
                        if (!is_null($item_jugador)) {
                            $item_jugador->estado_jugador = Estado::ACTIVO->value; // 'activo';
                            $item_jugador->update();
                        }
                        continue;
                    } else {
                        $item = new JugadoresPartida();
                        $item->cantidad_ficha_jugador = 0;
                        $item->posicion_jugador_en_silla = $item_s->orden;
                        $item->is_small_blind = false;
                        $item->is_big_blind = false;
                        $item->monto_apuesta = 0;
                        $item->partida_id = $partida_id;
                        $item->user_id = $m_user->id;
                        $item->estado_jugador = $m_user->id === $user->id ? Estado::ACTIVO->value : Estado::SALA_ESPERA->value;
                        $item->save();
                    }
                }
            }

            /*
            //NO SE ASGINARA LOS ROLES
            if (count($m_sillas) >= 2) {
                $this->asignarRoles($partida_id, $mesa_id);
            }
            */
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollback();
            throw new \Exception($th->getMessage());
        }
    }

    //posiblemente se implemente
    private function crearJugadorPartidaSalaEspera($partida_id, $mesa_id, $userId)
    {
        //este es la opcion de crear cada jugador
        $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
        foreach ($m_sillas as $key => $item_s) {
            $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
            if (!is_null($m_user)) {
                $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id, $userId);
                if ($user_en_espera) {
                    continue;
                } else if ($m_user->id === $userId) {
                    $item = new JugadoresPartida();
                    $item->cantidad_ficha_jugador = 0;
                    $item->posicion_jugador_en_silla = $item_s->orden;
                    $item->is_small_blind = false;
                    $item->is_big_blind = false;
                    $item->monto_apuesta = 0;
                    $item->partida_id = $partida_id;
                    $item->user_id = $m_user->id;
                    $item->estado_jugador = 'sala_espera';
                    $item->save();
                }
            }
        }
    }
    private function asignarRoles($partida_id, $mesa_id)
    {

        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $totalPartidas = $this->get_partidas_activo_en_mesa($mesa_id);
        //reset roles
        $this->resetRolesAsignados($partida_id);

        if ($totalPartidas >= 1 && !empty($jugadores)) {
            if (count($jugadores) == 2) {
                $partida = $totalPartidas - 1;
                $numJugadores = count($jugadores);
                $dealerIndex = $partida % $numJugadores;
                $smallBlindIndex = ($dealerIndex) % $numJugadores;
                $bigBlindIndex = ($dealerIndex + 1) % $numJugadores;

                $dealer = $jugadores[$dealerIndex];
                $smallBlind = $jugadores[$smallBlindIndex];
                $bigBlind = $jugadores[$bigBlindIndex];

                $dealer->is_dealer = true;
                $dealer->update();

                $smallBlind->is_small_blind = true;
                $smallBlind->update();

                $bigBlind->is_big_blind = true;
                $bigBlind->update();

                $smallBlind->es_turno = true;
                $smallBlind->update();
            } else if (count($jugadores) >= 3) {
                $partida = $totalPartidas - 1;
                $numJugadores = count($jugadores);
                $dealerIndex = $partida % $numJugadores;
                $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
                $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;

                $dealer = $jugadores[$dealerIndex];
                $smallBlind = $jugadores[$smallBlindIndex];
                $bigBlind = $jugadores[$bigBlindIndex];

                $dealer->is_dealer = true;
                $dealer->update();

                $smallBlind->is_small_blind = true;
                $smallBlind->update();

                $bigBlind->is_big_blind = true;
                $bigBlind->update();

                $primerTurnoIndex = ($bigBlindIndex + 1) % $numJugadores;
                $jugadores[$primerTurnoIndex]->es_turno = true;
                $jugadores[$primerTurnoIndex]->update();
            }
        }
    }
    public function resetRolesAsignados($partida_id)
    {
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        foreach ($jugadores as $key => $item_jp) {
            $item_jp->is_dealer = false;
            $item_jp->is_small_blind = false;
            $item_jp->is_big_blind = false;
            $item_jp->es_turno = false;
            $item_jp->update();
        }
    }
    public function iniciarPartidaPorCodigo($codigoMesa)
    {
        try {
            error_log("entra aqui iniciar partida");
            $mesa = $this->mesaRepository->first_codigo('codigo', $codigoMesa);
            $partida = Partida::where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ESPERANDO_INICIO->value);
                })->latest()->first();

            if ($partida) {
                error_log("partida ya existe");
                DB::beginTransaction();

                $partida->estado_partida = 'en_curso';
                $partida->update();

                //cartas para jugadores
                $partidaId = $partida->id;
                $cant_rondas = Ronda::where('partida_id', $partidaId)->count();

                if ($cant_rondas === 4) {
                    return RespuestaHelper::message(
                        'success',
                        200,
                        'Ya existe rondas para la partida.',
                        [
                            'data' => null
                        ]
                    );
                }

                $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
                //return $jugadores;
                $cartas_repartidas = Cartas::repartirCartasAJugadores($count_jugadores);
                print("llega antes de cartas");
                $arr_cartas =  $cartas_repartidas['jugadorManos'];
                $cartas_restantes = $cartas_repartidas['cartasRestantes'];
                $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_restantes);

                $cartasFlop = $cartas_comunitarias['flop'];
                $cartasTurn = $cartas_comunitarias['turn'];
                $cartasRiver = $cartas_comunitarias['river'];
                $cartasComunitarias = $cartas_comunitarias['comunitarias'];

                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];
                //se asigna 2  cartas a cada jugador
                error_log("llega antes cartas preflop");
                for ($i = 0; $i < count($arr_cartas); $i++) {
                    $cartas = $arr_cartas[$i];
                    $jugador = $jugadores[$i];
                    foreach ($cartas as $key => $carta) {
                        $partida_carta = new CartaPrivada();
                        $partida_carta->carta_id =   $carta['id'];
                        $partida_carta->user_id =    $jugador->user_id;
                        $partida_carta->partida_id = $jugador->partida_id;
                        $partida_carta->save();
                        array_push($cartas_preflop, (object)['id' => $carta['id'], 'valor' => $carta['valor'], 'palo' => $carta['palo']]);
                    }
                }

                $cartas_flop = $this->cargarCartas($cartasFlop);
                $cartas_turn = $this->cargarCartas($cartasTurn);
                $cartas_river = $this->cargarCartas($cartasRiver);
                error_log("llega antes de crear rondas");
                // $this->crearRondas($partidaId, 'preflop', 1, $cartas_preflop);
                // $this->crearRondas($partidaId, 'flop', 2, $cartas_flop);
                // $this->crearRondas($partidaId, 'turn', 3, $cartas_turn);
                // $this->crearRondas($partidaId, 'river', 4, $cartas_river);

                // $this->crearRondas($partidaId, 'preflop', 1, $cartas_preflop);
                $this->crearRondas($partidaId, Estado::FLOP->value, 1, $cartas_flop);
                $this->crearRondas($partidaId, Estado::TURN->value, 2, $cartas_turn);
                $this->crearRondas($partidaId, Estado::RIVER->value, 3, $cartas_river);



                $dato = array();
                $dato["partida"] = Partida::where('id', '=', $partida->id)->first();
                $dato["jugadores"] = $jugadores;
                $dato["cartas_comunitarias_pre_flop"] = $cartas_preflop;
                $dato["cartas_usadas"] = $cartasComunitarias;
                $dato["cartas_privadas"] = CartaPrivada::where('partida_id', '=', $partida->id)->get();
                $dato["rondas"] = Ronda::where('partida_id', '=', $partida->id)->get();

                $this->accionesRepository->guardar_accion($dato);
                error_log("llega antes evento");
                DB::commit();
                $resp = $this->emitir_evento_get_partida_mesa($mesa->codigo);


                if (!$resp) {
                    return RespuestaHelper::message(
                        'error',
                        200,
                        'Ups.. ocurrio un error al emitir el evento.',
                        [
                            'data' => null
                        ]
                    );
                }

                return RespuestaHelper::message(
                    'success',
                    200,
                    '¡Partida iniciada exitosamente!.',
                    [
                        'data' => null
                    ]
                );
            }
            DB::rollBack();
            return RespuestaHelper::message(
                'success',
                200,
                '¡No se encontró la partida!.',
                [
                    'data' => null
                ]
            );
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function listarCartasComunitariasRonda($partidaId, $nroRonda)
    {
        try {

            if (!$partidaId) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'El id partida es requerido.',
                    [
                        'data' => null
                    ]
                );
            }


            $partida_ronda = $this->get_partida_ronda_cartas($partidaId, $nroRonda);

            $resultado = [];
            $estadoRonda = '';
            $arrar_cartas_r = $partida_ronda->rondas;
            foreach ($arrar_cartas_r as $key => $ronda) {
                $estadoRonda = $this->actualizarRonda($ronda->id, $ronda->estado_ronda);
                if ($nroRonda == $ronda->nro_ronda) {
                    // $estado= $nroRonda==4 ? 'en_curso':'pendiente';
                    // $estadoRonda = $this->actualizar_ronda($ronda->id,$estado);
                    $comunitarias = null;
                    if ($key == 1) {
                        $cartas_flop = $arrar_cartas_r[$key]->cartas_comunitarias;
                        $comunitarias = json_decode($cartas_flop);
                    }
                    if ($key == 2) {
                        $cartas_flop = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        $cartas_turn = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value) {
                            array_push($cartas_flop, (object)$value);
                        }
                        $comunitarias = $cartas_flop;
                    }
                    if ($key == 3) {
                        $cartas_flop = json_decode($arrar_cartas_r[$key - 2]->cartas_comunitarias);
                        $cartas_turn = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias);
                        $cartas_river = json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value_t) {
                            array_push($cartas_flop, (object)$value_t);
                        }
                        foreach ($cartas_river as $key => $value) {
                            array_push($cartas_flop, (object)$value);
                        }
                        $comunitarias = $cartas_flop;
                    }

                    if (!isset($resultado[$key])) {
                        $resultado = (object)[
                            'id' => $ronda->id,
                            'nro_ronda' => $ronda->nro_ronda,
                            'nombre' => $ronda->nombre,
                            //'estado_ronda'=>$ronda->estado_ronda=='pendiente'?'en_curso':'finalizado',
                            'estado_ronda' => $estadoRonda->estado_ronda,
                            'monto_bote' => $ronda->monto_bote,
                            'cartas_comunitarias' => $comunitarias
                        ];
                    }
                }
            }


            return RespuestaHelper::message(
                'success',
                200,
                'El id partida es requerido.',
                [
                    'ronda_cartas_comunitarias' => $resultado,
                ]
            );
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    public function listarCartasPreflopUsuario($partidaId, $userId)
    {
        $jugadoresCartas = CartaPrivada::with('carta')->where('partida_id', $partidaId)->where('user_id', $userId)->get();
        $cartas = $jugadoresCartas->map(function ($item, $key) {
            return $item['carta'];
        });
        return $cartas;
    }

    public function listarCartasPreflop($partidaId)
    {

        if (!$partidaId) {
            return RespuestaHelper::message(
                'error',
                200,
                'El id partida es requerido.',
                [
                    'data' => null
                ]
            );
        }
        $jugadoresCartas = CartaPrivada::where('partida_id', $partidaId)
            ->select('user_id', 'partida_id', DB::raw('json_arrayagg(carta_id) as cartas'))
            ->groupBy('user_id', 'partida_id')
            ->get();

        $resultado = [];
        foreach ($jugadoresCartas as $key => $jugador_carta) {
            $resultado[$jugador_carta->user_id] = [
                'user_id' => $jugador_carta->user_id,
                'partida_id' => $jugador_carta->partida_id
            ];
            $carts = json_decode($jugador_carta->cartas);
            $cartas_jpu = [];
            foreach ($carts as $key => $value) {
                $item_c = Cartas::find($value);
                array_push($cartas_jpu, $item_c);
            }
            $resultado[$jugador_carta->user_id]['cartas'] = $cartas_jpu;
        }
        $jugadoresConDetallesCartas = collect($resultado)->values();

        return RespuestaHelper::message(
            'success',
            200,
            'Dato recuperado exitosamente.',
            [
                'jugador_cartas' => $jugadoresConDetallesCartas,
            ]
        );
    }

    public function listarRondasPartida($partidaId)
    {
        try {
            if (!$partidaId) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'El id partida es requerido.',
                    [
                        'data' => null
                    ]
                );
            }
            $partida_ronda = $this->get_partida_ronda($partidaId);

            if (is_null($partida_ronda)) {

                return RespuestaHelper::message(
                    'error',
                    200,
                    'No existe rondas para esta partida.',
                    [
                        'data' => null
                    ]
                );
            }

            return RespuestaHelper::message(
                'success',
                200,
                'Dato recuperado exitosamente.',
                [
                    'rondas' => $partida_ronda->rondas ? $partida_ronda->rondas : [],
                ]
            );
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }



    public function apostarFichaPartidaObligatoria($partidaId, $montoApuesta)
    {

        try {
            $user = auth('api')->user();
            $user_id = $user->id;
            $user_saldo = User::get_saldo_user($user_id);
            $saldo = $user_saldo->saldo_sum_saldo;
            if ($montoApuesta % 5 !== 0) {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'La apuesta debe ser un múltiplo de 5.',
                    [
                        'data' => null,
                    ]
                );
            }
            if ($saldo < $montoApuesta) {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'Saldo insuficiente, debe cargar saldo a su cuenta.',
                    [
                        'data' => null,
                    ]
                );
            }

            $role_sm_blind_user = $this->jugadoresPartidaRepository->get_is_small_blind($partidaId, $user_id);
            $role_big_blind_user = $this->jugadoresPartidaRepository->get_is_big_blind($partidaId, $user_id);

            if (!is_null($role_sm_blind_user)) {
                $role_sm_blind_user->monto_apuesta = $montoApuesta;
                $role_sm_blind_user->update();
                $this->rebuildPozo($partidaId);
                return RespuestaHelper::message(
                    'success',
                    200,
                    'El registro se realizó correctamente.',
                    [
                        'data' => $role_sm_blind_user,
                    ]
                );
            } else if (!is_null($role_big_blind_user)) {
                $small = $this->jugadoresPartidaRepository->first_is_small_blind($partidaId);
                $verify = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partidaId);
                if (!is_null($small) && $verify) {
                    $monto_sm = $small->monto_apuesta * 2;
                    if ($montoApuesta == $monto_sm) {
                        $role_big_blind_user->monto_apuesta = $montoApuesta;
                        $role_big_blind_user->update();
                        $this->rebuildPozo($partidaId);
                        return RespuestaHelper::message(
                            'success',
                            200,
                            'El registro se realizó correctamente.',
                            [
                                'data' => $role_big_blind_user,
                            ]
                        );
                    } else {
                        return RespuestaHelper::message(
                            'error',
                            403,
                            'El monto apostado no corresponde al mínimo.',
                            [
                                'data' => null,
                            ]
                        );
                    }
                } else {
                    return RespuestaHelper::message(
                        'error',
                        403,
                        'El jugador con rol de small blind debe realizar inicialmente la apuesta.',
                        [
                            'data' => null,
                        ]
                    );
                }
            } else {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'Permiso denegado para realizar apuestas, debe cumplir las reglas del juego.',
                    [
                        'data' => null,
                    ]
                );
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }


    public function apostarFichaPartida($montoApuesta, $partidaId, $accionJugador, $rondaId)
    {
        try {

            $user = auth('api')->user();
            $user_id = $user->id;
            $user_saldo = User::get_saldo_user($user_id);
            $saldo = $user_saldo->saldo_sum_saldo;
            //return $monto_apuesta;
            if ($montoApuesta % 5 !== 0) {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'La apuesta debe ser un múltiplo de 5.',
                    [
                        'data' => null,
                    ]
                );
            }
            if ($saldo < $montoApuesta) {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'Saldo insuficiente, debe cargar saldo a su cuenta.',
                    [
                        'data' => null,
                    ]
                );
            }


            //verificar que ya apostaron smmal y big
            $role_sm_blind = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partidaId);
            $role_big_blind = $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partidaId);

            if ($role_sm_blind && $role_big_blind) {
                error_log('entro small y big blind');
                $big = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
                //$apuesta_mayor = ApuestaEnRonda::find_apuesta_mayor($ronda_id);
                $item_max_apuesta = Ronda::find_apuesta_mayor_ronda($partidaId);
                $apuesta_mayor = $item_max_apuesta->apuestas_en_rondas_max_monto;

                $apuesta_mayor_en_curso = 0;
                if (!$apuesta_mayor) {
                    if ($big->monto_apuesta > $apuesta_mayor) {
                        $apuesta_mayor_en_curso = $big->monto_apuesta;
                    } else if ($apuesta_mayor > $big->monto_apuesta) {
                        $apuesta_mayor_en_curso = $apuesta_mayor;
                    }
                } else {
                    $apuesta_mayor_en_curso = $big->monto_apuesta;
                }

                if (!is_null($big)) {
                    error_log("entro big");
                    error_log($accionJugador);
                    if ($accionJugador == 'igualar') {
                        if ($montoApuesta == $apuesta_mayor_en_curso) {
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = $montoApuesta;
                            $model_r->accion_jugador = $accionJugador;
                            $model_r->ronda_id = $rondaId;
                            $model_r->user_id = $user_id;
                            $model_r->save();
                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $model_r,
                                ]
                            );
                        } else {
                            return RespuestaHelper::message(
                                'error',
                                403,
                                'El monto apostado no corresponde al mínimo de apuesta.',
                                [
                                    'data' => null,
                                ]
                            );
                        }
                    } else if ($accionJugador == 'pasar') {
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = 0;
                        $model_r->accion_jugador = 'pasar';
                        $model_r->ronda_id = $rondaId;
                        $model_r->user_id = $user_id;
                        $model_r->save();
                        return RespuestaHelper::message(
                            'success',
                            200,
                            'El registro se realizó correctamente.',
                            [
                                'data' => $model_r,
                            ]
                        );
                    } else if ($accionJugador == 'subir') {
                        error_log('subir');
                        if ($montoApuesta > $apuesta_mayor_en_curso) {
                            error_log('entra a if');
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = $montoApuesta;
                            $model_r->accion_jugador = $accionJugador;
                            $model_r->ronda_id = $rondaId;
                            $model_r->user_id = $user_id;
                            $model_r->save();

                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $model_r,
                                ]
                            );
                        } else {
                            return RespuestaHelper::message(
                                'error',
                                403,
                                'El monto apostado no corresponde al mínimo de apuesta.',
                                [
                                    'data' => null,
                                ]
                            );
                        }
                    } else if ($accionJugador == 'retirarse') {
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = 0;
                        $model_r->accion_jugador = 'retirado';
                        $model_r->ronda_id = $rondaId;
                        $model_r->user_id = $user_id;
                        $model_r->save();
                        return RespuestaHelper::message(
                            'success',
                            200,
                            'El registro se realizó correctamente.',
                            [
                                'data' => $model_r,
                            ]
                        );
                    }
                }
            } else {
                return RespuestaHelper::message(
                    'error',
                    403,
                    'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego.',
                    [
                        'data' => null,
                    ]
                );
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function utilizarTimeBankJugador($partidaId)
    {
        error_log("time_bank");
        try {
            $user = auth('api')->user();
            $user_id = $user->id;
            $time_banks_restantes_jugador = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($user_id, $partidaId);
            if ($time_banks_restantes_jugador <= 0) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'No tienes time banks disponibles.',
                    [
                        'data' => null
                    ]
                );
            }
            $this->jugadoresPartidaRepository->usar_time_bank_jugador($user_id, $partidaId);
            error_log("llega aqui time bank");
            return RespuestaHelper::message(
                'success',
                200,
                'Time Bank utilizado correctamente.',
                [
                    'data' => null
                ]
            );
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    private function rebuildPozo(int $partidaId): void
    {
        try {

            error_log("Entra en rebuildPozo");
            // 1. Gather committed chips per active player so far in this hand
            $committed = ApuestaEnRonda::whereIn(
                'ronda_id',
                Ronda::where('partida_id', $partidaId)->pluck('id')
            )
                ->selectRaw('user_id, SUM(monto) as stack')
                ->groupBy('user_id')
                ->get()
                ->pluck('stack', 'user_id')
                ->toArray(); //  [userId => totalChipsCommitted]
            error_log("rebuildPozo");
            //log each commited
            error_log(json_encode($committed));
            // 2. Remove players who already folded from consideration
            $folded = JugadoresPartida::where('partida_id', $partidaId)
                ->pluck('user_id')
                ->toArray();
            //        error_log(json_encode($folded));
            //        foreach ($folded as $uid) unset($committed[$uid]);

            // 3. Sort ascending – the secret sauce for side-pot splitting
            asort($committed);                    // smallest stack first
            $uniqueLevels = array_unique($committed);

            // 4. Wipe any previous pozo for this hand – simpler & 100 % safe
            Pozo::where('partida_id', $partidaId)->delete();

            // 5. Build pozo iteratively
            $prev = 0;
            foreach ($uniqueLevels as $level) {
                $playersInPot = array_keys(array_filter($committed, fn($amt) => $amt >= $level));
                $chipsFromEach = $level - $prev;
                $potAmount     = $chipsFromEach * count($playersInPot);

                $pot = Pozo::create([
                    'partida_id' => $partidaId,
                    'amount'     => $potAmount,
                ]);

                foreach ($playersInPot as $uid) {
                    $pot->players()->attach($uid, [
                        'monto_contribuido' => $chipsFromEach,
                        'elegible'    => !in_array($uid, $folded), // folded players are not elegible
                    ]);
                }
                $prev = $level;
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }


    public function guardarApuestasJugador($valorFicha, $partidaId, $accionJugador)
    {
        try {
            error_log("guardar_apuestas_jugador");
            $user = auth('api')->user();
            $user_id = $user->id;
            $user_saldo = User::get_saldo_user($user_id);
            $saldo = $user_saldo->saldo_sum_saldo;
            $monto_apuesta = $valorFicha;


            if ($monto_apuesta % 5 !== 0) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'La apuesta debe ser un múltiplo de 5.',
                    [
                        'data' => null
                    ]
                );
            }
            if ($saldo < $monto_apuesta) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'Saldo insuficiente, debe cargar saldo a su cuenta.',
                    [
                        'data' => null
                    ]
                );
            }



            // $ronda_id= $request->ronda_id;

            //para small y big
            $role_sm_blind_user = $this->jugadoresPartidaRepository->get_is_small_blind($partidaId, $user_id);
            $role_big_blind_user = $this->jugadoresPartidaRepository->get_is_big_blind($partidaId, $user_id);

            if ($accionJugador == 'small_blind' || $accionJugador == 'big_blind') {
                $ronda = Ronda::where('partida_id', $partidaId)->first();
                if (!is_null($role_sm_blind_user)) {
                    $role_sm_blind_user->monto_apuesta = $monto_apuesta;
                    $role_sm_blind_user->update();

                    $model_r = new ApuestaEnRonda();
                    $model_r->monto = $monto_apuesta;
                    $model_r->accion_jugador = $accionJugador;
                    $model_r->ronda_id = $ronda->id;
                    $model_r->user_id = $user_id;
                    $model_r->save();

                    $ronda = $this->rondaRepository->first_ronda_partida($partidaId);
                    $ronda->estado_ronda = 'en_curso';
                    $ronda->update();

                    $this->apuestaEnRondaRepository->registrarBitacora($ronda, BaseRepository::ACCION_GUARDAR);  //bitacora

                    $this->rondaRepository->actualizarApuestasRonda($partidaId);
                    $this->actualizarBotePartida($partidaId, $monto_apuesta);
                    $this->rebuildPozo($partidaId);

                    return RespuestaHelper::message(
                        'success',
                        200,
                        'El registro se realizó correctamente.',
                        [
                            'data' => $role_sm_blind_user
                        ]
                    );
                } else if (!is_null($role_big_blind_user)) {
                    $small = $this->jugadoresPartidaRepository->first_is_small_blind($partidaId);
                    $verify = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partidaId);
                    if (!is_null($small) && $verify) {
                        $monto_sm = $small->monto_apuesta * 2;
                        if ($monto_apuesta == $monto_sm) {
                            $role_big_blind_user->monto_apuesta = $monto_apuesta;
                            $role_big_blind_user->update();

                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = $monto_apuesta;
                            $model_r->accion_jugador = $accionJugador;
                            $model_r->ronda_id = $ronda->id;
                            $model_r->user_id = $user_id;
                            $model_r->save();
                            $this->rondaRepository->actualizarApuestasRonda($partidaId);
                            $this->actualizarBotePartida($partidaId, $monto_apuesta);

                            $this->apuestaEnRondaRepository->registrarBitacora($model_r, BaseRepository::ACCION_GUARDAR);  //bitacora

                            $this->rebuildPozo($partidaId);

                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $role_big_blind_user
                                ]
                            );
                        }
                    }
                }
            }



            //end


            //verificar que ya apostaron smmal y big
            $role_sm_blind = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partidaId);
            $role_big_blind = $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partidaId);

            if ($role_sm_blind && $role_big_blind) {

                $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partidaId);
                $ids_ronda = Ronda::where('partida_id', $partidaId)->pluck('id');

                //if($ronda_en_curso->nro_ronda===1){}
                $big = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
                //$item_max_apuesta = Ronda::find_apuesta_mayor_ronda($partida_id);

                $item_max_apuesta = ApuestaEnRonda::find_apuesta_mayor_rondas($ids_ronda);
                //return $item_max_apuesta;
                $apuesta_mayor_en_curso = $item_max_apuesta->monto;


                /*
                    if(!$apuesta_mayor){
                        if($big->monto_apuesta > $apuesta_mayor){
                            $apuesta_mayor_en_curso= $big->monto_apuesta;
                        }else if($apuesta_mayor > $big->monto_apuesta){
                            $apuesta_mayor_en_curso= $apuesta_mayor;
                        }
                    }else{
                        $apuesta_mayor_en_curso= $big->monto_apuesta;
                    }
                */



                //apuestas en la ronda en curso

                if (!is_null($big)) {
                    if ($accionJugador == 'igualar') {
                        $apuesta_user = ApuestaEnRonda::find_apuestas_user($ids_ronda, $user_id);


                        // $monto_result= $monto_apuesta + $apuesta_user->monto;
                        //$apuesta_user= $this->rondaRepository->find_apuestas_ronda_user($partida_id,$user_id);
                        //return $apuesta_user;
                        error_log("apuesta user");
                        error_log($apuesta_user);
                        error_log("monto apuesta");
                        error_log($monto_apuesta);
                        if ($apuesta_user) {
                            $monto_result = $monto_apuesta + $apuesta_user->monto;
                        } else {
                            $monto_result = $monto_apuesta;
                        }
                        error_log("apuestasssss");
                        error_log($monto_result);
                        error_log($apuesta_mayor_en_curso);
                        if ($monto_result == $apuesta_mayor_en_curso) {
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = $monto_apuesta;
                            $model_r->accion_jugador = $accionJugador;
                            $model_r->ronda_id = $ronda_en_curso->id;
                            $model_r->user_id = $user_id;
                            $model_r->save();

                            $this->rondaRepository->actualizarApuestasRonda($partidaId);
                            $this->actualizarBotePartida($partidaId, $monto_apuesta);
                            $this->saldoRepository->descontarSaldoApuesta($user_id, $monto_apuesta);
                            $this->rebuildPozo($partidaId);
                            $this->avanzarTurno($partidaId);

                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $model_r
                                ]
                            );
                        } else {
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'El monto apostado no corresponde para igualar la apuesta.',
                                [
                                    'data' => null
                                ]
                            );
                        }
                    } else if ($accionJugador == 'pasar') {
                        try {
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = 0;
                            $model_r->accion_jugador = 'pasar';
                            $model_r->ronda_id = $ronda_en_curso->id;
                            $model_r->user_id = $user_id;
                            $model_r->save();
                            $this->rebuildPozo($partidaId);
                            $this->avanzarTurno($partidaId);
                            $todosHanPasado = $this->determinarSiPasar($partidaId, $ronda_en_curso->id);
                            if ($todosHanPasado) {
                                error_log($todosHanPasado);
                                error_log("llega al if");
                                $codigoMesa = $this->getCodigo($partidaId);

                                // Parse the string to get the integer after 'M'
                                list($mesaId) = sscanf($codigoMesa, "M%d");
                                EsperandoDealer::dispatch($mesaId, $partidaId, true);
                                // Now $mesaId contains the number (e.g., 7 from 'M7P6' or 12 from 'M12P6')
                                //emitir evento para pausar partida en dispositivo

                            }
                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $model_r
                                ]
                            );
                        } catch (\Throwable $th) {
                            error_log($th);
                        }
                    } else if ($accionJugador == 'subir') {
                        error_log("llega al accion subir");
                        //$apuesta_user= ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id,$user_id);
                        $apuesta_user = ApuestaEnRonda::find_apuestas_user($ids_ronda, $user_id);
                        error_log("la apuesta en ronda es: " . $apuesta_user);
                        //$apuesta_user= $this->rondaRepository->find_apuestas_ronda_user($partida_id,$user_id);
                        $monto_result = $monto_apuesta + $apuesta_user->monto;

                        error_log("el monto result es: " . $monto_result);
                        error_log("la apuesta mayor en curso es " . $apuesta_mayor_en_curso);
                        // return $monto_result;
                        if ($monto_result > $apuesta_mayor_en_curso * 2) {
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto = $monto_apuesta;
                            $model_r->accion_jugador = $accionJugador;
                            $model_r->ronda_id = $ronda_en_curso->id;
                            $model_r->user_id = $user_id;
                            $model_r->save();
                            $this->rondaRepository->actualizarApuestasRonda($partidaId);
                            $this->actualizarBotePartida($partidaId, $monto_apuesta);
                            $this->saldoRepository->descontarSaldoApuesta($user_id, $monto_apuesta);
                            error_log("Finaliza accion subir");
                            $this->rebuildPozo($partidaId);
                            $this->avanzarTurno($partidaId);
                            return RespuestaHelper::message(
                                'success',
                                200,
                                'El registro se realizó correctamente.',
                                [
                                    'data' => $model_r
                                ]
                            );
                        } else {
                            error_log("llega al else");
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'El monto apostado no corresponde al mínimo de apuesta, el monto minimo es ' . $apuesta_mayor_en_curso * 2,
                                [
                                    'data' => null
                                ]
                            );
                        }
                    } else if ($accionJugador == 'retirarse') {
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = 0;
                        $model_r->accion_jugador = 'retirado';
                        $model_r->ronda_id = $ronda_en_curso->id;
                        $model_r->user_id = $user_id;
                        $model_r->save();

                        $user_partida = $this->jugadoresPartidaRepository->first_user_retirada_del_juego($partidaId, $user_id);
                        $user_partida->update();
                        $this->rebuildPozo($partidaId);
                        $this->avanzarTurno($partidaId);
                        //emitir evento de jugador retirado
                        $codigoMesa = $this->getCodigo($partidaId);
                        // Parse the string to get the integer after 'M'
                        list($mesaId) = sscanf($codigoMesa, "M%d");
                        JugadorRetirado::dispatch($mesaId, $partidaId, $user_id);
                        //check if all but one users have retirado
                        //                        $usuarios_partida = $this->jugadoresPartidaRepository->count_jugadores_partida($partida_id);
                        $usersNoRetirados = $this->jugadoresPartidaRepository->obtenerJugadoresNoRetirado($partidaId);
                        error_log("users retirados");
                        error_log(json_encode($usersNoRetirados));
                        if (count($usersNoRetirados) == 1) {
                            $ganadorId = $usersNoRetirados[0];
                            GanadorDesignado::dispatch($mesaId, $ganadorId);
                        }
                        return RespuestaHelper::message(
                            'success',
                            200,
                            'El registro se realizó correctamente.',
                            [
                                'data' => $model_r
                            ]
                        );
                    }
                }
            } else {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego.',
                    [
                        'data' => null
                    ]
                );
            }
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    private function avanzarTurno($partidaId)
    {
        $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);

        if ($jugadorActual) {
            $jugadorActual->es_turno = false;
            $jugadorActual->update();

            // Encontrar al siguiente jugador en el orden
            $siguienteJugador = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $jugadorActual->posicion_jugador_en_silla);
            if (!$siguienteJugador) {
                $siguienteJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
            }

            // Asignar el turno al siguiente jugador
            if ($siguienteJugador) {
                $siguienteJugador->es_turno = true;
                $siguienteJugador->update();
            }
        }
    }

    private function determinarSiPasar($partidaID, $rondaId)
    {
        error_log($partidaID);
        error_log($rondaId);
        $primera_apuesta_ronda = $this->apuestaEnRondaRepository->get_primera_apuesta_ronda($rondaId);
        $turno_actual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaID);
        error_log($primera_apuesta_ronda);
        error_log($turno_actual);
        if ($turno_actual->user_id == $primera_apuesta_ronda->user_id) {
            //obtain number of users from jugadoresPartidaRepository
            $numero_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaID);
            $ultimas_acciones = $this->apuestaEnRondaRepository->get_ultimas_apuestas_en_ronda($numero_jugadores, $rondaId);
            //check if all of them have accion_jugador = pasar
            $all_pasar = true;
            foreach ($ultimas_acciones as $key => $value) {
                if ($value->accion_jugador != 'pasar') {
                    error_log("no ha pasado");
                    error_log($value);
                    $all_pasar = false;
                    break;
                }
            }
            error_log("all pasar");
            error_log($all_pasar);
            return $all_pasar;
        } else {
            return false;
        }
    }
    public function finalizarPartida($partida, $ronda)
    {
        $this->rondaRepository->finalizar_ultima_ronda($partida, $ronda);
    }

    public function obtenerTodos()
    {
        return $this->partidaRepository->obtenerTodos();
    }

    public function filtrado_partidas($modalidad, $fecha_inicio, $fecha_fin)
    {
        return $this->partidaRepository->filtrado_partidas($modalidad, $fecha_inicio, $fecha_fin);
    }
}
