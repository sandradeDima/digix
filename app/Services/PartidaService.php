<?php

namespace App\Services;

use App\Enums\Estado;
use App\Events\ActualizarJuego;
use App\Events\EmitirEvento;
use App\Events\EsperandoDealer;
use App\Events\FinalizarRonda;
use App\Events\GanadorDesignado;
use App\Events\GanadoresPorBote;
use App\Events\JugadorRetirado;
use App\Events\MatchUpdated;
use App\Events\ReiniciarPartida;
use App\Models\ApuestaEnRonda;
use App\Models\CartaPrivada;
use App\Models\Cartas;
use App\Models\JugadoresPartida;
use App\Models\Partida;
use App\Models\Pozo;
use App\Models\PozoGanador;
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
use App\Repositories\TransaccionRepository;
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
use Log;



class PartidaService extends PartidaRepository
{
    private const MODO_JUEGO_MANUAL = 'manual';
    private const MODO_JUEGO_SEMI_AUTOMATICA = 'semi_automatica';
    private const MODO_JUEGO_AUTOMATICA = 'automatica';
    private const AUTO_READY_WAIT_SECONDS = 60;

    public function __construct(
        protected Partida $partida,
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
        protected ConfiguracionService $configuracionSrv,
        protected TransaccionRepository $transaccionRepository,

    ) {
        parent::__construct($partida, $mesaRepository, $rondaRepository, $cartaService);
    }

    public function emitirMatchUpdatedPublic(int $mesaId): void
    {
        $this->emitirMatchUpdatedPorMesaId($mesaId);
    }

    public function crearPartidaConJugadores($mesa)
    {
        try {

            if (!$mesa) {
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
            Log::info('[partida][iniciar][start]', ['mesa_id' => $mesaId]);
            DB::beginTransaction();
            $mesa = $this->mesaRepository->first_key($mesaId);

            $partida = $this->obtenerPartida($mesa->id);

            if ($partida === null) {
                $partida = $this->crearPartidaConJugadores($mesa);
            }

            $partida = Partida::active()->where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ESPERANDO_INICIO->value);
                })
                ->latest()->first();

            $partida_encurso = Partida::active()->where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', Estado::ACTIVA->value) // 'en_curso'
                        ->orWhere('estado_partida', Estado::PAUSADA->value); //'en_pausa'
                })
                ->latest()->first();
            if ($partida_encurso !== null) {
                return [
                    'status' => 'success',
                    'code' => 200,
                    'icon' => 'info',
                    'message' => 'La partida ya se encuentra en curso.',
                ];
            }



            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida->id);
            if (count($jugadores) < $mesa->min_jugadores) {
                return [
                    'status' => 'error',
                    'code' => 200,
                    'icon' => 'error',
                    'message' => 'La cantidad mínima de jugadores conectados es ' . $mesa->min_jugadores,
                    'data' => '',
                ];
            }

            if ($partida) {
                $conSaldoInferior = false;
                foreach ($jugadores as $key => $item) {
                    $validate = $this->saldoRepository->verifySaldoAceptado($item->user_id, $mesa->big_blind);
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
                        'icon' => 'warning',
                        'message' => 'Existe jugador con saldo insuficiente,por favor debe cargar su saldo.',
                    ];
                }



                $this->mesaRepository->actualizar($mesa, ['estado_mesa' => Estado::ACTIVA->value]);


                $this->partidaRepository->actualizar($partida, [
                    'estado_partida' => Estado::ACTIVA->value,
                    'ready_deadline_at' => null,
                ]);

                //cartas para jugadores
                $partidaId = $partida->id;

                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];

                $cartas_repartidas = Cartas::repartirCartasAJugadores(count($jugadores));
                $manos_jugadores = $cartas_repartidas['jugadorManos'] ?? [];
                $cartas_restantes = $cartas_repartidas['cartasRestantes'] ?? collect();
                $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_restantes);

                // Repartir 2 cartas privadas por jugador.
                for ($i = 0; $i < count($manos_jugadores); $i++) {
                    $cartas = $manos_jugadores[$i];
                    $jugador = $jugadores[$i] ?? null;
                    if (!$jugador) {
                        continue;
                    }

                    foreach ($cartas as $carta) {
                        $cartaId = $carta['id'] ?? $carta->id ?? null;
                        $valor = $carta['valor'] ?? $carta->valor ?? null;
                        $palo = $carta['palo'] ?? $carta->palo ?? null;

                        if (!$cartaId) {
                            continue;
                        }

                        $partida_carta = new CartaPrivada();
                        $partida_carta->carta_id = $cartaId;
                        $partida_carta->user_id = $jugador->user_id;
                        $partida_carta->partida_id = $jugador->partida_id;
                        $partida_carta->save();

                        $cartas_preflop[] = (object) [
                            'id' => $cartaId,
                            'valor' => $valor,
                            'palo' => $palo,
                        ];
                    }
                }

                $cartas_flop = $this->cargarCartas($cartas_comunitarias['flop'] ?? []);
                $cartas_turn = $this->cargarCartas($cartas_comunitarias['turn'] ?? []);
                $cartas_river = $this->cargarCartas($cartas_comunitarias['river'] ?? []);

                $this->crearRondas($partidaId, Estado::PRE_FLOP->value, 1, []);
                $this->crearRondas($partidaId, Estado::FLOP->value, 2, $cartas_flop);
                $this->crearRondas($partidaId, Estado::TURN->value, 3, $cartas_turn);
                $this->crearRondas($partidaId, Estado::RIVER->value, 4, $cartas_river);


                $ronda = $this->rondaRepository->first_ronda_partida($partidaId);

                // Asignar roles (dealer, small blind, big blind) para la primera partida
                $this->asignarRolesPartidaInicial($jugadores);

                // Recargar jugadores después de asignar roles
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
                JugadoresPartida::where('partida_id', $partidaId)->update([
                    'listo_siguiente_partida' => false,
                ]);

                // Aplicar apuestas obligatorias de blinds
                foreach ($jugadores as $jugador) {
                    if ($this->jugadoresPartidaRepository->get_is_small_blind($partidaId, $jugador->user_id)) {
                        $this->aplicarBlind($jugador, $mesa->small_blind, 'small_blind', $ronda, $partidaId);
                    }
                    if ($this->jugadoresPartidaRepository->get_is_big_blind($partidaId, $jugador->user_id)) {
                        $this->aplicarBlind($jugador, $mesa->big_blind, 'big_blind', $ronda, $partidaId);
                    }
                }

                // Asignar primer turno. Si no hay BB configurado, usar fallback al primer jugador activo.
                $this->asignarPrimerTurno($partidaId);
                if (!$this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId)) {
                    $primerJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
                    if ($primerJugador) {
                        $this->jugadoresPartidaRepository->actualizar($primerJugador, ['es_turno' => true]);
                    }
                }
                $this->jugadoresPartidaRepository->inicializar_time_banks_partida($partidaId, $mesa->time_bank);

                //crear pozo inicial
                Log::info('[partida][iniciar][step][crear_pozo_inicial]', [
                    'mesa_id' => $mesaId,
                    'partida_id' => $partidaId,
                    'ronda_id' => $ronda?->id,
                ]);
                $this->pozoService->crearPozoInicial($partidaId, $ronda->id);


                $dato = array();
                $dato["partida"] = $partida;
                $dato["jugadores"] = $jugadores;
                // $dato["cartas_comunitarias_pre_flop"] = $cartas_preflop;
                // $dato["cartas_usadas"] = $cartasComunitarias;
                $dato["cartas_privadas"] = CartaPrivada::active()->where('partida_id', '=', $partida->id)->get();
                $dato["rondas"] = Ronda::active()->where('partida_id', '=', $partida->id)->get();

                Log::info('[partida][iniciar][step][guardar_accion]');
                $this->accionesRepository->guardar_accion($dato);

                $this->registrarBitacora($partida, "Actualizar");


                //enviar informacion inicial de partida al agente - json
                Log::info('[partida][iniciar][step][enviar_info_partida]', ['mesa_id' => $mesaId]);
                $this->enviarInformacionPartida($mesaId);

                DB::commit();
                $this->emitirMatchUpdatedPorMesaId($mesaId);
                Log::info('[partida][iniciar][success]', [
                    'mesa_id' => $mesaId,
                    'partida_id' => $partidaId,
                ]);

                return [
                    'status' => 'success',
                    'code' => 200,
                    'icon' => 'success',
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
            Log::error('[partida][iniciar][exception]', [
                'mesa_id' => $mesaId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw new Exception($e->getMessage());
        }
    }
    public function enviarInformacionPartida($mesaId)
    {
        try {
            $webhookUrl = $this->configuracionSrv->obtenerPorAtributo("codigo", "N8N_URL_JSON_INICIAL");
            $url = trim((string) ($webhookUrl->valor ?? ''));

            if ($url === '') {
                Log::warning('[partida][iniciar][webhook_inicial][missing_url]', [
                    'mesa_id' => $mesaId,
                ]);
                return;
            }

            $datos = $this->obtener_info_partida_mesa($mesaId);

            // Enviar POST request
            $response = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->asJson()
                ->post($url, $datos);

            if (!$response->successful()) {
                Log::warning('[partida][iniciar][webhook_inicial][failed]', [
                    'mesa_id' => $mesaId,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            // Compatibility phase: webhook failure must never break gameplay transaction.
            Log::warning('[partida][iniciar][webhook_inicial][error]', [
                'mesa_id' => $mesaId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function reiniciarIniciarPartida($mesaId, ?array $readyUserIds = null)
    {
        try {
            error_log("🔁 reiniciar_y_iniciar_partida()");
            error_log("Request Mesa ID: " . $mesaId);

            $mesa = $this->mesaRepository->first_key($mesaId);
            error_log("Mesa encontrada: ID={$mesa->id}, BB={$mesa->big_blind}, SB={$mesa->small_blind}");
            $readyIds = collect($readyUserIds ?? [])
                ->map(fn($id) => (int) $id)
                ->filter(fn($id) => $id > 0)
                ->unique()
                ->values();
            $usarSoloListos = $readyIds->isNotEmpty();

            DB::beginTransaction();

            // Finalize current active partida
            $partida_activa = Partida::active()->where('mesa_id', $mesa->id)
                ->whereIn('estado_partida', [
                    Estado::ACTIVA->value,
                    Estado::PAUSADA->value,
                    Estado::ESPERANDO_GANADOR->value,
                    Estado::FINALIZADA->value,
                ])
                ->latest()
                ->first();

            if ($partida_activa) {
                error_log("Finalizando partida activa: ID {$partida_activa->id}");
                $partida_activa->estado_partida = Estado::FINALIZADA->value;
                // $partida_activa->estado = Estado::FINALIZADA->value;
                $partida_activa->fecha_hora_finalizado = now();
                $partida_activa->update();
                $this->registrarBitacora($partida_activa, BaseRepository::ACCION_ACTUALIZAR); //bitacora
            }


            //validar jugadores y saldos

            if ($partida_activa) {

                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_activa->id);
                if (count($jugadores) < $mesa->min_jugadores) {
                    return [
                        'status' => 'error',
                        'code' => 200,
                        'icon' => 'error',
                        'message' => 'La cantidad mínima de jugadores conectados es ' . $mesa->min_jugadores,
                        'data' => '',
                    ];
                }

                $conSaldoInferior = false;
                foreach ($jugadores as $key => $item) {
                    $validate = $this->saldoRepository->verifySaldoAceptado($item->user_id, $mesa->big_blind);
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
                        'icon' => 'warning',
                        'message' => 'Existe jugador con saldo insuficiente,por favor debe cargar su saldo.',
                    ];
                }
            }


            // Create new partida
            $nueva_partida = new Partida();
            $nueva_partida->mesa_id = $mesa->id;
            $nueva_partida->codigo = "M";
            $nueva_partida->estado_partida = Estado::ESPERANDO_INICIO->value;
            $nueva_partida->fecha_hora_iniciado = now();
            $nueva_partida->ready_deadline_at = null;
            $nueva_partida->save();

            $nueva_partida->codigo = 'M' . $mesa->id . 'P' . $nueva_partida->id;
            $nueva_partida->save();

            error_log("Nueva partida creada: ID={$nueva_partida->id}, Código={$nueva_partida->codigo}");

            // Copy players from previous partida
            $jugadores_anteriores = collect();
            if ($partida_activa) {
                $jugadores_anteriores = JugadoresPartida::active()
                    ->where('partida_id', $partida_activa->id)
                    ->whereIn('estado_jugador', [
                        Estado::ACTIVO->value,
                        Estado::SALA_ESPERA->value,
                    ])
                    ->orderBy('posicion_jugador_en_silla', 'asc')
                    ->get();
                error_log("Copiando jugadores de la partida anterior...");


                foreach ($jugadores_anteriores as $jugador) {
                    error_log(" - Replicando jugador: user_id={$jugador->user_id}");
                    $estadoNuevo = Estado::ACTIVO->value;
                    // if ($usarSoloListos) {
                    //     $estadoNuevo = $readyIds->contains((int) $jugador->user_id)
                    //         ? Estado::ACTIVO->value
                    //         : Estado::SALA_ESPERA->value;
                    // } elseif ((string) $jugador->estado_jugador === Estado::SALA_ESPERA->value) {
                    //     $estadoNuevo = Estado::SALA_ESPERA->value;
                    // }

                    $nuevo_jugador = $jugador->replicate();
                    $nuevo_jugador->partida_id = $nueva_partida->id;
                    $nuevo_jugador->monto_apuesta = 0;
                    $nuevo_jugador->estado_jugador = $estadoNuevo;
                    $nuevo_jugador->es_turno = false;
                    $nuevo_jugador->es_ganador = false;
                    $nuevo_jugador->listo_siguiente_partida = false;
                    $nuevo_jugador->cronometro_activo = false;
                    $nuevo_jugador->save();

                    $this->jugadoresPartidaRepository->finalizarJugadorPartida($jugador);
                }



            }

            // Check player balances comentar
            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($nueva_partida->id);
            if ($jugadores->count() < (int) ($mesa->min_jugadores ?? 2)) {
                DB::rollBack();
                return [
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'No hay suficientes jugadores listos para iniciar la nueva partida.',
                    'data' => [
                        'jugadores_listos' => $jugadores->count(),
                        'min_jugadores' => (int) ($mesa->min_jugadores ?? 2),
                    ],
                ];
            }
            $this->rotarRolesParaNuevaPartida($jugadores, $jugadores_anteriores);
            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($nueva_partida->id);
            // foreach ($jugadores as $jugador) {
            //     $hasSaldo = $this->saldoRepository->verifySaldoAceptado($jugador->user_id, $mesa->big_blind);
            //     error_log(" - user_id={$jugador->user_id} -> " . ($hasSaldo ? "✅ OK" : "❌ Insuficiente"));
            //     if (!$hasSaldo) {
            //         throw new \Exception('Jugador ' . $jugador->user_id . ' no tiene saldo suficiente');
            //     }
            // }

            //end comentario

            // Start the new partida
            $nueva_partida->estado_partida = Estado::ACTIVA->value;// 'en_curso';
            $nueva_partida->ready_deadline_at = null;
            $nueva_partida->update();

            error_log("Partida actualizada a 'en_curso'");

            $cartas_repartidas = Cartas::repartirCartasAJugadores(count($jugadores));
            $manos_jugadores = $cartas_repartidas['jugadorManos'] ?? [];
            $cartas_restantes = $cartas_repartidas['cartasRestantes'] ?? collect();
            $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_restantes);

            $cartas_preflop = [];
            $cartas_flop = [];
            $cartas_turn = [];
            $cartas_river = [];

            for ($i = 0; $i < count($manos_jugadores); $i++) {
                $cartas = $manos_jugadores[$i];
                $jugador = $jugadores[$i] ?? null;
                if (!$jugador) {
                    continue;
                }

                foreach ($cartas as $carta) {
                    $cartaId = $carta['id'] ?? $carta->id ?? null;
                    $valor = $carta['valor'] ?? $carta->valor ?? null;
                    $palo = $carta['palo'] ?? $carta->palo ?? null;

                    if (!$cartaId) {
                        continue;
                    }

                    $partida_carta = new CartaPrivada();
                    $partida_carta->carta_id = $cartaId;
                    $partida_carta->user_id = $jugador->user_id;
                    $partida_carta->partida_id = $nueva_partida->id;
                    $partida_carta->save();

                    $cartas_preflop[] = (object) [
                        'id' => $cartaId,
                        'valor' => $valor,
                        'palo' => $palo,
                    ];
                }
            }

            $cartas_flop = $this->cargarCartas($cartas_comunitarias['flop'] ?? []);
            $cartas_turn = $this->cargarCartas($cartas_comunitarias['turn'] ?? []);
            $cartas_river = $this->cargarCartas($cartas_comunitarias['river'] ?? []);

            $this->crearRondas($nueva_partida->id, Estado::PRE_FLOP->value, 1, []);
            $this->crearRondas($nueva_partida->id, Estado::FLOP->value, 2, $cartas_flop);
            $this->crearRondas($nueva_partida->id, Estado::TURN->value, 3, $cartas_turn);
            $this->crearRondas($nueva_partida->id, Estado::RIVER->value, 4, $cartas_river);

            $ronda = $this->rondaRepository->first_ronda_partida($nueva_partida->id);
            foreach ($jugadores as $jugador) {
                if ($this->jugadoresPartidaRepository->get_is_small_blind($nueva_partida->id, $jugador->user_id)) {
                    $this->aplicarBlind($jugador, $mesa->small_blind, 'small_blind', $ronda, $nueva_partida->id);
                }

                if ($this->jugadoresPartidaRepository->get_is_big_blind($nueva_partida->id, $jugador->user_id)) {
                    $this->aplicarBlind($jugador, $mesa->big_blind, 'big_blind', $ronda, $nueva_partida->id);
                }
            }

            // Initialize game state
            $this->asignarPrimerTurno($nueva_partida->id);
            if (!$this->jugadoresPartidaRepository->jugadorTurnoActual($nueva_partida->id)) {
                $primerJugador = $this->jugadoresPartidaRepository->getPrimerJugador($nueva_partida->id);
                if ($primerJugador) {
                    $this->jugadoresPartidaRepository->actualizar($primerJugador, ['es_turno' => true]);
                }
            }
            // Preserve pre-bought extra time banks (if any), while ensuring each
            // player starts with at least mesa.time_bank and never exceeds mesa.max_time_bank.
            $baseTimeBank = (int) ($mesa->time_bank ?? 0);
            $maxTimeBank = (int) ($mesa->max_time_bank ?? 0);
            if ($maxTimeBank <= 0) {
                $maxTimeBank = max($baseTimeBank, 0);
            }
            foreach ($jugadores as $jugador) {
                $copiado = (int) ($jugador->time_banks_restantes_jugador ?? 0);
                $normalizado = max($baseTimeBank, $copiado);
                if ($maxTimeBank > 0) {
                    $normalizado = min($normalizado, $maxTimeBank);
                }
                $this->jugadoresPartidaRepository->actualizar($jugador, [
                    'time_banks_restantes_jugador' => $normalizado,
                ]);
            }

            //  $this->pozoService->crearPozoInicial($partidaId, $ronda->id);
            $this->pozoService->crearPozoInicial($nueva_partida->id, $ronda->id);
            error_log("Primer turno asignado y time banks inicializados");


            $this->registrarBitacora($nueva_partida, BaseRepository::ACCION_GUARDAR); //bitacora



            DB::commit();

            JugadorRetirado::dispatch($mesa->id, $nueva_partida->id, "-1");
            ReiniciarPartida::dispatch($mesa->id);
            $this->emitir_evento_get_partida_mesa($mesa->codigo);
            $this->emitirMatchUpdatedPorMesaId($mesa->id);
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
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function rotarRolesParaNuevaPartida($jugadoresNuevos, $jugadoresAnteriores): void
    {
        $jugadoresOrdenados = collect($jugadoresNuevos)
            ->sortBy(function ($jugador) {
                return (int) ($jugador->posicion_jugador_en_silla ?? 0);
            })
            ->values();

        $cantidadJugadores = $jugadoresOrdenados->count();
        if ($cantidadJugadores === 0) {
            return;
        }

        $dealerAnterior = collect($jugadoresAnteriores)->first(function ($jugador) {
            return (bool) ($jugador->is_dealer ?? false);
        });

        $dealerIndex = 0;
        if ($dealerAnterior) {
            $indiceDealerAnterior = $jugadoresOrdenados->search(function ($jugador) use ($dealerAnterior) {
                return (int) ($jugador->user_id ?? 0) === (int) ($dealerAnterior->user_id ?? 0);
            });
            if ($indiceDealerAnterior !== false) {
                $dealerIndex = ($indiceDealerAnterior + 1) % $cantidadJugadores;
            }
        }

        if ($cantidadJugadores === 1) {
            $smallBlindIndex = $dealerIndex;
            $bigBlindIndex = $dealerIndex;
        } elseif ($cantidadJugadores === 2) {
            $smallBlindIndex = $dealerIndex;
            $bigBlindIndex = ($dealerIndex + 1) % $cantidadJugadores;
        } else {
            $smallBlindIndex = ($dealerIndex + 1) % $cantidadJugadores;
            $bigBlindIndex = ($dealerIndex + 2) % $cantidadJugadores;
        }

        foreach ($jugadoresOrdenados as $index => $jugador) {
            $this->jugadoresPartidaRepository->actualizar($jugador, [
                'is_dealer' => $index === $dealerIndex,
                'is_small_blind' => $index === $smallBlindIndex,
                'is_big_blind' => $index === $bigBlindIndex,
                'es_turno' => false,
                'monto_apuesta' => 0,
            ]);
        }

        Log::info('[partida][reiniciar][roles_rotados]', [
            'partida_id' => $jugadoresOrdenados->first()->partida_id ?? null,
            'dealer_user_id' => $jugadoresOrdenados[$dealerIndex]->user_id ?? null,
            'small_blind_user_id' => $jugadoresOrdenados[$smallBlindIndex]->user_id ?? null,
            'big_blind_user_id' => $jugadoresOrdenados[$bigBlindIndex]->user_id ?? null,
        ]);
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
                $estado = $partida->estado_partida === Estado::ACTIVA->value ? Estado::PAUSADA->value : Estado::ACTIVA->value;
                $this->actualizar($partida, ['estado_partida' => $estado]);



                // $this->emitir_evento($mesaId, 'actualizar_partida', $partida);
                // $this->emitir_evento($mesaId, 'pausar_partida', $partida);

                DB::commit();
                $this->emitirMatchUpdatedPorMesaId($mesaId);
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => $estado === Estado::PAUSADA->value ? 'Partida pausada.' : 'Partida reanudada.',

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
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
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
                $this->emitirMatchUpdatedPorMesaId($mesaId);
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
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }



    public function listarCartasComunitarias($partidaId, $nroRonda, $mesaId, $estadoFinal)
    {
        try {
            Log::info('[admin][cartas_comunitarias][start]', [
                'partida_id' => (int) $partidaId,
                'mesa_id' => (int) $mesaId,
                'nro_ronda' => (int) $nroRonda,
                'estado_final' => (bool) $estadoFinal,
            ]);
            DB::beginTransaction();
            error_log("Es te es el numero de ronda que llega aqui: " . $nroRonda);
            $partida_ronda = $this->get_partida_ronda_cartas($partidaId, $nroRonda);

            $ronda_eje = $this->rondaRepository->get_ronda_ejecutado($partidaId, $nroRonda);
            if ($estadoFinal) {

                $this->finalizarRonda($partidaId, $nroRonda);
                FinalizarRonda::dispatch($mesaId);

                $isRiverRound = (int) $nroRonda === 4;
                if ($isRiverRound) {
                    // Manual fallback for river must enter showdown confirmation state.
                    Partida::where('id', $partidaId)->update([
                        'estado_partida' => Estado::ESPERANDO_GANADOR->value,
                        'ready_deadline_at' => null,
                        'updated_at' => now(),
                    ]);
                    JugadoresPartida::where('partida_id', $partidaId)
                        ->where('estado_jugador', Estado::ACTIVO->value)
                        ->update(['es_turno' => false]);
                }

                // $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
                $this->registrarBitacora($partida_ronda, BaseRepository::ACCION_ACTUALIZAR);  //bitacora

                DB::commit();

                if ($isRiverRound) {
                    try {
                        // Persist auto-detected winners without paying yet.
                        $this->determinarGanadoresPartida((int) $partidaId, (int) $mesaId, true, false);
                        $this->emitirGanadoresPorBoteEvento((int) $mesaId, (int) $partidaId, 'esperando_confirmacion');
                    } catch (\Throwable $th) {
                        Log::warning('[admin][cartas_comunitarias][river_showdown_prepare_fail]', [
                            'partida_id' => (int) $partidaId,
                            'mesa_id' => (int) $mesaId,
                            'nro_ronda' => (int) $nroRonda,
                            'error' => $th->getMessage(),
                        ]);
                    }
                }

                $this->emitirMatchUpdatedPorMesaId($mesaId);
                Log::info('[admin][cartas_comunitarias][finalizada]', [
                    'partida_id' => (int) $partidaId,
                    'mesa_id' => (int) $mesaId,
                    'nro_ronda' => (int) $nroRonda,
                    'ronda_nombre' => $ronda_eje->nombre ?? null,
                    'estado_partida' => $isRiverRound
                        ? Estado::ESPERANDO_GANADOR->value
                        : null,
                ]);
                return [
                    'status' => 'success',
                    'code' => 200,
                    'message' => $isRiverRound
                        ? 'Ronda river finalizada. Esperando decision de ganador.'
                        : 'Los datos para la ronda ' . $ronda_eje->nombre . ' fue finalizado',
                    'ronda' => null,
                ];
            }

            if ($ronda_eje->estado_ronda === Estado::FINALIZADA->value || $ronda_eje->estado_ronda === Estado::EN_CURSO->value) {
                Log::warning('[admin][cartas_comunitarias][skip_ya_consultada]', [
                    'partida_id' => (int) $partidaId,
                    'mesa_id' => (int) $mesaId,
                    'nro_ronda' => (int) $nroRonda,
                    'estado_ronda' => $ronda_eje->estado_ronda ?? null,
                ]);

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

                    $this->actualizarRonda($ronda->id, Estado::PENDIENTE->value);
                    $comunitarias = null;
                    if ($key == 1) {
                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);

                    }
                    if ($key == 2) {
                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);
                    }
                    if ($key == 3) {

                        $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nroRonda);


                    }

                    if (!isset($resultado[$key])) {
                        $resultado = (object) [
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
            $this->resetTurnForNewStreet((int) $partidaId);
            Partida::where('id', (int) $partidaId)->update([
                'estado_partida' => Estado::ACTIVA->value,
                'ready_deadline_at' => null,
                'updated_at' => now(),
            ]);
            $this->rondaRepository->registrarBitacora($ronda_eje, BaseRepository::ACCION_ACTUALIZAR);  //bitacora
            DB::commit();

            // Remove the 'id' variable from all cards and store it into a new variable
            error_log("llega a cartasSinmId");
            $cartasSinId = [];
            foreach ($resultado->cartas_comunitarias as $carta) {
                $filteredCarta = (array) $carta;
                unset($filteredCarta['id']);
                $cartasSinId[] = (object) $filteredCarta;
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
            $this->emitirMatchUpdatedPorMesaId($mesaId);
            Log::info('[admin][cartas_comunitarias][ok]', [
                'partida_id' => (int) $partidaId,
                'mesa_id' => (int) $mesaId,
                'nro_ronda' => (int) $nroRonda,
                'cartas_emitidas' => count($cartasSinId),
            ]);




            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
                'ronda' => $resultado,
            ];
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('[admin][cartas_comunitarias][exception]', [
                'partida_id' => (int) $partidaId,
                'mesa_id' => (int) $mesaId,
                'nro_ronda' => (int) $nroRonda,
                'estado_final' => (bool) $estadoFinal,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw new \Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }



    public function listarCartasComunitariasFinalizadas($partidaId)
    {
        try {
            Log::info('[admin][cartas_comunitarias_finalizadas][start]', [
                'partida_id' => (int) $partidaId,
            ]);

            $cartas_comunitarias = $this->rondaService->obtenerCartasComunitariasUnificado($partidaId);
            $totalCartas = collect($cartas_comunitarias)->count();

            Log::info('[admin][cartas_comunitarias_finalizadas][ok]', [
                'partida_id' => (int) $partidaId,
                'total_cartas' => $totalCartas,
            ]);

            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
                'cartas_comunitarias' => $cartas_comunitarias
            ];
        } catch (\Throwable $th) {
            Log::error('[admin][cartas_comunitarias_finalizadas][exception]', [
                'partida_id' => (int) $partidaId,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            throw new \Exception($th->getMessage(), (int) $th->getCode());
        }
    }


    public function listarBotesPartida($partidaId)
    {
        $partida_id = $partidaId;

        $winnerDetailsByPot = PozoGanador::active()->with([
            'user:id,name,username,profile_photo_path',
            'cartas_finales.carta:id,valor,palo',
        ])
            ->whereHas('pozo', function ($q) use ($partida_id) {
                $q->where('partida_id', $partida_id);
            })
            ->get()
            ->groupBy('pozo_id')
            ->map(function ($group) {
                $group = collect($group)
                    ->sortByDesc('id')
                    ->groupBy('user_id')
                    ->map(function ($userGroup) {
                        return collect($userGroup)
                            ->sortByDesc(function ($winner) {
                                return ((int) ($winner->monto ?? 0) * 100)
                                    + $winner->cartas_finales->count();
                            })
                            ->first();
                    })
                    ->values();

                return $group->map(function ($winner) {
                    return [
                        'user_id' => (int) $winner->user_id,
                        'name' => (string) ($winner->user->name ?? ''),
                        'username' => (string) ($winner->user->username ?? ''),
                        'profile_photo_path' => (string) ($winner->user->profile_photo_path ?? ''),
                        'monto_ganado' => (int) ($winner->monto ?? 0),
                        'jugada' => (string) ($winner->jugada ?? ''),
                        'cartas_finales' => $winner->cartas_finales->map(function ($cf) {
                            return [
                                'valor' => $cf->carta->valor ?? null,
                                'palo' => $cf->carta->palo ?? null,
                            ];
                        })->filter(function ($carta) {
                            return !is_null($carta['valor']) && !is_null($carta['palo']);
                        })->values()->all(),
                    ];
                })->values()->all();
            })
            ->toArray();

        $pozo = DB::table('pozo as p')
            ->selectRaw("
            p.id            AS pozo_id,
            p.ronda_id,
            COALESCE(SUM(pp.monto_contribuido), p.monto, 0) AS monto,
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
                $row->ganador = $row->ganador ? json_decode($row->ganador, true) : null;
                return $row;
            });

        $pozo = $pozo->map(function ($row) use ($winnerDetailsByPot) {
            $row->winner_details = $winnerDetailsByPot[$row->pozo_id] ?? [];
            return $row;
        });

        return $pozo;
    }

    public function determinarGanadorBote($partidaId, $potId)
    {
        $partidaId = (int) $partidaId;
        $potId = (int) $potId;

        if ($partidaId <= 0 || $potId <= 0) {
            Log::warning('[showdown][determinar_ganador_bote][invalid_ids]', [
                'partida_id' => $partidaId,
                'pot_id' => $potId,
            ]);
            throw new \Exception('El identificador de partida o bote no es válido.');
        }

        $pozoExiste = Pozo::where('id', $potId)
            ->where('partida_id', $partidaId)
            ->exists();
        if (!$pozoExiste) {
            Log::warning('[showdown][determinar_ganador_bote][pot_not_found]', [
                'partida_id' => $partidaId,
                'pot_id' => $potId,
            ]);
            throw new \Exception('El bote no existe para la partida actual.');
        }

        // Use unified community-card source (legacy column rondas.cartas_comunitarias no longer exists).
        $cartasComunitarias = $this->rondaService->obtenerCartasComunitariasUnificado($partidaId);
        $cartas_comunitarias = collect($cartasComunitarias)
            ->map(function ($carta) {
                $valor = $carta->valor ?? $carta['valor'] ?? null;
                $palo = $carta->palo ?? $carta['palo'] ?? null;
                return (object) [
                    'valor' => $valor,
                    'palo' => $palo,
                ];
            })
            ->filter(function ($carta) {
                return !is_null($carta->valor) && !is_null($carta->palo);
            })
            ->values()
            ->all();

        Log::info('[showdown][determinar_ganador_bote][community_cards_loaded]', [
            'partida_id' => (int) $partidaId,
            'pot_id' => (int) $potId,
            'community_cards_count' => count($cartas_comunitarias),
        ]);

        if (count($cartas_comunitarias) === 0) {
            Log::warning('[showdown][determinar_ganador_bote][no_community_cards]', [
                'partida_id' => (int) $partidaId,
                'pot_id' => (int) $potId,
            ]);
            throw new \Exception('No hay cartas comunitarias disponibles para determinar el ganador del bote.');
        }
        //obtener cartas de cada jugador en el bote
        $cartaPrivadaTable = (new CartaPrivada())->getTable();
        $cartas_jugadores = DB::table('pozo as p')
            ->join('pozo_jugador      as pp', 'pp.pozo_id', '=', 'p.id')
            ->join($cartaPrivadaTable . ' as cj', function ($j) {
                // same player AND same hand/partida
                $j->on('cj.user_id', '=', 'pp.user_id')
                    ->on('cj.partida_id', '=', 'p.partida_id');
            })
            ->join('cartas          as c', 'c.id', '=', 'cj.carta_id')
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
        Log::info('[showdown][determinar_ganador_bote][players_cards_loaded]', [
            'partida_id' => (int) $partidaId,
            'pot_id' => (int) $potId,
            'players_count' => $cartas_jugadores->count(),
        ]);
        $normalize = fn($c) => is_array($c)
            ? $c
            : ['valor' => $c->valor, 'palo' => $c->palo];   // drop the id

        $community = array_map($normalize, $cartas_comunitarias);

        $players = $cartas_jugadores
            ->map(fn($row) => [
                'user_id' => $row->user_id,
                'cartas' => $row->cartas,
            ])
            ->toArray();
        Log::info('[showdown][determinar_ganador_bote][evaluating]', [
            'partida_id' => (int) $partidaId,
            'pot_id' => (int) $potId,
            'community_cards_count' => count($community),
            'players_count' => count($players),
        ]);
        $winner = PokerHandEvaluator::getWinner($community, $players);
        Log::info('[showdown][determinar_ganador_bote][ok]', [
            'partida_id' => (int) $partidaId,
            'pot_id' => (int) $potId,
            'winner_id' => (int) ($winner['winner_id'] ?? 0),
            'hand_name' => $winner['winning_hand_name'] ?? null,
        ]);
        return [
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
            'winner' => $winner
        ];
    }

    public function determinarGanadoresPartida(
        int $partidaId,
        int $mesaId,
        bool $suppressEmit = false,
        bool $creditWinners = true
    ) {
        try {
            DB::beginTransaction();

            $pozos = $this->obtenerPozos($partidaId);
            $ganadoresPayload = [];

            foreach ($pozos as $pozo) {
                $potId = (int) ($pozo['pot_id'] ?? $pozo->pot_id ?? 0);
                if ($potId <= 0) {
                    continue;
                }

                $resultadoGanador = $this->determinarGanadorBote($partidaId, $potId);
                $winner = $resultadoGanador['winner'] ?? null;
                if (!is_array($winner)) {
                    continue;
                }

                // Compatibility phase: use existing deterministic primary winner output.
                $winnerId = (int) ($winner['winner_id'] ?? 0);
                if ($winnerId <= 0) {
                    continue;
                }

                $montoPozo = (int) ($pozo['monto'] ?? $pozo->monto ?? 0);
                $jugada = (string) ($winner['winning_hand_name'] ?? '');
                $cartasFinales = collect($winner['winning_hand'] ?? [])
                    ->map(function ($carta) {
                        $valor = $carta['valor'] ?? $carta->valor ?? null;
                        $palo = $carta['palo'] ?? $carta->palo ?? null;
                        return (object) [
                            'valor' => $valor,
                            'palo' => $palo,
                        ];
                    })
                    ->filter(function ($carta) {
                        return !is_null($carta->valor) && !is_null($carta->palo);
                    })
                    ->values()
                    ->all();

                $ganadoresPayload[] = (object) [
                    'pot_id' => $potId,
                    'user_id' => $winnerId,
                    'monto_ganado' => $montoPozo,
                    'jugada' => $jugada,
                    'cartas_finales' => $cartasFinales,
                ];

                // Keep pozo.ganador_id aligned with persisted winner summary for compatibility.
                // DB::table('pozo')
                //     ->where('id', $potId)
                //     ->where('partida_id', $partidaId)
                //     ->update([
                //         'ganador_id' => $winnerId,
                //         'estado_pozo' => Estado::CERRADO->value,
                //         'updated_at' => now(),
                //     ]);
            }

            if (!empty($ganadoresPayload)) {
                $this->actualizarInformacionPozoGanadores($ganadoresPayload, $partidaId);

                if ($creditWinners) {
                    // Credit chips to each winner's saldo
                    foreach ($ganadoresPayload as $ganador) {
                        $this->saldoRepository->agregarSaldoApuestaPartida(
                            $ganador->user_id,
                            $ganador->monto_ganado
                        );
                    }
                }
            }

            DB::commit();
            if (!$suppressEmit) {
                $this->emitirMatchUpdatedPorMesaId($mesaId);
            }

            return [
                'status' => 'success',
                'code' => 200,
                'message' => 'Ganadores determinados y persistidos correctamente.',
                'winners' => $this->obtenerGanadores($partidaId),
            ];
        } catch (\Throwable $th) {
            DB::rollBack();
            throw new \Exception($th->getMessage(), (int) $th->getCode());
        }
    }

    public function asignarGanadorBoteManual(
        int $partidaId,
        int $potId,
        int $userId,
        int $mesaId,
        ?string $jugada = null,
        array $cartasFinales = [],
        bool $replaceExisting = false,
        ?int $montoGanado = null
    ) {
        try {
            Log::info('[showdown][asignar_ganador_bote_manual][start]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'user_id' => $userId,
                'replace_existing' => $replaceExisting,
                'cartas_finales_count' => count($cartasFinales),
                'monto_ganado' => $montoGanado,
            ]);
            DB::beginTransaction();

            $pozo = Pozo::where('id', $potId)
                ->where('partida_id', $partidaId)
                ->first();
            if (!$pozo) {
                DB::rollBack();
                Log::warning('[showdown][asignar_ganador_bote_manual][pozo_no_encontrado]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                ]);
                return RespuestaHelper::message('error', 200, 'El bote no existe para esta partida.', ['data' => null]);
            }

            $jugador = $this->jugadoresPartidaRepository->first_jugador_partida($partidaId, $userId);
            if (!$jugador) {
                DB::rollBack();
                Log::warning('[showdown][asignar_ganador_bote_manual][jugador_no_pertenece]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                    'user_id' => $userId,
                ]);
                return RespuestaHelper::message('error', 200, 'El jugador no pertenece a esta partida.', ['data' => null]);
            }

            if ($replaceExisting) {
                $idsPrevios = $this->pozoGanadorRepository
                    ->listarPorAtributos([["pozo_id", "=", $potId]])
                    ->pluck('id')
                    ->toArray();
                if (!empty($idsPrevios)) {
                    $this->pozoService->eliminarPozoGanador($idsPrevios);
                }
            }

            $montoPozoContribuciones = $this->obtenerMontoPozoDesdeContribuciones((int) $potId);
            $monto = !is_null($montoGanado)
                ? max(0, (int) $montoGanado)
                : ($montoPozoContribuciones > 0 ? $montoPozoContribuciones : (int) ($pozo->monto ?? 0));
            $jugadaValue = trim((string) ($jugada ?? ''));
            if ($jugadaValue === '') {
                $jugadaValue = 'asignado_manual';
            }

            $pozoGanador = $this->pozoGanadorRepository->obtenerPorAtributos([
                ["pozo_id", "=", $potId],
                ["user_id", "=", $userId],
            ]);

            if ($pozoGanador) {
                $this->pozoGanadorRepository->actualizar($pozoGanador, [
                    'monto' => $monto,
                    'jugada' => $jugadaValue,
                ]);
            } else {
                $pozoGanador = $this->pozoGanadorRepository->crear([
                    'pozo_id' => $potId,
                    'user_id' => $userId,
                    'monto' => $monto,
                    'jugada' => $jugadaValue,
                ]);
            }

            if (!empty($cartasFinales)) {
                $cartasMapeadas = collect($cartasFinales)->map(function ($carta) {
                    $valor = $carta['valor'] ?? $carta->valor ?? null;
                    $palo = $carta['palo'] ?? $carta->palo ?? null;
                    return (object) [
                        'valor' => $valor,
                        'palo' => $palo,
                    ];
                })->filter(function ($carta) {
                    return !is_null($carta->valor) && !is_null($carta->palo);
                })->values()->all();

                $this->actualizarInformacionCartasFinales($cartasMapeadas, $pozoGanador->id);
            }

            DB::table('pozo')
                ->where('id', $potId)
                ->where('partida_id', $partidaId)
                ->update([
                    'ganador_id' => $userId,
                    'estado_pozo' => Estado::CERRADO->value,
                    'updated_at' => now(),
                ]);

            $this->syncWinnerFlagsFromPozoGanador($partidaId);

            DB::commit();

            // Notify devices about the winner for this pot
            GanadorDesignado::dispatch($mesaId, $userId);
            $this->emitirGanadoresPorBoteEvento($mesaId, $partidaId, 'actualizado_manual');
            $this->emitirMatchUpdatedPorMesaId($mesaId);
            Log::info('[showdown][asignar_ganador_bote_manual][ok]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'user_id' => $userId,
                'monto_ganado' => $monto,
                'pozo_monto_columna' => (int) ($pozo->monto ?? 0),
                'pozo_monto_contribuciones' => $montoPozoContribuciones,
            ]);

            return RespuestaHelper::message('success', 200, 'Ganador del bote asignado correctamente.', [
                'data' => [
                    'pot_id' => $potId,
                    'user_id' => $userId,
                    'monto_ganado' => $monto,
                    'jugada' => $jugadaValue,
                ]
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('[showdown][asignar_ganador_bote_manual][exception]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'user_id' => $userId,
                'replace_existing' => $replaceExisting,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            throw new \Exception($th->getMessage(), (int) $th->getCode());
        }
    }

    public function asignarEmpateBoteManual(
        int $partidaId,
        int $potId,
        array $userIds,
        int $mesaId,
        ?string $jugada = null,
        bool $replaceExisting = true
    ) {
        try {
            $selectedUserIds = collect($userIds)
                ->map(fn($id) => (int) $id)
                ->filter(fn($id) => $id > 0)
                ->unique()
                ->values();

            Log::info('[showdown][asignar_empate_bote_manual][start]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'user_ids' => $selectedUserIds->all(),
                'replace_existing' => $replaceExisting,
            ]);

            if ($selectedUserIds->count() < 2) {
                Log::warning('[showdown][asignar_empate_bote_manual][seleccion_insuficiente]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                    'user_ids' => $selectedUserIds->all(),
                ]);
                return RespuestaHelper::message('error', 200, 'Debes seleccionar al menos 2 jugadores para asignar empate.', ['data' => null]);
            }

            DB::beginTransaction();

            $pozo = Pozo::where('id', $potId)
                ->where('partida_id', $partidaId)
                ->first();
            if (!$pozo) {
                DB::rollBack();
                Log::warning('[showdown][asignar_empate_bote_manual][pozo_no_encontrado]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                ]);
                return RespuestaHelper::message('error', 200, 'El bote no existe para esta partida.', ['data' => null]);
            }

            $elegiblesPozo = $this->obtenerUserIdsElegiblesPozo((int) $potId);
            if ($elegiblesPozo->isEmpty()) {
                DB::rollBack();
                Log::warning('[showdown][asignar_empate_bote_manual][sin_elegibles]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                ]);
                return RespuestaHelper::message('error', 200, 'No hay jugadores elegibles en este bote.', ['data' => null]);
            }

            $idsInvalidos = $selectedUserIds->diff($elegiblesPozo)->values();
            if ($idsInvalidos->isNotEmpty()) {
                DB::rollBack();
                Log::warning('[showdown][asignar_empate_bote_manual][jugadores_no_elegibles]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                    'seleccionados' => $selectedUserIds->all(),
                    'elegibles' => $elegiblesPozo->all(),
                    'invalidos' => $idsInvalidos->all(),
                ]);
                return RespuestaHelper::message('error', 200, 'La selección contiene jugadores no elegibles para este bote.', [
                    'data' => [
                        'invalid_user_ids' => $idsInvalidos->all(),
                    ]
                ]);
            }

            if ($replaceExisting) {
                $idsPrevios = $this->pozoGanadorRepository
                    ->listarPorAtributos([["pozo_id", "=", $potId]])
                    ->pluck('id')
                    ->toArray();
                if (!empty($idsPrevios)) {
                    $this->pozoService->eliminarPozoGanador($idsPrevios);
                }
            }

            $montoPozoContribuciones = $this->obtenerMontoPozoDesdeContribuciones((int) $potId);
            $montoPozo = $montoPozoContribuciones > 0
                ? $montoPozoContribuciones
                : (int) ($pozo->monto ?? 0);

            $winnerIds = $replaceExisting
                ? $selectedUserIds->values()
                : $this->pozoGanadorRepository
                    ->listarPorAtributos([["pozo_id", "=", $potId]])
                    ->pluck('user_id')
                    ->map(fn($id) => (int) $id)
                    ->filter(fn($id) => $id > 0)
                    ->merge($selectedUserIds)
                    ->unique()
                    ->values();

            if ($winnerIds->count() < 2) {
                DB::rollBack();
                Log::warning('[showdown][asignar_empate_bote_manual][ganadores_insuficientes_post_merge]', [
                    'partida_id' => $partidaId,
                    'pot_id' => $potId,
                    'winner_ids' => $winnerIds->all(),
                    'replace_existing' => $replaceExisting,
                ]);
                return RespuestaHelper::message('error', 200, 'Debes mantener al menos 2 ganadores para empate.', ['data' => null]);
            }

            $distribucion = $this->calcularDistribucionEmpatePorUsuario($montoPozo, $winnerIds);
            $jugadaValue = trim((string) ($jugada ?? ''));
            if ($jugadaValue === '') {
                $jugadaValue = 'empate_manual';
            }

            foreach ($winnerIds as $winnerId) {
                $montoAsignado = (int) ($distribucion[(int) $winnerId] ?? 0);
                $pozoGanador = $this->pozoGanadorRepository->obtenerPorAtributos([
                    ["pozo_id", "=", $potId],
                    ["user_id", "=", (int) $winnerId],
                ]);

                if ($pozoGanador) {
                    $this->pozoGanadorRepository->actualizar($pozoGanador, [
                        'monto' => $montoAsignado,
                        'jugada' => $jugadaValue,
                    ]);
                } else {
                    $this->pozoGanadorRepository->crear([
                        'pozo_id' => $potId,
                        'user_id' => (int) $winnerId,
                        'monto' => $montoAsignado,
                        'jugada' => $jugadaValue,
                    ]);
                }
            }

            $ganadorReferencia = (int) ($winnerIds->first() ?? 0);
            DB::table('pozo')
                ->where('id', $potId)
                ->where('partida_id', $partidaId)
                ->update([
                    'ganador_id' => $ganadorReferencia > 0 ? $ganadorReferencia : null,
                    'estado_pozo' => Estado::CERRADO->value,
                    'updated_at' => now(),
                ]);

            $this->syncWinnerFlagsFromPozoGanador($partidaId);
            DB::commit();

            foreach ($winnerIds as $winnerId) {
                GanadorDesignado::dispatch($mesaId, (int) $winnerId);
            }
            $this->emitirGanadoresPorBoteEvento($mesaId, $partidaId, 'empate_manual');
            $this->emitirMatchUpdatedPorMesaId($mesaId);

            Log::info('[showdown][asignar_empate_bote_manual][ok]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'winner_ids' => $winnerIds->all(),
                'monto_pozo' => $montoPozo,
                'distribucion' => $distribucion,
                'replace_existing' => $replaceExisting,
            ]);

            $ganadoresResponse = $winnerIds->map(function ($winnerId) use ($potId, $distribucion, $jugadaValue) {
                $winnerId = (int) $winnerId;
                return [
                    'pot_id' => (int) $potId,
                    'user_id' => $winnerId,
                    'monto_ganado' => (int) ($distribucion[$winnerId] ?? 0),
                    'jugada' => $jugadaValue,
                ];
            })->values()->all();

            return RespuestaHelper::message('success', 200, 'Empate del bote asignado correctamente.', [
                'data' => [
                    'pot_id' => (int) $potId,
                    'ganadores' => $ganadoresResponse,
                ]
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('[showdown][asignar_empate_bote_manual][exception]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'pot_id' => $potId,
                'user_ids' => $userIds,
                'replace_existing' => $replaceExisting,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            throw new \Exception($th->getMessage(), (int) $th->getCode());
        }
    }

    public function repartirSaldosGanadoresPartida(int $partidaId, int $mesaId)
    {
        try {
            Log::info('[showdown][confirmar_ganadores][start]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
            ]);
            $partida = Partida::find($partidaId);
            if (!$partida) {
                Log::warning('[showdown][confirmar_ganadores][partida_no_encontrada]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                ]);
                return RespuestaHelper::message('error', 200, 'La partida no existe.', ['data' => null]);
            }

            if ($partida->estado_partida === Estado::FINALIZADA->value) {
                Log::warning('[showdown][confirmar_ganadores][partida_ya_finalizada]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                ]);
                return RespuestaHelper::message('error', 200, 'La partida ya fue finalizada.', ['data' => null]);
            }

            if ($partida->estado_partida !== Estado::ESPERANDO_GANADOR->value) {
                Log::warning('[showdown][confirmar_ganadores][estado_invalido]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                    'estado_partida' => $partida->estado_partida,
                ]);
                return RespuestaHelper::message('error', 200, 'La partida no está esperando confirmación de ganadores.', ['data' => null]);
            }

            DB::beginTransaction();

            $ganadoresRaw = PozoGanador::active()->with('pozo')
                ->whereHas('pozo', function ($q) use ($partidaId) {
                    $q->where('partida_id', $partidaId);
                })
                ->get();

            if ($ganadoresRaw->isEmpty()) {
                DB::rollBack();
                Log::warning('[showdown][confirmar_ganadores][sin_ganadores]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                ]);
                return RespuestaHelper::message('error', 200, 'No hay ganadores por bote para repartir saldos.', ['data' => null]);
            }

            $ganadores = $this->normalizarGanadoresActivosPorPozoYUsuario($ganadoresRaw, $partidaId);
            if ($ganadores->isEmpty()) {
                DB::rollBack();
                Log::warning('[showdown][confirmar_ganadores][sin_ganadores_normalizados]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                    'raw_count' => $ganadoresRaw->count(),
                ]);
                return RespuestaHelper::message('error', 200, 'No hay ganadores válidos para repartir saldos.', ['data' => null]);
            }

            $this->normalizarMontosGanadoresPorPozo($ganadores, $partidaId);

            foreach ($ganadores as $ganador) {
                $monto = (int) ($ganador->monto ?? 0);
                if ($monto > 0) {
                    $this->saldoRepository->agregarSaldoApuestaPartida((int) $ganador->user_id, $monto);
                }
            }

            Partida::where('id', $partidaId)->update([
                'estado_partida' => Estado::FINALIZADA->value,
                'fecha_hora_finalizado' => now(),
                'updated_at' => now(),
            ]);

            Ronda::where('partida_id', $partidaId)
                ->where('estado_ronda', '!=', Estado::FINALIZADA->value)
                ->update([
                    'estado_ronda' => Estado::FINALIZADA->value,
                    'updated_at' => now(),
                ]);

            JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->update(['es_turno' => false]);

            DB::commit();

            $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
            if ($modoJuego === self::MODO_JUEGO_AUTOMATICA) {
                $this->iniciarEsperaSiguientePartidaAutomatica($partidaId, $mesaId);
            }

            // Notify devices about each winner so they show the winner message.
            $emittedWinnerIds = [];
            foreach ($ganadores as $ganador) {
                $winnerId = (int) $ganador->user_id;
                if ($winnerId > 0 && !in_array($winnerId, $emittedWinnerIds)) {
                    GanadorDesignado::dispatch($mesaId, $winnerId);
                    $emittedWinnerIds[] = $winnerId;
                }
            }

            $this->emitirGanadoresPorBoteEvento($mesaId, $partidaId, 'confirmados');
            $this->emitirMatchUpdatedPorMesaId($mesaId);
            Log::info('[showdown][confirmar_ganadores][ok]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'ganadores_count' => $ganadores->count(),
                'ganadores_raw_count' => $ganadoresRaw->count(),
            ]);

            return RespuestaHelper::message('success', 200, 'Saldos repartidos correctamente por bote.', [
                'data' => [
                    'partida_id' => $partidaId,
                    'ganadores' => $this->obtenerGanadores($partidaId),
                ]
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('[showdown][confirmar_ganadores][exception]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            throw new \Exception($th->getMessage(), (int) $th->getCode());
        }
    }


    private function obtenerMontoPozoDesdeContribuciones(int $potId): int
    {
        if ($potId <= 0) {
            return 0;
        }
        return (int) DB::table('pozo_jugador')
            ->where('pozo_id', $potId)
            ->sum('monto_contribuido');
    }

    private function obtenerUserIdsElegiblesPozo(int $potId)
    {
        return DB::table('pozo_jugador')
            ->where('pozo_id', $potId)
            ->where('elegible', 1)
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values();
    }

    private function calcularDistribucionEmpatePorUsuario(int $montoPozo, $winnerIds): array
    {
        $winnerIds = collect($winnerIds)
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->values();

        $count = $winnerIds->count();
        if ($count <= 0 || $montoPozo <= 0) {
            return $winnerIds
                ->mapWithKeys(fn($id) => [(int) $id => 0])
                ->all();
        }

        $base = intdiv($montoPozo, $count);
        $resto = $montoPozo - ($base * $count);
        $distribucion = [];

        foreach ($winnerIds->values() as $index => $winnerId) {
            $winnerId = (int) $winnerId;
            $distribucion[$winnerId] = $base + ($index === 0 ? $resto : 0);
        }

        return $distribucion;
    }

    private function normalizarGanadoresActivosPorPozoYUsuario($ganadoresRaw, int $partidaId)
    {
        $ganadoresRaw = collect($ganadoresRaw);
        if ($ganadoresRaw->isEmpty()) {
            return collect();
        }

        $idsDuplicados = collect();
        $ganadores = $ganadoresRaw
            ->sortByDesc('id')
            ->groupBy(function ($ganador) {
                return (int) $ganador->pozo_id . '-' . (int) $ganador->user_id;
            })
            ->map(function ($group) use (&$idsDuplicados) {
                $idsDuplicados = $idsDuplicados->merge(
                    collect($group)->sortByDesc('id')->skip(1)->pluck('id')->values()
                );
                return collect($group)->sortByDesc('id')->first();
            })
            ->values();

        $idsDuplicados = $idsDuplicados
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values();

        if ($idsDuplicados->isNotEmpty()) {
            Log::warning('[showdown][confirmar_ganadores][ganadores_duplicados_activos]', [
                'partida_id' => $partidaId,
                'duplicados_ids' => $idsDuplicados->all(),
                'raw_count' => $ganadoresRaw->count(),
                'normalized_count' => $ganadores->count(),
            ]);
            $this->pozoService->eliminarPozoGanador($idsDuplicados->all());
        }

        return $ganadores->values();
    }

    private function normalizarMontosGanadoresPorPozo($ganadores, int $partidaId): void
    {
        $ganadores = collect($ganadores);
        $porPozo = $ganadores->groupBy('pozo_id');

        foreach ($porPozo as $potId => $ganadoresPozo) {
            $potId = (int) $potId;
            if ($potId <= 0) {
                continue;
            }

            $montoPozo = $this->obtenerMontoPozoDesdeContribuciones($potId);
            if ($montoPozo <= 0) {
                $pozo = Pozo::find($potId);
                $montoPozo = (int) ($pozo->monto ?? 0);
            }
            if ($montoPozo <= 0) {
                continue;
            }

            $count = collect($ganadoresPozo)->count();
            if ($count <= 0) {
                continue;
            }

            $montos = collect($ganadoresPozo)
                ->map(fn($ganador) => max(0, (int) ($ganador->monto ?? 0)));
            $totalMontos = (int) $montos->sum();
            $allPositive = $montos->every(fn($monto) => $monto > 0);

            // Keep current values only when they already match the pot total.
            if ($allPositive && $totalMontos === $montoPozo) {
                continue;
            }

            $base = intdiv($montoPozo, $count);
            $resto = $montoPozo - ($base * $count);

            foreach (collect($ganadoresPozo)->values() as $index => $ganadorPozo) {
                $montoAsignado = $base + ($index === 0 ? $resto : 0);
                $this->pozoGanadorRepository->actualizar($ganadorPozo, [
                    'monto' => $montoAsignado,
                ]);
                $ganadorPozo->monto = $montoAsignado;
            }

            Log::info('[showdown][confirmar_ganadores][montos_normalizados]', [
                'partida_id' => $partidaId,
                'pot_id' => $potId,
                'monto_pozo' => $montoPozo,
                'ganadores_count' => $count,
                'monto_base' => $base,
                'resto' => $resto,
                'total_montos_antes' => $totalMontos,
                'all_positive_antes' => $allPositive,
            ]);
        }
    }


    private function crearRondas($partida_id, $name_ronda, $nro_ronda, $cartas_comunitarias)
    {

        $ronda = new Ronda();
        $ronda->nombre = $name_ronda;
        $ronda->nro_ronda = $nro_ronda;

        if ($nro_ronda === 1) {
            $ronda->estado_ronda = Estado::EN_CURSO->value; // 'pendiente';
        }

        if ($nro_ronda > 1) {
            $ronda->estado_ronda = Estado::PENDIENTE->value; // 'pendiente';
        }


        $ronda->partida_id = $partida_id;

        $this->rondaService->save($ronda);

        //solo para prueba de cargtas comunitarias
        $this->cargarCartasComunitarias($ronda->id, $cartas_comunitarias);


    }
    private function cargarCartasComunitarias($rondaId, $cartas_comunitarias)
    {

        foreach ($cartas_comunitarias as $carta) {
            $valor = [
                'carta_id' => $carta->id,
                'ronda_id' => $rondaId,
            ];
            $this->cartaComunitariaRepository->guardarTodo($valor);
        }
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

    private function asignarRolesPartidaInicial($jugadores): void
    {
        $jugadoresOrdenados = collect($jugadores)
            ->sortBy(function ($jugador) {
                return (int) ($jugador->posicion_jugador_en_silla ?? 0);
            })
            ->values();

        $cantidadJugadores = $jugadoresOrdenados->count();
        if ($cantidadJugadores === 0) {
            return;
        }

        $dealerIndex = 0;

        if ($cantidadJugadores === 1) {
            $smallBlindIndex = $dealerIndex;
            $bigBlindIndex = $dealerIndex;
        } elseif ($cantidadJugadores === 2) {
            $smallBlindIndex = $dealerIndex;
            $bigBlindIndex = ($dealerIndex + 1) % $cantidadJugadores;
        } else {
            $smallBlindIndex = ($dealerIndex + 1) % $cantidadJugadores;
            $bigBlindIndex = ($dealerIndex + 2) % $cantidadJugadores;
        }

        foreach ($jugadoresOrdenados as $index => $jugador) {
            $this->jugadoresPartidaRepository->actualizar($jugador, [
                'is_dealer' => $index === $dealerIndex,
                'is_small_blind' => $index === $smallBlindIndex,
                'is_big_blind' => $index === $bigBlindIndex,
            ]);
        }

        Log::info('[partida][iniciar][roles_asignados]', [
            'partida_id' => $jugadoresOrdenados->first()->partida_id ?? null,
            'dealer_user_id' => $jugadoresOrdenados[$dealerIndex]->user_id ?? null,
            'small_blind_user_id' => $jugadoresOrdenados[$smallBlindIndex]->user_id ?? null,
            'big_blind_user_id' => $jugadoresOrdenados[$bigBlindIndex]->user_id ?? null,
        ]);
    }

    private function asignarPrimerTurno($partidaId)
    {
        // Obtener al jugador que tiene el Big Blind
        $jugadorBigBlind = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
        if ($jugadorBigBlind) {
            $siguienteJugador = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $jugadorBigBlind->posicion_jugador_en_silla);
            if (!$siguienteJugador) {
                $siguienteJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
            }

            if ($siguienteJugador) {
                $this->jugadoresPartidaRepository->actualizar($siguienteJugador, ['es_turno' => true]);
            }
        }
    }
    private function asignarTurno($partidaId)
    {
        $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);
        if (!$jugadorActual) {
            return;
        }

        $terminalPlayerIds = $this->obtenerJugadoresTerminales($partidaId);
        $siguienteJugador = null;
        $posicionActual = (int) $jugadorActual->posicion_jugador_en_silla;

        $totalJugadoresActivos = JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->count();

        $intentos = 0;
        $posAux = $posicionActual;

        while ($intentos < $totalJugadoresActivos) {
            $candidato = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $posAux);
            if (!$candidato) {
                $candidato = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
            }

            if (!$candidato || $candidato->id === $jugadorActual->id) {
                break;
            }

            if (!in_array((int)$candidato->user_id, $terminalPlayerIds)) {
                $siguienteJugador = $candidato;
                break;
            }

            $posAux = (int) $candidato->posicion_jugador_en_silla;
            $intentos++;
        }

        if ($siguienteJugador) {
            // Clear current turn and set next
            JugadoresPartida::where('partida_id', $partidaId)->update(['es_turno' => false]);
            $this->jugadoresPartidaRepository->actualizarTurnoJugador($siguienteJugador);
        }
    }
    private function retrocederTurno($partidaId)
    {
        $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);

        if (!$jugadorActual) {
            return;
        }

        $posicionActual = $jugadorActual->posicion_jugador_en_silla;
        $jugadorPrevio = $this->jugadoresPartidaRepository->jugadorAnterior($partidaId, $posicionActual);

        if (!$jugadorPrevio) {
            $jugadorPrevio = $this->jugadoresPartidaRepository->getUltimoJugadorDeLaMesa($partidaId);
        }

        if ($jugadorPrevio) {
            $this->jugadoresPartidaRepository->actualizarTurnoJugador($jugadorPrevio);
            $this->jugadoresPartidaRepository->quitarTurnoJugador($jugadorActual);
        }
    }
    public function cargarCartas($cartas)
    {
        $carta_ronda = [];
        foreach ($cartas as $key => $carta) {
            $id = $carta['id'];
            $valor = $carta['valor'];
            $palo = $carta['palo'];
            array_push($carta_ronda, (object) ['id' => $id, 'valor' => $valor, 'palo' => $palo]);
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


    private function actualizarRonda($rondaId, $estado)
    {
        $itemR = Ronda::find($rondaId);
        $itemR->estado_ronda = $estado === Estado::PENDIENTE->value
            ? Estado::EN_CURSO->value
            : Estado::FINALIZADA->value;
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

    public function actualizarApuestaJugador($datos)
    {
        try {
            DB::beginTransaction();

            $jugadorId = $datos['jugador_id'];
            $nombreRonda = $datos['nombre_ronda'];
            $accionJugador = $datos['accion_jugador'];
            $montoApuesta = $datos['monto_apuesta'];

            $jugador = $this->jugadoresPartidaRepository->obtenerPorAtributos(
                [
                    ["user_id", "=", $jugadorId]
                ]
            );

            $ronda = $this->rondaRepository->obtenerPorAtributos(
                [
                    ['nombre', "=", $nombreRonda],
                    ['partida_id', "=", $jugador->partida_id],
                ]
            );

            $apuesta = $this->apuestaEnRondaRepository->obtenerPorAtributos([
                ["ronda_id", "=", $ronda->id],
                ["user_id", "=", $jugadorId],
            ]);


            $saldoModel = $this->saldoRepository->obtenerPorAtributo("user_id", $jugadorId);

            if (!$apuesta) {
                $this->apuestaEnRondaRepository->crear([
                    'ronda_id' => $ronda->id,
                    'user_id' => $jugadorId,
                    'monto' => $montoApuesta,
                    'accion_jugador' => $accionJugador ?? Estado::APOSTAR->value,
                ]);

                // descontar saldo
                $saldoModel = $this->saldoRepository->obtenerPorAtributo("user_id", $jugadorId);


                if ($saldoModel) {

                    $saldoModel->decrement('saldo', $montoApuesta);

                    $this->transaccionRepository->guardarTodo([
                        'user_id' => $jugadorId,
                        'monto' => $montoApuesta,
                        'tipo_transaccion' => Estado::SALIDA->value,
                        'fecha_transaccion' => now(),
                    ]);
                }
            }

            DB::commit();
            $this->emitirMatchUpdatedPorPartidaId($jugador->partida_id ?? null);
            return RespuestaHelper::message(
                'success',
                200,
                'Datos recuperado exitosamente!.',
                [
                    'jugador' => $jugador,
                    'saldo' => $saldoModel,
                ]
            );
        } catch (\Throwable $th) {
            DB::rollBack();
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

                    $valor = [
                        'monto_total_bote' => $datos->mesa->bote_total,
                        'estado_partida' => $datos->partida->estado_partida,
                        'fecha_hora_finalizado' => $datos->partida->estado_partida == Estado::FINALIZADA->value ? now() : null,
                    ];

                    //actualizar partida
                    $this->partidaRepository->actualizar($partida, $valor);

                    //actualizar ronda
                    $rondaActual = $this->rondaRepository->actualizar_estado($datos->partida->id, $datos->mesa->ronda_actual);

                    // actualizar cartas comunitarias
                    $this->procesarCartasComunitarias($datos->partida->cartas_comunitarias, $partida->id);


                    // actualizar jugadores
                    $this->actualizarInformacionJugadores($datos->partida->jugadores, $partida->id, $rondaActual->id);


                    // actualizar pozos
                    if (isset($datos->partida->pozos)) {
                        $this->actualizarInformacionPozos($datos->partida->id, $datos->partida->pozos);
                    }

                    // actualizar ganadores
                    if (isset($datos->partida->ganadores)) {
                        $this->actualizarInformacionPozoGanadores($datos->partida->ganadores, $datos->partida->id);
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
            $this->emitirMatchUpdatedPorMesaId($mesaId ?? null);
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

    public function procesarCartasComunitarias($cartasComunitarias, $partidaId)
    {
        // actualizar cartas comunitarias
        if (isset($cartasComunitarias)) {
            $this->actualizarInformacionCartasComunitarias(
                $cartasComunitarias->flop,
                'flop',
                $partidaId
            );
            $this->actualizarInformacionCartasComunitarias(
                $cartasComunitarias->turn,
                'turn',
                $partidaId
            );

            $this->actualizarInformacionCartasComunitarias(
                $cartasComunitarias->river,
                'river',
                $partidaId
            );
        }
    }
    private function actualizarInformacionJugadores($jugadores, $partidaId, $ronda_id)
    {
        DB::transaction(function () use ($jugadores, $partidaId, $ronda_id) {

            foreach ($jugadores as $jugadorData) {

                $jugador = (object) $jugadorData;

                $jugadorModel = $this->usuarioRepository->obtenerPorId($jugador->id);

                if (!$jugadorModel) {
                    throw new \Exception("El Id del jugador no es válido.");
                }

                // actualizar datos usuario
                $this->usuarioRepository->actualizar($jugadorModel, [
                    'name' => $jugador->name,
                    'username' => $jugador->username,
                    'email' => $jugador->email,
                    'profile_photo_path' => $jugador->avatar,
                ]);

                // actualizar jugador en partida
                $jugadorPartidaModel = $this->jugadoresPartidaRepository->obtenerPorAtributos([
                    ["user_id", "=", $jugador->id],
                    ["partida_id", "=", $partidaId],
                    ["estado_jugador", "=", Estado::ACTIVO->value],
                ]);

                if ($jugadorPartidaModel) {

                    $this->jugadoresPartidaRepository->actualizar($jugadorPartidaModel, [
                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_jugador_en_silla' => $jugador->posicion_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'monto_apuesta' => $jugador->apuesta_partida,
                        'es_turno' => $jugador->es_turno,
                        'time_banks_restantes_jugadores' => $jugador->time_banks_restantes,
                    ]);
                }

                // procesar apuesta en ronda
                if ($jugador->apuesta_ronda > 0) {

                    $apuesta = $this->apuestaEnRondaRepository->obtenerPorAtributos([
                        ["ronda_id", "=", $ronda_id],
                        ["user_id", "=", $jugador->id],
                    ]);

                    if (!$apuesta) {
                        $this->apuestaEnRondaRepository->crear([
                            'ronda_id' => $ronda_id,
                            'user_id' => $jugador->id,
                            'monto' => $jugador->apuesta_ronda,
                            'accion_jugador' => $jugador?->accion_jugador ?? Estado::APOSTAR->value,
                        ]);

                        // descontar saldo
                        $saldoModel = $this->saldoRepository->obtenerPorAtributo("user_id", $jugador->id);

                        if ($saldoModel) {

                            $saldoModel->decrement('saldo', $jugador->apuesta_ronda);

                            // registrar transacción
                            $this->transaccionRepository->guardarTodo([
                                'user_id' => $jugador->id,
                                'monto' => $jugador->apuesta_ronda,
                                'tipo_transaccion' => Estado::SALIDA->value,
                                'fecha_transaccion' => now(),
                            ]);
                        }
                    }
                }

                // actualizar cartas privadas
                $this->actualizarInformacionCartasPrivadas(
                    $jugador->cartas_privadas,
                    $partidaId,
                    $jugador->id
                );
            }
        });
    }
    private function actualizarInformacionCartasPrivadas($cartasPrivadas, $partidaId, $userId)
    {
        DB::transaction(function () use ($cartasPrivadas, $partidaId, $userId) {

            $cartasActuales = $this->cartaPrivadaRepository->listarPorAtributos([
                ["partida_id", "=", $partidaId],
                ["user_id", "=", $userId]
            ]);

            $idsEnBD = $cartasActuales->pluck('carta_id')->toArray();
            $idsNuevos = [];

            foreach ($cartasPrivadas as $datosCarta) {

                $cartaMaestra = $this->cartasRepository->obtenerPorAtributos([
                    ["valor", "=", $datosCarta->valor],
                    ["palo", "=", $datosCarta->palo],
                ]);

                if (!$cartaMaestra) {
                    continue;
                }

                $idsNuevos[] = $cartaMaestra->id;
            }

            // Insertar nuevas
            $paraInsertar = array_diff($idsNuevos, $idsEnBD);

            foreach ($paraInsertar as $cartaId) {
                $this->cartaPrivadaRepository->crear([
                    'partida_id' => $partidaId,
                    'user_id' => $userId,
                    'carta_id' => $cartaId,
                ]);
            }

            // Eliminar sobrantes
            $paraEliminar = array_diff($idsEnBD, $idsNuevos);

            foreach ($paraEliminar as $cartaId) {
                $this->cartaPrivadaRepository->eliminarPorAtributos([
                    ["partida_id", "=", $partidaId],
                    ["user_id", "=", $userId],
                    ["carta_id", "=", $cartaId],
                ]);
            }

        });
    }
    private function actualizarInformacionCartasComunitarias($cartas, $rondaNombre, $partidaId)
    {

        $ronda = $this->rondaRepository->obtenerPorAtributos([
            ["nombre", "=", $rondaNombre],
            ["partida_id", "=", $partidaId],
        ]);

        if (!$cartas || !$ronda) {
            return;
        }

        $cartasActuales = $this->cartaComunitariaRepository->listarPorAtributos([
            ["ronda_id", "=", $ronda->id],
        ]);

        $idsEnBD = collect($cartasActuales)->pluck('carta_id')->toArray();
        $idsNuevos = [];

        foreach ($cartas as $datosCarta) {

            $cartaMaestra = $this->cartasRepository->obtenerPorAtributos([
                ["valor", "=", $datosCarta->valor],
                ["palo", "=", $datosCarta->palo],
            ]);

            if (!$cartaMaestra) {
                continue;
            }

            $idsNuevos[] = $cartaMaestra->id;
        }

        $paraInsertar = array_diff($idsNuevos, $idsEnBD);

        foreach ($paraInsertar as $cartaId) {
            $this->cartaComunitariaRepository->crear([
                'ronda_id' => $ronda->id,
                'carta_id' => $cartaId,
            ]);
        }

        $paraEliminar = array_diff($idsEnBD, $idsNuevos);

        foreach ($paraEliminar as $cartaId) {
            $this->cartaComunitariaRepository->eliminarPorAtributos([
                ["ronda_id", "=", $ronda->id],
                ["carta_id", "=", $cartaId],
            ]);
        }
    }

    private function actualizarInformacionPozos($partidaId, $datos)
    {
        foreach ($datos as $dato) {
            $pozo = $this->pozoRepository->obtenerPorAtributos([
                ["id", "=", $dato->pot_id],
                ["partida_id", "=", $partidaId],
            ]);
            // main pot,side pot,all-in
            $valor = [
                'tipo' => $dato->tipo,
                'monto' => $dato->monto,
                'estado_pozo' => $dato->estado,
                'partida_id' => $partidaId,
            ];

            if ($pozo) {
                $this->pozoRepository->actualizar($pozo, $valor);
            } else {
                $pozo = $this->pozoRepository->crear($valor);
            }

            // if (isset($dato->pot_id) && $dato->pot_id > 0) {
            //     $pozo = $this->pozoRepository->obtenerPorAtributos([
            //         ["id", "=", $dato->pot_id],
            //     ]);
            //     if ($pozo) {
            //         $this->pozoRepository->actualizar($pozo, $valor);
            //     } else {
            //         throw new \Exception("El Id del pozo no es válido.");
            //     }
            // } else {
            //     $pozo = $this->pozoRepository->crear($valor);
            // }
            $this->actualizarInformacionJugadorElegible($dato->jugadores_elegibles, $pozo->id);
        }
    }

    private function actualizarInformacionJugadorElegible($datos, $pozo_id)
    {
        foreach ($datos as $dato) {

            $registro = $this->pozoJugadorRepository->obtenerPorAtributos([
                ["pozo_id", "=", $pozo_id],
                ["user_id", "=", $dato->user_id],
            ]);

            if ($registro) {
                $this->pozoJugadorRepository->actualizar($registro, [
                    'monto_contribuido' => $dato->monto_contribuido,
                ]);

            } else {

                $this->pozoJugadorRepository->guardarTodo([
                    'user_id' => $dato->user_id,
                    'monto_contribuido' => $dato->monto_contribuido,
                    'pozo_id' => $pozo_id,
                ]);

            }
        }
    }

    private function actualizarInformacionPozoGanadores($pozosGanadores, $partidaId)
    {
        $pozosGanadores = collect($pozosGanadores);
        if ($pozosGanadores->isEmpty()) {
            return;
        }

        $pozosGanadores = $pozosGanadores
            ->map(function ($pozoGanador) {
                return (object) [
                    'pot_id' => (int) ($pozoGanador->pot_id ?? 0),
                    'user_id' => (int) ($pozoGanador->user_id ?? 0),
                    'monto_ganado' => (int) ($pozoGanador->monto_ganado ?? 0),
                    'jugada' => (string) ($pozoGanador->jugada ?? ''),
                    'cartas_finales' => collect($pozoGanador->cartas_finales ?? [])->values()->all(),
                ];
            })
            ->filter(function ($pozoGanador) {
                return $pozoGanador->pot_id > 0 && $pozoGanador->user_id > 0;
            })
            ->groupBy(function ($pozoGanador) {
                return $pozoGanador->pot_id . '-' . $pozoGanador->user_id;
            })
            ->map(function ($group) {
                return collect($group)->sortByDesc(function ($pozoGanador) {
                    return ((int) $pozoGanador->monto_ganado * 100)
                        + count((array) ($pozoGanador->cartas_finales ?? []));
                })->first();
            })
            ->values();

        $potIds = $pozosGanadores
            ->pluck('pot_id')
            ->map(fn($potId) => (int) $potId)
            ->filter(fn($potId) => $potId > 0)
            ->unique()
            ->values();

        foreach ($potIds as $potId) {
            $idsPrevios = $this->pozoGanadorRepository
                ->listarPorAtributos([["pozo_id", "=", $potId]])
                ->pluck('id')
                ->toArray();

            if (!empty($idsPrevios)) {
                $this->pozoService->eliminarPozoGanador($idsPrevios);
            }
        }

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

            $valor = [
                'pozo_id' => $pozoGanador->pot_id,
                'user_id' => $pozoGanador->user_id,
                'monto' => $pozoGanador->monto_ganado,
                'jugada' => $pozoGanador->jugada,
            ];
            $pozoGanadorExiste = $this->pozoGanadorRepository->crear($valor);
            $this->jugadoresPartidaRepository->asignarOQuitarGanador(
                $partidaId,
                $pozoGanadorExiste->user_id,
                Estado::ASIGNAR->value
            );

            $this->actualizarInformacionCartasFinales($pozoGanador->cartas_finales, $pozoGanadorExiste->id);
        }

        $this->syncWinnerFlagsFromPozoGanador($partidaId);
    }

    private function syncWinnerFlagsFromPozoGanador(int $partidaId): void
    {
        JugadoresPartida::where('partida_id', $partidaId)
            ->update(['es_ganador' => false]);

        $winnerIds = PozoGanador::active()
            ->whereHas('pozo', function ($q) use ($partidaId) {
                $q->where('partida_id', $partidaId);
            })
            ->pluck('user_id')
            ->unique()
            ->toArray();

        if (!empty($winnerIds)) {
            JugadoresPartida::where('partida_id', $partidaId)
                ->whereIn('user_id', $winnerIds)
                ->update(['es_ganador' => true]);
        }
    }

    private function actualizarInformacionAccionesPermitidas($rondaId, $userId, $accionesPermitidas)
    {
        if ($userId === null || $userId === "") {
            return;
        }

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

        $registrosExistentes = $this->cartaFinalRepository->listarPorAtributos([
            ["pozo_ganador_id", "=", $pozo_ganador_id],
        ]);

        $idsEnBD = $registrosExistentes->pluck('carta_id')->toArray();
        $idsNuevos = [];

        foreach ($cartas as $datosCarta) {
            $cartaMaestra = $this->cartasRepository->obtenerPorAtributos([
                ["valor", "=", $datosCarta->valor],
                ["palo", "=", $datosCarta->palo],
            ]);
            if (!$cartaMaestra) {
                continue;
            }

            $idsNuevos[] = $cartaMaestra->id;
        }
        $paraInsertar = array_diff($idsNuevos, $idsEnBD);

        foreach ($paraInsertar as $cartaId) {
            $this->cartaFinalRepository->crear([
                'pozo_ganador_id' => $pozo_ganador_id,
                'carta_id' => $cartaId,
            ]);
        }

        // Cartas que se deben eliminar
        $paraEliminar = array_diff($idsEnBD, $idsNuevos);

        foreach ($paraEliminar as $cartaId) {
            $this->cartaFinalRepository->eliminarPorAtributos([
                ["pozo_ganador_id", "=", $pozo_ganador_id],
                ["carta_id", "=", $cartaId],
            ]);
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

                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id, $user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id, $user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if (!$verify_jugador) {
                    $this->crearJugadorPartidaSalaEspera($partida->id, $mesa->id, $user->id);
                    $this->emitirMatchUpdatedPorMesaId($mesa->id);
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
            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {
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
            Log::info('Evento recibido en el controlador:', [
                'canal' => $canalId,
                'nombre' => $eventoNombre,
                'datos' => $eventoDatos
            ]);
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

                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id, $user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id, $user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if (!$verify_jugador) {
                    $this->crearJugadorPartidaSalaEspera($partida->id, $mesa->id, $user->id);
                    $this->emitirMatchUpdatedPorMesaId($mesa->id);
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

            if ($partida->estado_partida != Estado::ESPERANDO_INICIO->value) {

                if (!is_null($ronda_en_curso)) {
                    $cartas_cumunitarias = $this->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);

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


            //si la cantidad de jugadores es mayor a 2, cambia a estado de la mesa a "Lista"
            if (count($jugadores) > 1) {
                $mesa->estado_mesa = 'lista';
                $mesa->update();
            }

            error_log("This is a console message llego antes.\n");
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
    public function obtenerCartasComunitariasHastaRondaActualOFinalizada($partidaId)
    {
        return $this->rondaService->obtenerCartasComunitariasHastaRondaActualOFinalizada($partidaId);
    }
    public function obtenerPozos($partidaId)
    {
        return $this->pozoService->obtenerPozos($partidaId);
    }
    public function obtenerBoteTotal($pozos)
    {
        return $this->pozoService->obtenerBoteTotal($pozos);
    }

    public function obtenerGanadores($partidaId)
    {
        return $this->pozoService->obtenerGanadores($partidaId);
    }
    public function obtenerTurnoActual($partidaId)
    {
        return $this->rondaService->obtenerTurnoRondaActiva($partidaId);
    }

    /**
     * Canonical helper to fetch the full current mesa/partida snapshot.
     * Reuses existing snapshot assembly logic without changing payload shape.
     */
    public function obtenerSnapshotActualMesa($mesaId)
    {
        return $this->obtener_info_partida_mesa($mesaId);
    }

    private function emitirMatchUpdatedPorMesaId($mesaId)
    {
        if (!$mesaId) {
            return;
        }

        try {
            $snapshot = $this->obtenerSnapshotActualMesa($mesaId);
            // TODO(compat-rollout): temporary logging to validate unified match_updated from legacy flows.
            Log::info('[compat-rollout][legacy][snapshot][ok]', [
                'mesa_id' => $mesaId,
                'snapshot_keys' => array_keys((array) $snapshot),
            ]);
            MatchUpdated::dispatch($mesaId, $snapshot);
            // TODO(compat-rollout): temporary logging to validate unified match_updated from legacy flows.
            Log::info('[compat-rollout][legacy][match_updated][emitted]', [
                'mesa_id' => $mesaId,
            ]);
            $this->emitirSnapshotAutomatizacionN8n((int) $mesaId, $snapshot);
        } catch (Throwable $th) {
            Log::warning('[compat-rollout][legacy][match_updated][fail]', [
                'mesa_id' => $mesaId,
                'error' => $th->getMessage(),
            ]);
        }
    }

    private function emitirMatchUpdatedPorPartidaId($partidaId)
    {
        if (!$partidaId) {
            return;
        }

        try {
            $mesaId = Partida::where('id', $partidaId)->value('mesa_id');
            if ($mesaId) {
                $this->emitirMatchUpdatedPorMesaId($mesaId);
            }
        } catch (Throwable $th) {
            // TODO(compat-rollout): temporary logging to trace partida->mesa lookup failures.
            Log::warning('[compat-rollout][legacy][match_updated][resolve_mesa_fail]', [
                'partida_id' => $partidaId,
                'error' => $th->getMessage(),
            ]);
        }
    }

    private function emitirGanadoresPorBoteEvento(int $mesaId, int $partidaId, string $estado): void
    {
        if ($mesaId <= 0 || $partidaId <= 0) {
            return;
        }

        try {
            $ganadores = $this->obtenerGanadores($partidaId);
            GanadoresPorBote::dispatch($mesaId, $partidaId, $estado, $ganadores);
            Log::info('[partida][ganadores_por_bote][emitted]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'estado' => $estado,
                'ganadores_count' => collect($ganadores)->count(),
            ]);
        } catch (Throwable $th) {
            Log::warning('[partida][ganadores_por_bote][emit_fail]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'estado' => $estado,
                'error' => $th->getMessage(),
            ]);
        }
    }

    private function emitirSnapshotAutomatizacionN8n(int $mesaId, $snapshot): void
    {
        $enabled = filter_var(config('services.n8n_agent.enabled', false), FILTER_VALIDATE_BOOLEAN);
        $webhook = trim((string) config('services.n8n_agent.webhook', ''));
        if (!$enabled || $webhook === '') {
            return;
        }

        $snapshotMesaId = (int) (data_get($snapshot, 'mesa.id') ?? 0);
        $snapshotPartidaId = (int) (data_get($snapshot, 'partida.id') ?? 0);
        $snapshotEstadoPartida = trim((string) (data_get($snapshot, 'partida.estado_partida') ?? ''));
        if ($snapshotMesaId <= 0 || $snapshotPartidaId <= 0 || $snapshotEstadoPartida === '') {
            Log::warning('[automation][n8n][snapshot_invalid][skip_webhook]', [
                'mesa_id' => $mesaId,
                'snapshot_mesa_id' => $snapshotMesaId,
                'snapshot_partida_id' => $snapshotPartidaId,
                'snapshot_estado_partida' => $snapshotEstadoPartida,
            ]);
            return;
        }

        $partidaId = (int) (data_get($snapshot, 'partida.id') ?? 0);
        $automationKey = $this->generarAutomationKeySnapshot($snapshot);
        $payload = [
            'mesa_id' => $mesaId,
            'partida_id' => $partidaId,
            'automation_key' => $automationKey,
            'snapshot' => $snapshot,
        ];

        try {
            $response = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->asJson()
                ->post($webhook, $payload);

            if (!$response->successful()) {
                Log::warning('[automation][n8n][webhook_failed]', [
                    'mesa_id' => $mesaId,
                    'partida_id' => $partidaId,
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $th) {
            Log::warning('[automation][n8n][webhook_error]', [
                'mesa_id' => $mesaId,
                'partida_id' => $partidaId,
                'error' => $th->getMessage(),
            ]);
        }
    }

    private function generarAutomationKeySnapshot($snapshot): string
    {
        $partidaId = (int) (data_get($snapshot, 'partida.id') ?? 0);
        $street = (string) (data_get($snapshot, 'partida.ronda_actual')
            ?? data_get($snapshot, 'mesa.ronda_actual')
            ?? '');
        $estadoPartida = (string) (data_get($snapshot, 'partida.estado_partida') ?? '');
        $currentTurnPlayer = data_get($snapshot, 'partida.turno_actual.jugador_id');
        $currentTurnPlayer = $currentTurnPlayer === '' ? null : $currentTurnPlayer;

        $ganadores = data_get($snapshot, 'partida.ganadores', []);
        $winnerExists = false;
        if ($ganadores instanceof \Illuminate\Support\Collection) {
            $winnerExists = $ganadores->isNotEmpty();
        } elseif (is_array($ganadores)) {
            $winnerExists = count($ganadores) > 0;
        } elseif (is_object($ganadores)) {
            $winnerExists = count((array) $ganadores) > 0;
        } else {
            $winnerExists = !empty($ganadores);
        }

        $keyData = [
            'partida_id' => $partidaId,
            'street' => $street,
            'winner_exists' => $winnerExists ? 1 : 0,
            'current_turn_player' => $currentTurnPlayer ?? 'none',
            'estado_partida' => $estadoPartida,
        ];

        return hash('sha256', json_encode($keyData));
    }

    public function obtener_info_partida_mesa($mesaId)
    {
        try {
            // 1. Validar existencia de la mesa
            $mesa = $this->mesaRepository->first_codigo('id', $mesaId);

            if (!$mesa) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'La mesa a la cual desea obtener información no existe.',
                    ['data' => null]
                );
            }

            // 2. Intentar obtener la partida activa
            $partida = $this->first_partida($mesa->id);

            // Inicializamos variables por defecto por si no hay partida
            $jugadores = [];
            $cartas_comunitarias = ["ronda_actual" => ""];
            $pozos = [];
            $ganadores = [];
            $turno_actual = null;
            $rondaActual = "";
            $bote_total = 0;
            $informacionPartida = null;

            if ($partida) {
                $users = DB::table('users')
                    ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                    ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                    ->join('saldos as s', 'users.id', '=', 's.user_id')
                    ->where('partidas.id', '=', $partida->id)
                    ->whereIn('jp.estado_jugador', [
                        Estado::ACTIVO->value,
                        Estado::SALA_ESPERA->value,
                    ])
                    ->orderBy('jp.posicion_jugador_en_silla', 'asc')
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
                        'jp.listo_siguiente_partida',
                        'jp.cronometro_activo'
                    )
                    ->get();

                $resultado = [];
                $ronda_en_curso = $this->rondaRepository->ultima_ronda_valida($partida->id);
                $rondaActual = $ronda_en_curso?->nombre ?? "";

                foreach ($users as $jugador) {
                    $timeBanksRestantes = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($jugador->id, $partida->id);

                    $apuesta = null;
                    if ($ronda_en_curso) {
                        // $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                        $apuesta = $this->apuestaEnRondaRepository->first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);

                        $apuesta_total = $this->apuestaEnRondaRepository->total_apostado_en_partida($partida->id, $jugador->id);
                        $montoApuestaTotal = $apuesta_total ?? 0;

                    }

                    $cartas_privadas = $this->cartaService->obtenerCartaPrivadaUsuarioPartida($partida->id, $jugador->id);

                    $resultado[$jugador->id] = [
                        'id' => $jugador->id,
                        'name' => $jugador->name,
                        'username' => $jugador->username,
                        'email' => $jugador->email,
                        'saldo' => $jugador->saldo,
                        // 'apuesta_monto_total' => $montoApuestaTotal, //nuevo
                        'avatar' => $jugador->profile_photo_path,
                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_silla' => $jugador->posicion_jugador_en_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'apuesta_ronda' => $apuesta ? $apuesta->monto : 0,
                        'accion_ronda' => $apuesta ? $apuesta->accion_jugador : null,
                        'apuesta_partida' => $montoApuestaTotal ?? 0, //$jugador->monto_apuesta,
                        "es_turno" => $jugador->es_turno,
                        "cronometro_activo" => $jugador->cronometro_activo,
                        "listo_siguiente_partida" => (bool) ($jugador->listo_siguiente_partida ?? false),
                        "time_banks_restantes" => $timeBanksRestantes ?: 0,
                        'cartas_privadas' => $cartas_privadas,
                    ];
                }

                $jugadores = collect($resultado)->values();
                $jugadoresActivos = $jugadores
                    ->filter(function ($jugador) {
                        return strtolower((string) ($jugador['estado_jugador'] ?? '')) === Estado::ACTIVO->value;
                    })
                    ->values();
                $jugadoresEnEspera = $jugadores
                    ->filter(function ($jugador) {
                        return strtolower((string) ($jugador['estado_jugador'] ?? '')) === Estado::SALA_ESPERA->value;
                    })
                    ->values();
                $cartas_com = $this->obtenerCartasComunitarias($partida->id);
                $cartas_comunitarias = array_merge(["ronda_actual" => $rondaActual], $cartas_com);

                $pozos = $this->obtenerPozos($partida->id);
                $ganadores = $this->obtenerGanadores($partida->id);
                $turno_actual = $this->obtenerTurnoActual($partida->id);
                $bote_total = $partida->monto_total_bote ?? 0;

                $bote_total = $this->obtenerBoteTotal($pozos);

                $informacionPartida = [
                    "id" => $partida->id,
                    "mesa_id" => $partida->mesa_id,
                    "estado_partida" => $partida->estado_partida,
                    "ronda_actual" => $rondaActual,
                    "jugadores" => $jugadoresActivos,
                    "jugadores_espera" => $jugadoresEnEspera,
                    "cartas_comunitarias" => $cartas_comunitarias,
                    "pozos" => $pozos,
                    "ganadores" => $ganadores,
                    "turno_actual" => $turno_actual,
                    "fase_siguiente_partida" => $this->obtenerResumenEsperaSiguientePartida($partida),
                ];
            }


            $informacionMesa = [
                "id" => $mesa->id,
                "mesa_id" => $mesa->codigo,
                "estado_mesa" => $mesa->estado_mesa,
                "modalidad" => $mesa->modalidad,
                "modo_juego" => $this->normalizarModoJuego($mesa->modo_juego ?? null),
                "small_blind" => $mesa->small_blind,
                "big_blind" => $mesa->big_blind,
                "max_jugadores" => $mesa->max_jugadores,
                "ronda_actual" => $rondaActual,
                "bote_total" => $bote_total,
                "tiempo_turno" => $mesa->tiempo_turno,
            ];

            return [
                'mesa' => $informacionMesa,
                'partida' => $informacionPartida,
            ];

        } catch (\Throwable $th) {
            throw new \Exception("Error en obtener_info_partida_mesa: " . $th->getMessage());
        }
    }
    public function obtener_info_partida_mesa_detalle($mesaId)
    {
        try {
            // 1. Validar existencia de la mesa
            $mesa = $this->mesaRepository->first_codigo('id', $mesaId);

            if (!$mesa) {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'La mesa a la cual desea obtener información no existe.',
                    ['data' => null]
                );
            }

            // 2. Intentar obtener la partida activa
            $partida = $this->first_partida($mesa->id);

            // Inicializamos variables por defecto por si no hay partida
            $jugadores = [];
            $cartas_comunitarias = ["ronda_actual" => ""];
            $pozos = [];
            $ganadores = [];
            $turno_actual = null;
            $rondaActual = "";
            $bote_total = 0;
            $informacionPartida = null;

            if ($partida) {
                $users = DB::table('users')
                    ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
                    ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
                    ->join('saldos as s', 'users.id', '=', 's.user_id')
                    ->where('partidas.id', '=', $partida->id)
                    ->whereIn('jp.estado_jugador', [
                        Estado::ACTIVO->value,
                        Estado::SALA_ESPERA->value,
                    ])
                    ->orderBy('jp.posicion_jugador_en_silla', 'asc')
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
                        'jp.listo_siguiente_partida',
                        'jp.cronometro_activo'

                    )
                    ->get();

                $resultado = [];
                $ronda_en_curso = $this->rondaRepository->ultima_ronda_valida($partida->id);
                $rondaActual = $ronda_en_curso?->nombre ?? "";

                foreach ($users as $jugador) {
                    $timeBanksRestantes = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($jugador->id, $partida->id);

                    $apuesta = null;
                    if ($ronda_en_curso) {
                        $apuesta = $this->apuestaEnRondaRepository->first_apuesta_ronda_user($ronda_en_curso->id, $jugador->id);
                        $accion = $this->apuestaEnRondaRepository->first_accion_ronda_user($ronda_en_curso->id, $jugador->id);

                        $apuesta_total = $this->apuestaEnRondaRepository->total_apostado_en_partida($partida->id, $jugador->id);
                        $montoApuestaTotal = $apuesta_total ?? 0;
                    }

                    $cartas_privadas = $this->cartaService->obtenerCartaPrivadaUsuarioPartida($partida->id, $jugador->id);

                    $resultado[$jugador->id] = [
                        'id' => $jugador->id,
                        'name' => $jugador->name,
                        'username' => $jugador->username,
                        'email' => $jugador->email,
                        'saldo' => $jugador->saldo,
                        // 'apuesta_monto_total' => $montoApuestaTotal,
                        'avatar' => $jugador->profile_photo_path,
                        'estado_jugador' => $jugador->estado_jugador,
                        'posicion_silla' => $jugador->posicion_jugador_en_silla,
                        'is_dealer' => $jugador->is_dealer,
                        'is_small_blind' => $jugador->is_small_blind,
                        'is_big_blind' => $jugador->is_big_blind,
                        'apuesta_ronda' => $apuesta ? $apuesta->monto : 0,
                        'accion_ronda' => $accion ? $accion->accion_jugador : null,
                        'apuesta_partida' => $montoApuestaTotal,// $jugador->monto_apuesta,
                        "es_turno" => $jugador->es_turno,
                        "listo_siguiente_partida" => (bool) ($jugador->listo_siguiente_partida ?? false),
                        "time_banks_restantes" => $timeBanksRestantes ?: 0,
                        'cartas_privadas' => $cartas_privadas,
                    ];
                }

                $jugadores = collect($resultado)->values();
                $jugadoresActivos = $jugadores
                    ->filter(function ($jugador) {
                        return strtolower((string) ($jugador['estado_jugador'] ?? '')) === Estado::ACTIVO->value;
                    })
                    ->values();
                $jugadoresEnEspera = $jugadores
                    ->filter(function ($jugador) {
                        return strtolower((string) ($jugador['estado_jugador'] ?? '')) === Estado::SALA_ESPERA->value;
                    })
                    ->values();
                $cartas_com = $this->obtenerCartasComunitariasHastaRondaActualOFinalizada($partida->id);
                $cartas_comunitarias = array_merge(["ronda_actual" => $rondaActual], $cartas_com);

                $pozos = $this->obtenerPozos($partida->id);
                $ganadores = $this->obtenerGanadores($partida->id);
                $turno_actual = $this->obtenerTurnoActual($partida->id);
                $bote_total = $partida->monto_total_bote ?? 0;
                $rondas_apuestas = $this->apuestaEnRondaRepository->apuestas_por_ronda_partida($partida->id);

                $bote_total = $this->obtenerBoteTotal($pozos);


                $informacionPartida = [
                    "id" => $partida->id,
                    "mesa_id" => $partida->mesa_id,
                    "estado_partida" => $partida->estado_partida,
                    "ronda_actual" => $rondaActual,
                    "jugadores" => $jugadoresActivos,
                    "jugadores_espera" => $jugadoresEnEspera,
                    "cartas_comunitarias" => $cartas_comunitarias,
                    "pozos" => $pozos,
                    "ganadores" => $ganadores,
                    "turno_actual" => $turno_actual,
                    "rondas_apuestas" => $rondas_apuestas,
                    "fase_siguiente_partida" => $this->obtenerResumenEsperaSiguientePartida($partida),
                ];
            }


            $informacionMesa = [
                "id" => $mesa->id,
                "mesa_id" => $mesa->codigo,
                "estado_mesa" => $mesa->estado_mesa,
                "modalidad" => $mesa->modalidad,
                "modo_juego" => $this->normalizarModoJuego($mesa->modo_juego ?? null),
                "small_blind" => $mesa->small_blind,
                "big_blind" => $mesa->big_blind,
                "max_jugadores" => $mesa->max_jugadores,
                "ronda_actual" => $rondaActual,
                "bote_total" => $bote_total,
                "tiempo_turno" => $mesa->tiempo_turno,
            ];

            return [
                'mesa' => $informacionMesa,
                'partida' => $informacionPartida,
            ];

        } catch (\Throwable $th) {
            throw new \Exception("Error en obtener_info_partida_mesa: " . $th->getMessage());
        }
    }

    // NO BORRAR COMPARAR CON EL OTRO METODO SIMILAR
    public function crearPartida($mesa)
    {

        try {
            $mesaId = $mesa->id;

            DB::beginTransaction();
            $dato = Partida::max('id');
            $newid = $dato + 1;
            $partida = new Partida();
            $partida->codigo = "M" . $mesa->id . "P" . $newid;
            $partida->mesa_id = $mesa->id;
            $partida->estado_partida = Estado::ESPERANDO_INICIO->value;
            $partida->monto_total_bote = 0;
            $partida->modalidad = $mesa->modalidad;
            $partida->ready_deadline_at = null;
            // $partida->tipo_poker = ;
            $partida->estado_juego = Estado::INICIADO->value; // 'iniciado';
            $partida->fecha_hora_iniciado = now();
            $partida->save();

            $this->crearJugadoresPartida($partida->id, $mesaId);
            $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida->id);

            //actualizar mesa
            $mesa = $this->mesaRepository->first_key($mesaId);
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

            $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key => $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if ($m_user !== null) {
                    $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id, $m_user->id);
                    if ($user_en_espera) {
                        $item_jugador = JugadoresPartida::active()->jugadorSalaEspera($partida_id, $m_user->id)->first();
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
                        $item->listo_siguiente_partida = false;
                        $item->cronometro_activo = false;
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

    private function crearActualizarJugadoresPartida($partida_id, $mesa_id)
    {
        try {
            DB::beginTransaction();

            $jugadores = [];
            $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key => $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if ($m_user !== null) {
                    $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id, $m_user->id);
                    if ($user_en_espera) {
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
                        $item->listo_siguiente_partida = false;

                        $item->save();
                        $jugadores[] = $item;
                    }
                }
            }
            DB::commit();
            return $jugadores;

        } catch (\Throwable $th) {
            DB::rollBack();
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
                    $item->listo_siguiente_partida = false;
                    $item->save();
                }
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
                print ("llega antes de cartas");
                $arr_cartas = $cartas_repartidas['jugadorManos'];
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
                        $partida_carta->carta_id = $carta['id'];
                        $partida_carta->user_id = $jugador->user_id;
                        $partida_carta->partida_id = $jugador->partida_id;
                        $partida_carta->save();
                        array_push($cartas_preflop, (object) ['id' => $carta['id'], 'valor' => $carta['valor'], 'palo' => $carta['palo']]);
                    }
                }

                $cartas_flop = $this->cargarCartas($cartasFlop);
                $cartas_turn = $this->cargarCartas($cartasTurn);
                $cartas_river = $this->cargarCartas($cartasRiver);
                error_log("llega antes de crear rondas");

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
                $this->emitirMatchUpdatedPorMesaId($mesa->id);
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
            $this->emitirMatchUpdatedPorPartidaId($partidaId);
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

    public function comprarTimeBankJugador(int $partidaId, int $cantidad = 1)
    {
        try {
            DB::beginTransaction();

            $user = auth('api')->user();
            if (!$user) {
                DB::rollBack();
                return RespuestaHelper::message(
                    'error',
                    401,
                    'Usuario no autenticado.',
                    ['data' => null]
                );
            }

            $partida = Partida::with('mesa')->find($partidaId);
            if (!$partida || !$partida->mesa) {
                DB::rollBack();
                return RespuestaHelper::message(
                    'error',
                    200,
                    'No se encontró la partida o la mesa asociada.',
                    ['data' => null]
                );
            }

            $jugador = $this->jugadoresPartidaRepository->first_jugador_partida($partidaId, (int) $user->id);
            if (!$jugador) {
                DB::rollBack();
                return RespuestaHelper::message(
                    'error',
                    200,
                    'El jugador no pertenece a esta partida.',
                    ['data' => null]
                );
            }

            $cantidadSolicitada = max(1, (int) $cantidad);
            $cantidadSolicitada = min($cantidadSolicitada, 3); // safeguard per purchase request

            $actual = (int) ($jugador->time_banks_restantes_jugador ?? 0);
            $baseTimeBank = (int) ($partida->mesa->time_bank ?? 0);
            $maxTimeBank = (int) ($partida->mesa->max_time_bank ?? 0);
            if ($maxTimeBank <= 0) {
                $maxTimeBank = max($baseTimeBank, 0);
            }

            $capacidadDisponible = max(0, $maxTimeBank - $actual);
            if ($capacidadDisponible <= 0) {
                DB::rollBack();
                return RespuestaHelper::message(
                    'error',
                    200,
                    'Ya alcanzaste el máximo de time banks permitidos en esta mesa.',
                    [
                        'data' => [
                            'time_banks_actuales' => $actual,
                            'max_time_bank' => $maxTimeBank,
                        ],
                    ]
                );
            }

            $cantidadFinal = min($cantidadSolicitada, $capacidadDisponible);
            $costoUnitario = max(1, (int) ($partida->mesa->big_blind ?? 1));
            $costoTotal = $cantidadFinal * $costoUnitario;

            $saldoModel = $this->saldoRepository->get_saldo_user((int) $user->id);
            $saldoActual = (int) ($saldoModel->saldo ?? 0);
            if ($saldoActual < $costoTotal) {
                DB::rollBack();
                return RespuestaHelper::message(
                    'error',
                    200,
                    'Saldo insuficiente para comprar time bank.',
                    [
                        'data' => [
                            'saldo_actual' => $saldoActual,
                            'costo_total' => $costoTotal,
                            'cantidad_solicitada' => $cantidadSolicitada,
                            'cantidad_aplicable' => $cantidadFinal,
                        ],
                    ]
                );
            }

            $this->saldoRepository->descontarSaldoApuesta((int) $user->id, $costoTotal);

            $jugador->time_banks_restantes_jugador = $actual + $cantidadFinal;
            $jugador->save();

            DB::commit();

            Log::info('[partida][comprar_timebank][ok]', [
                'partida_id' => $partidaId,
                'user_id' => (int) $user->id,
                'cantidad_solicitada' => $cantidadSolicitada,
                'cantidad_comprada' => $cantidadFinal,
                'costo_unitario' => $costoUnitario,
                'costo_total' => $costoTotal,
                'time_banks_antes' => $actual,
                'time_banks_despues' => (int) $jugador->time_banks_restantes_jugador,
                'max_time_bank' => $maxTimeBank,
            ]);

            $this->emitirMatchUpdatedPorPartidaId($partidaId);

            return RespuestaHelper::message(
                'success',
                200,
                'Time bank comprado correctamente.',
                [
                    'data' => [
                        'partida_id' => $partidaId,
                        'cantidad_comprada' => $cantidadFinal,
                        'costo_total' => $costoTotal,
                        'time_banks_restantes' => (int) $jugador->time_banks_restantes_jugador,
                        'max_time_bank' => $maxTimeBank,
                    ]
                ]
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error('[partida][comprar_timebank][exception]', [
                'partida_id' => $partidaId,
                'cantidad' => $cantidad,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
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
                ->where('estado_jugador', Estado::RETIRADO->value)
                ->pluck('user_id')
                ->toArray();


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
                $potAmount = $chipsFromEach * count($playersInPot);

                $pot = Pozo::create([
                    'partida_id' => $partidaId,
                    'amount' => $potAmount,
                ]);

                foreach ($playersInPot as $uid) {
                    $pot->players()->attach($uid, [
                        'monto_contribuido' => $chipsFromEach,
                        'elegible' => !in_array($uid, $folded), // folded players are not elegible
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
            if (!$user) {
                return RespuestaHelper::message('error', 200, 'Usuario no autenticado.', ['data' => null]);
            }
            $user_id = $user->id;

            // --- Validate partida is active ---
            $partida = Partida::find($partidaId);
            if (!$partida || $partida->estado_partida !== Estado::ACTIVA->value) {
                return RespuestaHelper::message('error', 200, 'La partida no está activa.', ['data' => null]);
            }

            // --- Validate player belongs to this partida and is active ---
            $jugadorPartida = $this->jugadoresPartidaRepository->first_jugador_partida($partidaId, $user_id);
            if (!$jugadorPartida) {
                return RespuestaHelper::message('error', 200, 'El jugador no pertenece a esta partida.', ['data' => null]);
            }
            if ($jugadorPartida->estado_jugador !== Estado::ACTIVO->value) {
                return RespuestaHelper::message('error', 200, 'El jugador ya no está activo en esta mano.', ['data' => null]);
            }

            // --- Validate it is this player's turn (skip for blind placement) ---
            if (!in_array($accionJugador, ['small_blind', 'big_blind'])) {
                if (!$jugadorPartida->es_turno) {
                    return RespuestaHelper::message('error', 200, 'No es el turno de este jugador.', ['data' => null]);
                }
            }

            $user_saldo = User::get_saldo_user($user_id);
            $saldo = $user_saldo->saldo_sum_saldo ?? 0;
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





            //para small y big
            $role_sm_blind_user = $this->jugadoresPartidaRepository->get_is_small_blind($partidaId, $user_id);
            $role_big_blind_user = $this->jugadoresPartidaRepository->get_is_big_blind($partidaId, $user_id);

            if ($accionJugador == Estado::SMALL_BLIND->value || $accionJugador == Estado::BIG_BLIND->value) {
                $ronda = Ronda::active()->where('partida_id', $partidaId)->first();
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
                    $ronda->estado_ronda = Estado::EN_CURSO->value;
                    $ronda->update();

                    $this->apuestaEnRondaRepository->registrarBitacora($ronda, BaseRepository::ACCION_GUARDAR);  //bitacora

                    $this->rondaRepository->actualizarApuestasRonda($partidaId);
                    $this->actualizarBotePartida($partidaId, $monto_apuesta);
                    $this->rebuildPozo($partidaId);
                    $this->emitirMatchUpdatedPorPartidaId($partidaId);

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
                            $this->emitirMatchUpdatedPorPartidaId($partidaId);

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
                if (is_null($ronda_en_curso)) {
                    Log::warning('[partida][guardar_apuestas][sin_ronda_en_curso]', [
                        'partida_id' => $partidaId,
                        'user_id' => $user_id,
                        'accion' => $accionJugador,
                    ]);
                    return RespuestaHelper::message(
                        'error',
                        200,
                        'No hay una ronda en curso para registrar la acción.',
                        [
                            'data' => null
                        ]
                    );
                }
                $big = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);

                $rondaIdEnCurso = (int) $ronda_en_curso->id;
                $apuesta_mayor_en_curso = $this->obtenerApuestaMayorEnRonda($rondaIdEnCurso);

                // Resolve mesa_id once for events
                $mesaId = (int) $partida->mesa_id;

                if (!is_null($big)) {
                    if ($accionJugador == Estado::IGUALAR->value) {
                        $totalApostadoUser = $this->obtenerApuestaTotalUsuarioEnRonda($rondaIdEnCurso, (int) $user_id);
                        $monto_result = $monto_apuesta + $totalApostadoUser;

                        if ($monto_result != $apuesta_mayor_en_curso) {
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'El monto apostado no corresponde para igualar la apuesta.',
                                ['data' => null]
                            );
                        }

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
                        $this->avanzarTurno($partidaId, (int) $user_id);

                        // Check if betting round is complete after call, then auto-advance
                        $this->autoAdvanceIfRoundComplete($partidaId, $ronda_en_curso, $mesaId);

                        $this->emitirMatchUpdatedPorMesaId($mesaId);
                        return RespuestaHelper::message('success', 200, 'El registro se realizó correctamente.', ['data' => $model_r]);

                    } else if ($accionJugador == Estado::PASAR->value) {
                        // Validate: check only allowed when there is nothing to call
                        $totalApostadoUser = $this->obtenerApuestaTotalUsuarioEnRonda($rondaIdEnCurso, (int) $user_id);
                        if ($apuesta_mayor_en_curso > 0 && $totalApostadoUser < $apuesta_mayor_en_curso) {
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'No puede pasar, hay una apuesta pendiente de igualar.',
                                ['data' => null]
                            );
                        }

                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = 0;
                        $model_r->accion_jugador = Estado::PASAR->value;
                        $model_r->ronda_id = $ronda_en_curso->id;
                        $model_r->user_id = $user_id;
                        $model_r->save();
                        $this->rebuildPozo($partidaId);
                        $this->avanzarTurno($partidaId, (int) $user_id);

                        // Check if betting round is complete after check, then auto-advance
                        $this->autoAdvanceIfRoundComplete($partidaId, $ronda_en_curso, $mesaId);

                        $this->emitirMatchUpdatedPorMesaId($mesaId);
                        return RespuestaHelper::message('success', 200, 'El registro se realizó correctamente.', ['data' => $model_r]);

                    } else if ($accionJugador == Estado::SUBIR->value) {
                        $totalApostadoUser = $this->obtenerApuestaTotalUsuarioEnRonda($rondaIdEnCurso, (int) $user_id);
                        $monto_result = $monto_apuesta + $totalApostadoUser;

                        // Detect all-in: player is betting their entire remaining saldo
                        $isAllIn = ($monto_apuesta > 0 && (float) $monto_apuesta >= (float) $saldo);

                        // Min-raise validation: skip for all-in (short-stack all-in is always legal)
                        if (!$isAllIn && $monto_result <= $apuesta_mayor_en_curso * 2) {
                            return RespuestaHelper::message(
                                'error',
                                200,
                                'El monto apostado no corresponde al mínimo de apuesta, el monto minimo es ' . $apuesta_mayor_en_curso * 2,
                                ['data' => null]
                            );
                        }

                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = $monto_apuesta;
                        $model_r->accion_jugador = $isAllIn ? Estado::ALL_IN->value : $accionJugador;
                        $model_r->ronda_id = $ronda_en_curso->id;
                        $model_r->user_id = $user_id;
                        $model_r->save();
                        $this->rondaRepository->actualizarApuestasRonda($partidaId);
                        $this->actualizarBotePartida($partidaId, $monto_apuesta);
                        $this->saldoRepository->descontarSaldoApuesta($user_id, $monto_apuesta);
                        $this->rebuildPozo($partidaId);
                        $this->avanzarTurno($partidaId, (int) $user_id);

                        // Auto-advance if round is now complete (e.g. all-in called by everyone)
                        $this->autoAdvanceIfRoundComplete($partidaId, $ronda_en_curso, $mesaId);

                        $this->emitirMatchUpdatedPorMesaId($mesaId);
                        return RespuestaHelper::message('success', 200, 'El registro se realizó correctamente.', ['data' => $model_r]);

                    } else if ($accionJugador == Estado::RETIRARSE->value) {
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = 0;
                        $model_r->accion_jugador = Estado::RETIRARSE->value;
                        $model_r->ronda_id = $ronda_en_curso->id;
                        $model_r->user_id = $user_id;
                        $model_r->save();

                        $user_partida = $this->jugadoresPartidaRepository->first_user_retirada_del_juego($partidaId, $user_id);

                        //crear para sala espera el jugador retirado
                        if ($user_partida) {

                            $nuevoJugador = $user_partida->replicate();
                            $nuevoJugador->estado_jugador = Estado::SALA_ESPERA->value;
                            $nuevoJugador->cronometro_activo = false;
                            $this->jugadoresPartidaRepository->crear($nuevoJugador);
                        }

                        $this->jugadoresPartidaRepository->retirarJugadorDePartida($user_partida);
                        $this->rebuildPozo($partidaId);
                        $this->avanzarTurno($partidaId, (int) $user_id);

                        JugadorRetirado::dispatch($mesaId, $partidaId, $user_id);

                        // Check if only one active player remains -> winner by fold
                        $usersNoRetirados = $this->jugadoresPartidaRepository->obtenerJugadoresNoRetirado($partidaId);
                        if (count($usersNoRetirados) == 1) {
                            $ganadorId = $usersNoRetirados[0];
                            GanadorDesignado::dispatch($mesaId, $ganadorId);

                            // Credit all pot chips to the fold-winner
                            $this->creditarPozosAGanadorPorFold($partidaId, $ganadorId);
                        } else {
                            // More than 1 player left: check if round is complete among remaining players
                            $this->autoAdvanceIfRoundComplete($partidaId, $ronda_en_curso, $mesaId);
                        }

                        $this->emitirMatchUpdatedPorMesaId($mesaId);
                        return RespuestaHelper::message('success', 200, 'El registro se realizó correctamente.', ['data' => $model_r]);
                    }
                }
            } else {
                return RespuestaHelper::message(
                    'error',
                    200,
                    'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego.',
                    ['data' => null]
                );
            }
        } catch (\Throwable $th) {
            Log::error('[partida][guardar_apuestas][exception]', [
                'partida_id' => $partidaId ?? null,
                'accion' => $accionJugador ?? null,
                'valor_ficha' => $valorFicha ?? null,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
            throw new \Exception($th->getMessage());
        }
    }
    private function avanzarTurno($partidaId, ?int $jugadorQueActuoId = null): void
    {
        try {
            // In manual mode, we do not advance the turn automatically after an action.
            // The admin must manually pass the turn.
            $partida = Partida::find($partidaId);
            if ($partida) {
                $modoJuego = $this->obtenerModoJuegoMesa((int) $partida->mesa_id);
                if ($modoJuego === self::MODO_JUEGO_MANUAL) {
                    Log::info('[partida][turno][avanzar][manual_skip]', [
                        'partida_id' => $partidaId,
                        'jugador_que_actuo_id' => $jugadorQueActuoId,
                    ]);
                    return;
                }
            }

            $ronda_en_curso = $this->rondaRepository->first_ronda_en_curso($partidaId);

            // Si la ronda ya está completa, no avanzamos el turno a nadie más.
            // Esto evita que el turno "salte" brevemente al siguiente jugador antes de la transición de calle.
            if ($ronda_en_curso && $this->isBettingRoundComplete($partidaId, $ronda_en_curso)) {
                Log::info('[partida][turno][avanzar][round_complete_skip]', [
                    'partida_id' => $partidaId,
                    'ronda_id' => $ronda_en_curso->id
                ]);
                JugadoresPartida::where('partida_id', $partidaId)
                    ->where('estado_jugador', Estado::ACTIVO->value)
                    ->update(['es_turno' => false]);
                return;
            }

            $jugadorActual = null;
            if (!is_null($jugadorQueActuoId) && (int) $jugadorQueActuoId > 0) {
                $jugadorActual = JugadoresPartida::where('partida_id', $partidaId)
                    ->where('user_id', (int) $jugadorQueActuoId)
                    ->where('estado_jugador', Estado::ACTIVO->value)
                    ->first();
            }

            if (!$jugadorActual) {
                $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);
            }

            if (!$jugadorActual) {
                Log::warning('[partida][turno][avanzar][sin_jugador_actual]', [
                    'partida_id' => $partidaId,
                    'jugador_que_actuo_id' => $jugadorQueActuoId,
                ]);
                return;
            }

            $terminalPlayerIds = $this->obtenerJugadoresTerminales($partidaId);

            $siguienteJugador = null;
            $posicionActual = (int) $jugadorActual->posicion_jugador_en_silla;

            // Buscamos al siguiente jugador activo que NO sea terminal (ni retirado ni all-in)
            // Limitamos la búsqueda al número de jugadores para evitar bucles infinitos
            $totalJugadoresActivos = JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->count();

            $intentos = 0;
            $posAux = $posicionActual;

            while ($intentos < $totalJugadoresActivos) {
                $candidato = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $posAux);
                if (!$candidato) {
                    $candidato = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
                }

                if (!$candidato || $candidato->id === $jugadorActual->id) {
                    // Volvimos al mismo jugador o no hay nadie más
                    break;
                }

                if (!in_array((int)$candidato->user_id, $terminalPlayerIds)) {
                    $siguienteJugador = $candidato;
                    break;
                }

                $posAux = (int) $candidato->posicion_jugador_en_silla;
                $intentos++;
            }

            $activosIds = JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->orderBy('posicion_jugador_en_silla', 'asc')
                ->pluck('user_id')
                ->map(fn($id) => (int) $id)
                ->values()
                ->all();

            // Hard reset of turn flags to avoid stale dual-turn states.
            JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->update([
                    'es_turno' => false,
                    'updated_at' => now(),
                ]);

            if ($siguienteJugador) {
                JugadoresPartida::where('id', $siguienteJugador->id)->update([
                    'es_turno' => true,
                    'updated_at' => now(),
                ]);

                Log::info('[partida][turno][avanzar][ok]', [
                    'partida_id' => $partidaId,
                    'jugador_que_actuo_id' => (int) $jugadorActual->user_id,
                    'jugador_siguiente_id' => (int) $siguienteJugador->user_id,
                    'posicion_actual' => (int) $jugadorActual->posicion_jugador_en_silla,
                    'posicion_siguiente' => (int) $siguienteJugador->posicion_jugador_en_silla,
                    'activos_ids' => $activosIds,
                ]);
                return;
            }

            Log::warning('[partida][turno][avanzar][sin_siguiente]', [
                'partida_id' => $partidaId,
                'jugador_que_actuo_id' => (int) $jugadorActual->user_id,
                'activos_ids' => $activosIds,
            ]);
        } catch (Throwable $th) {
            Log::error('[partida][turno][avanzar][exception]', [
                'partida_id' => $partidaId,
                'jugador_que_actuo_id' => $jugadorQueActuoId,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
        }
    }

    private function obtenerApuestaMayorEnRonda(int $rondaId): float
    {
        $itemMaxApuesta = ApuestaEnRonda::find_apuesta_mayor_en_ronda($rondaId);
        return (float) ($itemMaxApuesta->monto ?? 0);
    }

    private function obtenerApuestaTotalUsuarioEnRonda(int $rondaId, int $userId): float
    {
        $apuestaUser = ApuestaEnRonda::first_apuesta_ronda_user($rondaId, $userId);
        return (float) ($apuestaUser->monto ?? 0);
    }

    /**
     * Credit all pot chips to the sole remaining player after everyone else folded.
     */
    private function creditarPozosAGanadorPorFold(int $partidaId, int $ganadorId): void
    {
        try {
            $pozos = $this->obtenerPozos($partidaId);
            $totalGanado = 0;
            foreach ($pozos as $pozo) {
                $potId = (int) ($pozo['pot_id'] ?? $pozo->pot_id ?? 0);
                $montoPozo = (int) ($pozo['monto'] ?? $pozo->monto ?? 0);
                $totalGanado += $montoPozo;

                if ($potId > 0) {
                    DB::table('pozo')
                        ->where('id', $potId)
                        ->where('partida_id', $partidaId)
                        ->update([
                            'ganador_id' => $ganadorId,
                            'estado_pozo' => Estado::CERRADO->value,
                            'updated_at' => now(),
                        ]);
                }
            }

            if ($totalGanado > 0) {
                $this->saldoRepository->agregarSaldoApuestaPartida($ganadorId, $totalGanado);
            }

            Log::info('[partida][fold_winner][credited]', [
                'partida_id' => $partidaId,
                'ganador_id' => $ganadorId,
                'total_ganado' => $totalGanado,
            ]);
        } catch (\Throwable $th) {
            Log::error('[partida][fold_winner][credit_fail]', [
                'partida_id' => $partidaId,
                'ganador_id' => $ganadorId,
                'error' => $th->getMessage(),
            ]);
        }
    }

    private function normalizarModoJuego(?string $modoJuego): string
    {
        $modo = strtolower(trim((string) $modoJuego));
        if ($modo === self::MODO_JUEGO_MANUAL) {
            return self::MODO_JUEGO_MANUAL;
        }
        if ($modo === self::MODO_JUEGO_AUTOMATICA) {
            return self::MODO_JUEGO_AUTOMATICA;
        }
        return self::MODO_JUEGO_SEMI_AUTOMATICA;
    }

    /**
     * Obtains the IDs of players who are already "terminal" in the current hand
     * (either folded or all-in). These players should be skipped for turns and round completion.
     */
    private function obtenerJugadoresTerminales(int $partidaId): array
    {
        // 1. Folded players (estado_jugador = retirado)
        $retirados = JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::RETIRADO->value)
            ->pluck('user_id')
            ->toArray();

        // 2. All-in players (any ALL_IN action in this hand)
        $rondaIds = Ronda::where('partida_id', $partidaId)->pluck('id');
        $allIns = ApuestaEnRonda::whereIn('ronda_id', $rondaIds)
            ->where('accion_jugador', Estado::ALL_IN->value)
            ->pluck('user_id')
            ->toArray();

        return array_unique(array_merge($retirados, $allIns));
    }

    private function obtenerModoJuegoMesa(int $mesaId): string
    {
        try {
            $mesa = $this->mesaRepository->first_key($mesaId);
            return $this->normalizarModoJuego($mesa->modo_juego ?? null);
        } catch (\Throwable $th) {
            Log::warning('[partida][modo_juego][fallback]', [
                'mesa_id' => $mesaId,
                'error' => $th->getMessage(),
            ]);
            return self::MODO_JUEGO_SEMI_AUTOMATICA;
        }
    }

    private function obtenerSegundosEsperaAuto(int $mesaId): int
    {
        return self::AUTO_READY_WAIT_SECONDS;
    }

    private function obtenerResumenEsperaSiguientePartida($partida): array
    {
        $partidaId = (int) data_get($partida, 'id', 0);
        $mesaId = (int) data_get($partida, 'mesa_id', 0);
        $estadoPartida = (string) data_get($partida, 'estado_partida', '');
        $readyDeadlineAt = data_get($partida, 'ready_deadline_at');

        // Compatibility: in several flows first_partida() returns stdClass.
        // If ready_deadline_at was not selected, load just this field from DB.
        if ($partidaId > 0 && is_null($readyDeadlineAt)) {
            $readyDeadlineAt = Partida::query()
                ->whereKey($partidaId)
                ->value('ready_deadline_at');
        }

        $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
        $totalActivos = (int) JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->count();
        $listos = (int) JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->where('listo_siguiente_partida', true)
            ->count();
        $minJugadores = 2;
        try {
            $mesa = $this->mesaRepository->first_key($mesaId);
            $minJugadores = max(2, (int) ($mesa->min_jugadores ?? 2));
        } catch (\Throwable $th) {
        }

        $segundosRestantes = 0;
        if (!is_null($readyDeadlineAt)) {
            $segundosRestantes = max(0, now()->diffInSeconds($readyDeadlineAt, false));
        }

        $deadlineAtIso = null;
        if (is_object($readyDeadlineAt) && method_exists($readyDeadlineAt, 'toIso8601String')) {
            $deadlineAtIso = $readyDeadlineAt->toIso8601String();
        } elseif (is_string($readyDeadlineAt) && trim($readyDeadlineAt) !== '') {
            $deadlineAtIso = $readyDeadlineAt;
        }

        return [
            'activa' => $modoJuego === self::MODO_JUEGO_AUTOMATICA
                && !is_null($readyDeadlineAt)
                && in_array($estadoPartida, [
                    Estado::FINALIZADA->value,
                    Estado::ESPERANDO_GANADOR->value,
                ], true),
            'modo_juego' => $modoJuego,
            'deadline_at' => $deadlineAtIso,
            'segundos_restantes' => (int) $segundosRestantes,
            'jugadores_listos' => $listos,
            'jugadores_totales' => $totalActivos,
            'jugadores_minimos' => $minJugadores,
        ];
    }

    private function iniciarEsperaSiguientePartidaAutomatica(int $partidaId, int $mesaId): void
    {
        $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
        if ($modoJuego !== self::MODO_JUEGO_AUTOMATICA) {
            return;
        }

        $deadline = now()->addSeconds($this->obtenerSegundosEsperaAuto($mesaId));
        Partida::where('id', $partidaId)->update([
            'ready_deadline_at' => $deadline,
            'updated_at' => now(),
        ]);

        JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->update([
                'listo_siguiente_partida' => false,
                'updated_at' => now(),
            ]);

        Log::info('[partida][auto_ready][initialized]', [
            'partida_id' => $partidaId,
            'mesa_id' => $mesaId,
            'deadline_at' => $deadline->toIso8601String(),
        ]);
    }

    private function procesarInicioAutomaticoSiguientePartida(int $partidaId, int $mesaId, bool $forzarTimeout = false): array
    {
        $partida = Partida::find($partidaId);
        if (!$partida) {
            return ['started' => false, 'reason' => 'partida_not_found'];
        }

        $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
        if ($modoJuego !== self::MODO_JUEGO_AUTOMATICA) {
            return ['started' => false, 'reason' => 'mode_not_auto'];
        }

        $partidaActualMesa = Partida::where('mesa_id', $mesaId)->latest('id')->first();
        if ($partidaActualMesa && (int) $partidaActualMesa->id !== $partidaId) {
            return ['started' => false, 'reason' => 'stale_partida'];
        }

        if (
            !in_array((string) $partida->estado_partida, [
                Estado::FINALIZADA->value,
                Estado::ESPERANDO_GANADOR->value,
            ], true)
        ) {
            return ['started' => false, 'reason' => 'state_not_waiting'];
        }

        if (is_null($partida->ready_deadline_at)) {
            $this->iniciarEsperaSiguientePartidaAutomatica($partidaId, $mesaId);
            $partida->refresh();
        }

        $activosIds = JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->values();
        $listosIds = JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->where('listo_siguiente_partida', true)
            ->pluck('user_id')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->values();

        $totalActivos = $activosIds->count();
        $totalListos = $listosIds->count();
        $mesa = $this->mesaRepository->first_key($mesaId);
        $minJugadores = max(2, (int) ($mesa->min_jugadores ?? 2));
        $todosListos = $totalActivos > 0 && $totalListos >= $totalActivos;
        $deadlineReached = !is_null($partida->ready_deadline_at) && now()->gte($partida->ready_deadline_at);
        $debeIniciar = $todosListos || $forzarTimeout || $deadlineReached;

        if (!$debeIniciar) {
            return ['started' => false, 'reason' => 'waiting'];
        }

        if (!$todosListos && $totalListos < $minJugadores) {
            $nuevoDeadline = now()->addSeconds($this->obtenerSegundosEsperaAuto($mesaId));
            Partida::where('id', $partidaId)->update([
                'ready_deadline_at' => $nuevoDeadline,
                'updated_at' => now(),
            ]);
            Log::warning('[partida][auto_ready][not_enough_ready]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'listos' => $totalListos,
                'min_jugadores' => $minJugadores,
                'nuevo_deadline' => $nuevoDeadline->toIso8601String(),
            ]);
            return ['started' => false, 'reason' => 'not_enough_ready'];
        }

        $idsInicio = $todosListos ? $activosIds : $listosIds;
        $reinicio = $this->reiniciarIniciarPartida($mesaId, $idsInicio->all());
        $status = strtolower((string) ($reinicio['status'] ?? $reinicio['estatus'] ?? ''));
        $started = $status === 'success' && (int) ($reinicio['code'] ?? 0) === 200;

        Log::info('[partida][auto_ready][start_attempt]', [
            'partida_id' => $partidaId,
            'mesa_id' => $mesaId,
            'ready_ids' => $idsInicio->all(),
            'started' => $started,
            'response' => $reinicio,
        ]);

        return [
            'started' => $started,
            'reason' => $started ? 'started' : 'restart_failed',
            'response' => $reinicio,
        ];
    }

    public function marcarJugadorListoSiguientePartida(int $partidaId, ?int $jugadorId = null)
    {
        try {
            $partida = Partida::find($partidaId);
            if (!$partida) {
                return RespuestaHelper::message('error', 200, 'La partida no existe.', ['data' => null]);
            }

            $mesaId = (int) ($partida->mesa_id ?? 0);
            $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
            if ($modoJuego !== self::MODO_JUEGO_AUTOMATICA) {
                return RespuestaHelper::message('error', 200, 'Esta acción solo aplica en modalidad automática.', ['data' => null]);
            }

            $authUser = auth('api')->user();
            $targetJugadorId = (int) ($jugadorId ?? ($authUser->id ?? 0));
            if ($targetJugadorId <= 0) {
                return RespuestaHelper::message('error', 401, 'Usuario no autenticado.', ['data' => null]);
            }

            if (
                !in_array((string) $partida->estado_partida, [
                    Estado::FINALIZADA->value,
                    Estado::ESPERANDO_GANADOR->value,
                ], true)
            ) {
                return RespuestaHelper::message('error', 200, 'La partida no está lista para confirmar jugadores.', ['data' => null]);
            }

            if (is_null($partida->ready_deadline_at)) {
                $this->iniciarEsperaSiguientePartidaAutomatica($partidaId, $mesaId);
                $partida->refresh();
            }

            $jugador = JugadoresPartida::where('partida_id', $partidaId)
                ->where('user_id', $targetJugadorId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->first();
            if (!$jugador) {
                return RespuestaHelper::message('error', 200, 'El jugador no participa activamente en la partida.', ['data' => null]);
            }

            $jugador->listo_siguiente_partida = true;
            $jugador->save();

            $resultadoInicio = $this->procesarInicioAutomaticoSiguientePartida($partidaId, $mesaId, false);
            if (!($resultadoInicio['started'] ?? false)) {
                $this->emitirMatchUpdatedPorMesaId($mesaId);
            }

            $partidaActualizada = Partida::find($partidaId);
            $resumen = $partidaActualizada
                ? $this->obtenerResumenEsperaSiguientePartida($partidaActualizada)
                : null;

            return RespuestaHelper::message(
                'success',
                200,
                'Jugador marcado como listo para la siguiente ronda.',
                [
                    'data' => [
                        'partida_id' => $partidaId,
                        'jugador_id' => $targetJugadorId,
                        'inicio_automatico' => $resultadoInicio,
                        'fase_siguiente_partida' => $resumen,
                    ],
                ]
            );
        } catch (\Throwable $th) {
            Log::error('[partida][auto_ready][mark_ready_exception]', [
                'partida_id' => $partidaId,
                'jugador_id' => $jugadorId,
                'error' => $th->getMessage(),
            ]);
            return RespuestaHelper::message('error', 500, 'No se pudo confirmar al jugador listo.', ['data' => null]);
        }
    }

    public function resolverEsperaSiguientePartida(int $partidaId)
    {
        try {
            $partida = Partida::find($partidaId);
            if (!$partida) {
                return RespuestaHelper::message('error', 200, 'La partida no existe.', ['data' => null]);
            }

            $mesaId = (int) ($partida->mesa_id ?? 0);
            $resultadoInicio = $this->procesarInicioAutomaticoSiguientePartida($partidaId, $mesaId, true);
            if (!($resultadoInicio['started'] ?? false)) {
                $this->emitirMatchUpdatedPorMesaId($mesaId);
            }

            $partidaActualizada = Partida::find($partidaId);
            $resumen = $partidaActualizada
                ? $this->obtenerResumenEsperaSiguientePartida($partidaActualizada)
                : null;

            return RespuestaHelper::message(
                'success',
                200,
                ($resultadoInicio['started'] ?? false)
                ? 'Nueva ronda iniciada automáticamente.'
                : 'La ronda sigue esperando jugadores listos.',
                [
                    'data' => [
                        'partida_id' => $partidaId,
                        'inicio_automatico' => $resultadoInicio,
                        'fase_siguiente_partida' => $resumen,
                    ],
                ]
            );
        } catch (\Throwable $th) {
            Log::error('[partida][auto_ready][resolve_exception]', [
                'partida_id' => $partidaId,
                'error' => $th->getMessage(),
            ]);
            return RespuestaHelper::message('error', 500, 'No se pudo resolver la espera de nueva partida.', ['data' => null]);
        }
    }

    /**
     * Determine whether the current betting round is complete.
     *
     * A betting round is complete when every active (non-folded) player has acted
     * in the current round AND all of them have committed the same total amount
     * across the entire hand (i.e. nobody has an outstanding amount to call).
     *
     * Special cases:
     *  - If all active players checked (no bets in this round), the round is complete.
     *  - Pre-flop: the big blind gets a final option; the round is not complete until
     *    the turn has cycled back past the big blind.
     */

    private function isBettingRoundComplete(int $partidaId, $rondaEnCurso): bool
    {
        try {
            $rondaId = $rondaEnCurso->id;
            $nroRonda = (int) ($rondaEnCurso->nro_ronda ?? 0);

            // Identificar jugadores que ya no pueden actuar (retirados o all-in previos)
            $terminalPlayerIds = $this->obtenerJugadoresTerminales($partidaId);

            // Jugadores activos que SÍ deberían actuar en esta ronda
            $activePlayerIds = JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->whereNotIn('user_id', $terminalPlayerIds)
                ->pluck('user_id')
                ->toArray();

            $numActive = count($activePlayerIds);

            // Si no quedan jugadores capaces de actuar, la ronda está completa.
            if ($numActive <= 0) {
                return true;
            }

            // Obtener todas las acciones no-blind de esta ronda para los jugadores que NO son terminales
            $apuestasEnRonda = ApuestaEnRonda::where('ronda_id', $rondaId)
                ->whereIn('user_id', $activePlayerIds)
                ->where('accion_jugador', '!=', 'small_blind')
                ->where('accion_jugador', '!=', 'big_blind')
                ->get();

            // Todo jugador activo debe tener al menos una acción no-blind
            $playersWhoActed = $apuestasEnRonda->pluck('user_id')->unique()->toArray();
            if (count($playersWhoActed) < $numActive) {
                return false;
            }

            // BB option en preflop: BB debe haber actuado con acción no-blind
            if ($nroRonda === 1) {
                $bbPlayer = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
                if ($bbPlayer && in_array($bbPlayer->user_id, $activePlayerIds)) {
                    $bbActed = $apuestasEnRonda->where('user_id', $bbPlayer->user_id)->isNotEmpty();
                    if (!$bbActed) {
                        return false;
                    }
                }
            }

            // Si algún jugador se retiró en esta ronda no bloquear
            $accionesTerminales = [Estado::RETIRARSE->value, Estado::ALL_IN->value];

            // Calcular commitment total por jugador en esta ronda (suma real, no solo última apuesta)
            $commitments = [];
            foreach ($activePlayerIds as $uid) {
                // Sumar TODAS las apuestas del jugador en esta ronda incluyendo blinds
                $totalMonto = ApuestaEnRonda::where('ronda_id', $rondaId)
                    ->where('user_id', $uid)
                    ->sum('monto');
                $commitments[$uid] = (float) $totalMonto;

                // Si el jugador ya se retiró o está all-in en esta ronda, no bloquea
                $tieneAccionTerminal = $apuestasEnRonda
                    ->where('user_id', $uid)
                    ->whereIn('accion_jugador', $accionesTerminales)
                    ->isNotEmpty();

                if ($tieneAccionTerminal) {
                    // Excluirlo del chequeo de igualdad de montos
                    unset($commitments[$uid]);
                }
            }

            // Si no quedaron jugadores activos sin acción terminal, la ronda terminó
            if (empty($commitments)) {
                Log::info('[partida][isBettingRoundComplete][all_terminal]', ['partida_id' => $partidaId]);
                return true;
            }

            // BUG FIX: verificar que los montos no sean todos 0
            // (ronda recién creada sin apuestas = NO está completa)
            $totalApuestas = array_sum($commitments);
            $uniqueAmounts = array_unique(array_values($commitments));

            // Si todos tienen 0 y nadie ha actuado con pasar, no está completa
            if ($totalApuestas == 0) {
                // Solo es válido si TODOS actuaron con "pasar" explícitamente
                $todosPassaron = true;
                foreach ($activePlayerIds as $uid) {
                    $paso = $apuestasEnRonda
                        ->where('user_id', $uid)
                        ->where('accion_jugador', Estado::PASAR->value)
                        ->isNotEmpty();
                    if (!$paso) {
                        $todosPassaron = false;
                        break;
                    }
                }
                Log::info('[partida][isBettingRoundComplete][total_0_check]', [
                    'partida_id' => $partidaId,
                    'todos_pasaron' => $todosPassaron
                ]);
                return $todosPassaron;
            }

            $isComplete = count($uniqueAmounts) === 1;
            Log::info('[partida][isBettingRoundComplete][final_check]', [
                'partida_id' => $partidaId,
                'unique_amounts' => $uniqueAmounts,
                'num_active' => $numActive,
                'players_who_acted_count' => count($playersWhoActed),
                'is_complete' => $isComplete
            ]);

            return $isComplete;

        } catch (\Throwable $th) {
            Log::error('[partida][isBettingRoundComplete][exception]', [
                'partida_id' => $partidaId,
                'error' => $th->getMessage(),
            ]);
            return false;
        }
    }


    // private function isBettingRoundComplete(int $partidaId, $rondaEnCurso): bool
    // {
    //     try {
    //         $activePlayerIds = $this->jugadoresPartidaRepository->obtenerJugadoresNoRetirado($partidaId);
    //         $numActive = count($activePlayerIds);
    //         if ($numActive <= 1) {
    //             return true; // only 1 player left, round is trivially complete
    //         }

    //         $rondaId = $rondaEnCurso->id;
    //         $nroRonda = (int) ($rondaEnCurso->nro_ronda ?? 0);

    //         // Get all non-blind actions placed in THIS round by active players
    //         $apuestasEnRonda = ApuestaEnRonda::where('ronda_id', $rondaId)
    //             ->whereIn('user_id', $activePlayerIds)
    //             ->where('accion_jugador', '!=', 'small_blind')
    //             ->where('accion_jugador', '!=', 'big_blind')
    //             ->get();

    //         // Every active player must have at least one non-blind action in this round
    //         $playersWhoActed = $apuestasEnRonda->pluck('user_id')->unique()->toArray();
    //         if (count($playersWhoActed) < $numActive) {
    //             return false; // some players haven't acted yet this round
    //         }

    //         // Pre-flop BB option: BB must have a non-blind action before preflop can end.
    //         // Even if everyone called the BB amount, BB gets to check or raise.
    //         if ($nroRonda === 1) {
    //             $bbPlayer = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
    //             if ($bbPlayer && in_array($bbPlayer->user_id, $activePlayerIds)) {
    //                 $bbActed = $apuestasEnRonda->where('user_id', $bbPlayer->user_id)->isNotEmpty();
    //                 if (!$bbActed) {
    //                     return false; // BB hasn't had their option yet
    //                 }
    //             }
    //         }

    //         // Check if all active players have matched contributions in THIS round.
    //         // Using whole-hand totals can block completion on later streets and cause
    //         // infinite check loops when current-round commitments are already equal.
    //         $commitments = [];
    //         foreach ($activePlayerIds as $uid) {
    //             $apuesta = ApuestaEnRonda::first_apuesta_ronda_user($rondaId, $uid);
    //             $commitments[$uid] = (float) ($apuesta->monto ?? 0);
    //         }

    //         // All current-round amounts equal means everyone has matched for this street.
    //         $uniqueAmounts = array_unique(array_values($commitments));
    //         return count($uniqueAmounts) === 1;
    //     } catch (\Throwable $th) {
    //         Log::error('[partida][isBettingRoundComplete][exception]', [
    //             'partida_id' => $partidaId,
    //             'error' => $th->getMessage(),
    //         ]);
    //         return false; // safe fallback: don't advance on error
    //     }
    // }



    /**
     * If the betting round is complete, automatically advance to the next street.
     * - If on river -> trigger showdown (determine winners)
     * - If on preflop/flop/turn -> reveal next community cards and reset turn to first active player
     * - Emits legacy events for compatibility but does NOT emit match_updated (caller handles that)
     */
    private function autoAdvanceIfRoundComplete(int $partidaId, $rondaEnCurso, int $mesaId): void
    {
        try {
            $rondaEnCurso = $rondaEnCurso->fresh();
            Log::info('[partida][auto_advance][check]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'ronda_id' => $rondaEnCurso->id ?? null,
                'ronda_nro' => $rondaEnCurso->nro_ronda ?? null,
                'ronda_nombre' => $rondaEnCurso->nombre ?? null,
            ]);

            if (!$this->isBettingRoundComplete($partidaId, $rondaEnCurso)) {
                Log::info('[partida][auto_advance][not_complete]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                    'ronda_nro' => $rondaEnCurso->nro_ronda ?? null,
                ]);
                return;
            }

            Log::info('[partida][auto_advance][round_complete]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'ronda_nombre' => $rondaEnCurso->nombre ?? null,
            ]);

            $modoJuego = $this->obtenerModoJuegoMesa($mesaId);
            Log::info('[partida][auto_advance][mode]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'modo_juego' => $modoJuego,
            ]);

            $currentNroRonda = (int) $rondaEnCurso->nro_ronda;

            // --- MANUAL MODE ---
            // In manual mode, we do NOT advance anything automatically.
            // No state changes, no turn clearing. The dealer must control every step.
            if ($modoJuego === self::MODO_JUEGO_MANUAL) {
                Log::info('[partida][auto_advance][manual_skip]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                    'ronda_nro' => $currentNroRonda,
                    'note' => 'manual_mode_requires_dealer_action_for_all_transitions',
                ]);
                return;
            }

            // --- SEMI-AUTOMATIC MODE ---
            // In semi-automatic mode, we allow street transitions (reveal cards)
            // but we stop before winner determination (closing the pot).
            if ($modoJuego === self::MODO_JUEGO_SEMI_AUTOMATICA) {
                if ($currentNroRonda >= 4) {
                    Log::info('[partida][auto_advance][semi_auto_river_stop]', [
                        'partida_id' => $partidaId,
                        'mesa_id' => $mesaId,
                        'note' => 'semi_auto_requires_dealer_for_winner_determination_at_river',
                    ]);
                    $this->executeStreetTransition($partidaId, $mesaId, $rondaEnCurso, $modoJuego);

                    return;
                }
                // For rounds 1, 2, 3: proceed to next street normally.
                Log::info('[partida][auto_advance][semi_auto_street_transition]', [
                    'partida_id' => $partidaId,
                    'mesa_id' => $mesaId,
                    'ronda_nro' => $currentNroRonda,
                ]);
                $this->executeStreetTransition($partidaId, $mesaId, $rondaEnCurso, $modoJuego);
                return;
            }

            // --- AUTOMATIC MODE (fallback) ---
            $this->executeStreetTransition($partidaId, $mesaId, $rondaEnCurso, $modoJuego);

        } catch (\Throwable $th) {
            Log::error('[partida][auto_advance][exception]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
            ]);
        }
    }

    /**
     * Executes the actual street transition (reveal cards or showdown).
     */
    private function executeStreetTransition(int $partidaId, int $mesaId, $rondaEnCurso, string $modoJuego): void
    {
        $currentNroRonda = (int) $rondaEnCurso->nro_ronda;

        if ($currentNroRonda === 4) {
            // River complete -> waiting winner decision workflow.
            Log::info('[partida][street_transition][showdown]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
            ]);
            $this->determinarGanadoresPartida($partidaId, $mesaId, true, false);

            // Mark hand as waiting winner confirmation.
            Partida::where('id', $partidaId)->update([
                'estado_partida' => Estado::ESPERANDO_GANADOR->value,
                'ready_deadline_at' => null,
                'updated_at' => now(),
            ]);

            if ($rondaEnCurso && !empty($rondaEnCurso->id)) {
                Ronda::where('id', $rondaEnCurso->id)->update([
                    'estado_ronda' => Estado::FINALIZADA->value,
                    'updated_at' => now(),
                ]);
            }

            JugadoresPartida::where('partida_id', $partidaId)
                ->where('estado_jugador', Estado::ACTIVO->value)
                ->update(['es_turno' => false]);

            $this->emitirGanadoresPorBoteEvento($mesaId, $partidaId, 'esperando_confirmacion');

            if ($modoJuego === self::MODO_JUEGO_AUTOMATICA) {
                $resultadoReparto = $this->repartirSaldosGanadoresPartida($partidaId, $mesaId);
                $payloadReparto = $resultadoReparto instanceof \Illuminate\Http\JsonResponse ? $resultadoReparto->getData(true) : [];
                $statusReparto = strtolower((string) ($payloadReparto['status'] ?? $payloadReparto['estatus'] ?? ''));
                $codeReparto = (int) ($payloadReparto['code'] ?? 0);
                if ($statusReparto === 'success' && $codeReparto === 200) {
                    Log::info('[partida][street_transition][auto_reparto_ok]', ['partida_id' => $partidaId, 'mesa_id' => $mesaId,]);
                }
            }
            return;
        }

        $transitionMap = [
            1 => 2, // preflop -> flop
            2 => 3, // flop -> turn
            3 => 4, // turn -> river
        ];

        $nextNroRonda = $transitionMap[$currentNroRonda] ?? null;
        if ($nextNroRonda !== null) {
            $this->advanceToNextStreet($partidaId, $nextNroRonda, $mesaId);
            // return;
        }
    }

    /**
     * Internal helper: advance to the next street by revealing community cards
     * and resetting the turn to the first active player after the dealer.
     * Does NOT emit match_updated (caller handles that).
     */
    private function advanceToNextStreet(int $partidaId, int $nextNroRonda, int $mesaId): void
    {
        Log::info('[partida][advanceToNextStreet][start]', [
            'partida_id' => $partidaId,
            'mesa_id' => $mesaId,
            'next_nro_ronda' => $nextNroRonda,
        ]);

        $partida_ronda = $this->get_partida_ronda_cartas($partidaId, $nextNroRonda);
        $ronda_eje = $this->rondaRepository->get_ronda_ejecutado($partidaId, $nextNroRonda);

        if (!$ronda_eje) {
            Log::warning('[partida][advanceToNextStreet][no_ronda]', [
                'partida_id' => $partidaId,
                'next_nro_ronda' => $nextNroRonda,
            ]);
            return;
        }

        // Skip if already revealed
        if ($ronda_eje->estado_ronda === Estado::EN_CURSO->value) {
            Log::info('[partida][advanceToNextStreet][skip_ya_en_curso]', [
                'partida_id' => $partidaId,
                'mesa_id' => $mesaId,
                'next_nro_ronda' => $nextNroRonda,
                'ronda_id' => $ronda_eje->id ?? null,
            ]);
            return;
        }

        // Update previous rounds' states
        $arrar_cartas_r = $partida_ronda->rondas;
        $comunitarias = null;
        foreach ($arrar_cartas_r as $key => $ronda) {
            if ($ronda->nro_ronda < $nextNroRonda) {
                $this->actualizarRonda($ronda->id, $ronda->estado_ronda);
            }
            if ($nextNroRonda == $ronda->nro_ronda) {
                // actualizarRonda promotes PENDIENTE -> EN_CURSO.
                $this->actualizarRonda($ronda->id, Estado::PENDIENTE->value);
                $comunitarias = $this->rondaService->obtenerCartasComunitariasDeRonda($partidaId, $nextNroRonda);
            }
        }

        // Reset turn: first active player (post-dealer position)
        $this->resetTurnForNewStreet($partidaId);
        Partida::where('id', $partidaId)->update([
            'estado_partida' => Estado::ACTIVA->value,
            'ready_deadline_at' => null,
            'updated_at' => now(),
        ]);

        // Emit legacy card-reveal events for compatibility
        $cartasEmitidas = 0;
        if ($comunitarias) {
            $cartasSinId = [];
            foreach ($comunitarias as $carta) {
                $filteredCarta = (array) $carta;
                unset($filteredCarta['id']);
                $cartasSinId[] = (object) $filteredCarta;
            }
            $cartasEmitidas = count($cartasSinId);

            if (count($cartasSinId) == 3) {
                $this->emitir_evento_cartas_comunitarias($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 4) {
                $this->emitir_evento_cartas_comunitarias_turn($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 5) {
                $this->emitir_evento_cartas_comunitarias_river($mesaId, $partidaId, $cartasSinId);
            }
        }

        Log::info('[partida][advanceToNextStreet][done]', [
            'partida_id' => $partidaId,
            'next_nro_ronda' => $nextNroRonda,
            'mesa_id' => $mesaId,
            'cartas_emitidas' => $cartasEmitidas,
        ]);
    }

    /**
     * Reset turn to the first active player for a new betting street.
     *
     * Rules:
     * - Heads-up (2 active players): dealer/small blind acts first post-flop.
     * - 3+ players: first active player after dealer acts first.
     */
    private function resetTurnForNewStreet(int $partidaId): void
    {
        // Clear all turns
        JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->update(['es_turno' => false]);

        $terminalPlayerIds = $this->obtenerJugadoresTerminales($partidaId);

        $activePlayers = JugadoresPartida::where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'asc')
            ->get();

        if ($activePlayers->isEmpty()) {
            return;
        }

        // Filtramos solo los que pueden actuar (no terminales)
        $playersWhoCanAct = $activePlayers->reject(fn($p) => in_array((int)$p->user_id, $terminalPlayerIds));

        if ($playersWhoCanAct->isEmpty()) {
            return;
        }

        $dealer = $activePlayers->first(function ($player) {
            return (bool) $player->is_dealer === true;
        });

        $firstPlayer = null;
        if ($dealer && $playersWhoCanAct->count() === 2) {
            // Heads-up post-flop rule: The Big Blind (non-dealer) acts FIRST.
            // The dealer (Small Blind) acts LAST.
            $firstPlayer = $playersWhoCanAct->first(function ($player) use ($dealer) {
                return $player->id !== $dealer->id;
            });

            if (!$firstPlayer) {
                $firstPlayer = $dealer;
            }
        } elseif ($dealer) {
            // Buscamos el primero que pueda actuar después del dealer
            $firstPlayer = $playersWhoCanAct->first(function ($player) use ($dealer) {
                return (int)$player->posicion_jugador_en_silla > (int)$dealer->posicion_jugador_en_silla;
            });
        }

        // Fallback: primer jugador que puede actuar (wrap-around)
        if (!$firstPlayer) {
            $firstPlayer = $playersWhoCanAct->first();
        }

        if ($firstPlayer) {
            $firstPlayer->es_turno = true;
            $firstPlayer->update();
        }
    }

    private function determinarSiPasar($partidaID, $rondaId)
    {
        error_log($partidaID);
        error_log($rondaId);
        $primera_apuesta_ronda = $this->apuestaEnRondaRepository->get_primera_apuesta_ronda($rondaId);
        $turno_actual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaID);
        if (is_null($primera_apuesta_ronda) || is_null($turno_actual)) {
            return false;
        }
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


    public function asignarGanadorOQuitarGanador($partida_id, $jugador_id, $accion)
    {
        try {
            $datos = $this->jugadoresPartidaRepository->asignarOQuitarGanador($partida_id, $jugador_id, $accion);
            $this->emitirMatchUpdatedPorPartidaId($partida_id);

            return RespuestaHelper::message(
                'success',
                200,
                'El jugador ha sido designado como ganador.',
                [
                    'data' => $datos
                ]
            );

        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function finalizarPartidaCompleta($mesaId)
    {
        try {
            $partida = $this->partidaRepository->obtenerPartida($mesaId);
            //finalizar jugadores
            $jugadoresPartida = $this->jugadoresPartidaRepository->obtenerPorAtributos([
                'partida_id' => $partida->id,
                'estado_jugador' => Estado::ACTIVO->value
            ]);
            $ids = $jugadoresPartida->pluck('id')->toArray();
            $this->jugadoresPartidaRepository->actualizarMultiplesIds($ids, ['estado_jugador' => Estado::FINALIZADO->value]);

            //finalizar partida
            $partida = $this->partidaRepository->finalizarPartidaCompleta($partida);
            $this->emitirMatchUpdatedPorMesaId($mesaId);

            return RespuestaHelper::message(
                'success',
                200,
                'La partida ha sido finalizada.',
                [
                    'data' => $partida
                ]
            );
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene todas las partidas donde el usuario haya participado.
     * Retorna un resultado paginado con la misma estructura que obtener_info_partida_mesa.
     */




    public function obtener_partidas_usuario($userId)
    {
        $partidas = $this->partidaRepository->obtener_partidas_usuario($userId);

        $this->transformarPaginadorPartidasUsuario($partidas);

        return $partidas;
    }

    public function obtener_query_partidas_usuario($userId)
    {
        return $this->partidaRepository->obtener_query_partidas_usuario($userId);
    }

    public function transformarPaginadorPartidasUsuario($partidas)
    {
        $partidas->getCollection()->transform(function ($partida) {
            return $this->formatearEstructuraPartida($partida);
        });

        return $partidas;
    }

    public function obtener_partidas_usuario_f($userId)
    {
        // Obtener IDs de partidas donde participó el usuario
        $partidaIds = JugadoresPartida::where('user_id', $userId)
            ->pluck('partida_id');

        // Cargar partidas con sus relaciones necesarias para evitar N+1
        $partidas = Partida::whereIn('id', $partidaIds)
            ->with([
                'mesa',
                'jugadores_partidas.user.saldo',
                'rondas' => function ($query) {
                    $query->orderBy('nro_ronda', 'asc');
                }
            ])
            ->orderBy('id', 'desc')
            ->paginate(1);

        // Transformar cada partida en la colección del paginador
        // Separamos datos básicos del modelo y el detalle completo del estado del juego
        $partidas->getCollection()->transform(function ($partida) {
            $estructurada = $this->formatearEstructuraPartida($partida);
            $fullPartida = $estructurada['partida'];

            return [
                // Datos del modelo Partida
                'id' => $partida->id,
                'mesa_id' => $partida->mesa_id,
                'estado_partida' => $partida->estado_partida,
                'ronda_actual' => $fullPartida['ronda_actual'],
                'codigo' => $partida->codigo,
                'monto_total_bote' => $partida->monto_total_bote,
                'modalidad' => $partida->modalidad,
                'estado_juego' => $partida->estado_juego,
                'fecha_hora_iniciado' => $partida->fecha_hora_iniciado,
                'fecha_hora_finalizado' => $partida->fecha_hora_finalizado,

                // Detalle completo del estado de la partida
                'detalle_partida' => [
                    'jugadores' => $fullPartida['jugadores'],
                    'cartas_comunitarias' => $fullPartida['cartas_comunitarias'],
                    'pozos' => $fullPartida['pozos'],
                    'ganadores' => $fullPartida['ganadores'],
                    'turno_actual' => $fullPartida['turno_actual'],
                ]
            ];
        });

        return $partidas;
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
                "listo_siguiente_partida" => (bool) ($jugador->listo_siguiente_partida ?? false),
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
            "modo_juego" => $this->normalizarModoJuego($partida->mesa->modo_juego ?? null),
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
            "turno_actual" => $this->obtenerTurnoActual($partida->id),
            "fase_siguiente_partida" => $this->obtenerResumenEsperaSiguientePartida($partida),
        ];

        return [
            'mesa' => $informacionMesa,
            'partida' => $informacionPartida,
        ];
    }

    public function avanzarRonda($mesaId)
    {
        try {
            $informacion = $this->obtener_info_partida_mesa($mesaId);
            $partidaActual = $this->partidaRepository->get_partida_actual($mesaId);

            if (!$partidaActual) {
                return RespuestaHelper::message(
                    'error',
                    422,
                    'No se puede pasar a la siguiente ronda, la partida no esta en estado ACTIVA.',
                    [
                        'data' => null

                    ]
                );
            }

            $rondaActual = "";

            if (isset($informacion['partida']['id'])) {
                $partidaId = $informacion['partida']['id'];
                $modoJuego = $this->obtenerModoJuegoMesa((int) $mesaId);
                $rondaEnCurso = $this->rondaRepository->first_ronda_en_curso($partidaId);

                if (!$rondaEnCurso) {
                    // Fallback to the latest finalized round if we were waiting for dealer
                    $rondaEnCurso = $this->rondaRepository->ultima_ronda_valida($partidaId);
                }

                if ($rondaEnCurso) {
                    $this->executeStreetTransition($partidaId, (int) $mesaId, $rondaEnCurso, $modoJuego);
                } else {
                    $rondaActual = $this->rondaRepository->avanzarRonda($partidaId);
                }
            } else {
                throw new \Exception("No se pudo encontrar una partida activa para esta mesa.");
            }
            //enviar notificacion por pusher 
            $this->emitirMatchUpdatedPublic((int) $mesaId);

            return RespuestaHelper::message(
                'success',
                200,
                'La ronda avanzó correctamente.',
                [
                    'data' => $informacion,
                    'rondaActual' => $rondaActual
                ]
            );
        } catch (\Throwable $th) {
            return RespuestaHelper::message(
                'error',
                500,
                'Ocurrió un error al avanzar la ronda.',
                [
                    'data' => null,
                    'message' => $th->getMessage()
                ]
            );
        }
    }

    public function ejecutarTimerJugadorTurno($mesaId)
    {
        try {

            $informacion = $this->obtener_info_partida_mesa($mesaId);
            $partidaActual = $this->partidaRepository->get_partida_actual($mesaId);

            if (!$partidaActual) {
                return RespuestaHelper::message(
                    'error',
                    422,
                    'No se puede ejecutar el cronómetro, la partida no esta en estado ACTIVA.',
                    [
                        'data' => null
                    ]
                );
            }

            $jugadorTurno = $informacion['partida']['jugadores']->where('es_turno', true)->first();

            $tiempoJugadorTurno = $informacion['mesa']['tiempo_turno'];


            if (!$jugadorTurno) {
                throw new \Exception("No se pudo encontrar un jugador en turno para esta mesa.");
            }

            if ($jugadorTurno['time_banks_restantes'] <= 0) {
                throw new \Exception("El jugador en turno no tiene tiempo banco disponible.");
            }

            //iniciar tiempo
            $tiempoLimite = now()->addSeconds($tiempoJugadorTurno);

            $jugador = $this->jugadoresPartidaRepository->first_jugador_partida($informacion['partida']['id'], $jugadorTurno['id']);

            $tieneCronometroActivo = $this->jugadoresPartidaRepository->verificar_si_jugador_tiene_cronometro_activo($informacion['partida']['id'], $jugadorTurno['id']);


            if ($tieneCronometroActivo) {
                return RespuestaHelper::message(
                    'success',
                    200,
                    'El tiempo del jugador en turno ya está en curso o ya expiró.',
                    [
                        'data' => $informacion,
                        'tiempo_limite' => $tiempoLimite
                    ]
                );
            }

            $this->jugadoresPartidaRepository->actualizar($jugador, [
                'cronometro_activo' => true
            ]);

            //enviar notificacion por pusher 
            $this->emitirMatchUpdatedPublic((int) $mesaId);

            return RespuestaHelper::message(
                'success',
                200,
                'Cronometro del jugador en turno se inicio correctamente.',
                [
                    'data' => $informacion,
                    'tiempo_limite' => $tiempoLimite

                ]
            );
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function pasarTurnoJugador($mesaId)
    {
        try {
            DB::beginTransaction();

            $partidaActual = $this->partidaRepository->get_partida_actual($mesaId);

            if (!$partidaActual) {
                return RespuestaHelper::message(
                    'error',
                    422,
                    'No se puede pasar el turno, la partida no esta en estado ACTIVA.',
                    [
                        'data' => null
                    ]
                );
            }
            //validar apuesta del turno
            //si la ronda no se encuentra en estado espera
            // $rondaActual = $this->rondaRepository->first_ronda_en_curso($partidaActual->id);
            // $jugadorTurno = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaActual->id);

            // $apuesta = $this->apuestaEnRondaRepository->verificar_apuesta($jugadorTurno->id, $rondaActual->id);
            // if (!$apuesta) {
            //     return RespuestaHelper::message(
            //         'error',
            //         422,
            //         'No se puede pasar el turno, el jugador en turno no tiene apuesta.',
            //         [
            //             'data' => null
            //         ]
            //     );
            // }


            $this->asignarTurno($partidaActual->id);

            // In manual mode, passing the turn might complete the round
            $modoJuego = $this->obtenerModoJuegoMesa((int) $mesaId);
            $rondaEnCurso = $this->rondaRepository->first_ronda_en_curso($partidaActual->id);
            if ($rondaEnCurso) {
                $this->autoAdvanceIfRoundComplete((int) $partidaActual->id, $rondaEnCurso, (int) $mesaId);
            }

            DB::commit();

            $this->emitirMatchUpdatedPublic((int) $mesaId);
            return RespuestaHelper::message(
                'success',
                200,
                'El turno se ha pasado correctamente.',
                [
                    'data' => null

                ]
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    public function retrocederTurnoJugador($mesaId)
    {
        try {
            DB::beginTransaction();
            $partidaActual = $this->partidaRepository->get_partida_actual($mesaId);

            $partidaActual = $this->partidaRepository->get_partida_actual($mesaId);

            if (!$partidaActual) {
                return RespuestaHelper::message(
                    'error',
                    422,
                    'No se puede retroceder el turno, la partida no esta en estado ACTIVA.',
                    [
                        'data' => null
                    ]
                );
            }

            $this->retrocederTurno($partidaActual->id);

            DB::commit();

            $this->emitirMatchUpdatedPublic((int) $mesaId);

            return RespuestaHelper::message(
                'success',
                200,
                'El turno se ha retrocedido correctamente.',
                [
                    'data' => null

                ]
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function listarRondas($partidaId)
    {
        try {
            $rondas = $this->rondaRepository->listarPorAtributo('partida_id', $partidaId);
            return $rondas;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function obtener_info_mesa($mesaId)
    {
        return $this->mesaRepository->first_key($mesaId);
    }

}
