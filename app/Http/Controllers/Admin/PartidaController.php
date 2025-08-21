<?php

namespace App\Http\Controllers\Admin;

use App\Events\ActualizarJuego;
use App\Events\EsperandoDealer;
use App\Events\FinalizarRonda;
use App\Events\GanadorDesignado;
use App\Events\JugadorRetirado;
use App\Events\ReiniciarPartida;
use App\Models\Cartas;
use App\Models\Dispositivo;
use App\Models\Mesa;
use App\Models\Partida;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use App\Models\Silla;
use App\Repositories\AccionRepository;
use App\Repositories\CartasRepository;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use App\Models\ApuestaEnRonda;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use App\Models\UserDispositivo;
use App\Repositories\BaseRepository;
use App\Repositories\BitacoraRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\RondaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\JuegoRepository;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use mysql_xdevapi\Exception;
use App\Utils\PokerHandEvaluator;
use function Laravel\Prompts\error;
use function PHPUnit\Framework\isNull;

class PartidaController extends Controller
{

    private $mesaRepository, $dispositivoRepository, $sillaRepository, $jugadoresPartidaRepository, $partidaRepository, $cartasRepository, $juegoRepository,
        $accionesRepository, $rondaRepository, $saldoRepository,$bitacoraRepository;
    public function __construct(
        MesaRepository $mesaRepository,
        DispositivoRepository $dispositivoRepository,
        SillaRepository $sillaRepository,
        JugadoresPartidaRepository $jugadoresPartidaRepository,
        PartidaRepository $partidaRepository,
        CartasRepository $cartasRepository,
        AccionRepository $accionesRepository,
        RondaRepository $rondaRepository,
        SaldoRepository $saldoRepository,
        JuegoRepository $juegoRepository,
        BitacoraRepository $bitacoraRepository
    ) {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository = $dispositivoRepository;
        $this->sillaRepository = $sillaRepository;
        $this->cartasRepository = $cartasRepository;

        $this->jugadoresPartidaRepository = $jugadoresPartidaRepository;
        $this->partidaRepository = $partidaRepository;
        $this->accionesRepository = $accionesRepository;
        $this->rondaRepository = $rondaRepository;
        $this->saldoRepository = $saldoRepository;
        $this->juegoRepository = $juegoRepository;
        $this->bitacoraRepository = $bitacoraRepository;
    }

    //

    public function test()
    {
        $cartas_preflop =  array();
        $cartas_barajadas = Cartas::barajar();
        $contador = 0;
        while ($contador < 4) {

            array_push($cartas_preflop, $cartas_barajadas[$contador]);
            $contador++;
        }
        $cartas_usadas = array();
        $cartas_usadas = $this->actualizar_cartas_usadas($cartas_usadas, $cartas_preflop);
        $flop = $this->get_next_cartas($cartas_barajadas, $cartas_usadas, 3);
        $cartas_usadas = $this->actualizar_cartas_usadas($cartas_usadas, $flop);
        $turn = $this->get_next_cartas($cartas_barajadas, $cartas_usadas, 1);
        $cartas_usadas = $this->actualizar_cartas_usadas($cartas_usadas, $turn);
        $river = $this->get_next_cartas($cartas_barajadas, $cartas_usadas, 1);
        $cartas_usadas = $this->actualizar_cartas_usadas($cartas_usadas, $river);

        $cartas_comunitarias = array_merge_recursive($flop, $turn, $river);

        return response()->json([
            'cartas_preflop' => $cartas_preflop,
            'flop' => $flop,
            'turn' => $turn,
            'river' => $river,
            'cartas_usadas' => $cartas_usadas,
            'cartas' => $cartas_barajadas,
            'cartas_comunitarias' => $cartas_comunitarias

        ], 200);
    }
    public function crear_rondas($partida_id, $name_ronda, $nro_ronda, $cartas_comunitarias)
    {

        $ronda = new Ronda();
        $ronda->nombre = $name_ronda;
        $ronda->nro_ronda = $nro_ronda;
        if ($nro_ronda > 1) {
            $ronda->estado_ronda = 'pendiente';
        }

        $ronda->cartas_comunitarias = json_encode($cartas_comunitarias);
        $ronda->partida_id = $partida_id;
        $ronda->save();
    }

    public function actualizar_cartas_usadas($cartas_ini_usuadas, $cartas)
    {
        $aux = $cartas_ini_usuadas;
        foreach ($cartas as $carta) {
            array_push($aux, $carta);
        }
        return $aux;
    }
    public  function get_next_cartas($cartas_iniciales, $cartas_usadas, $nro_cartas)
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

    public function iniciar_partida(Request $request)
    {
        //        error_log('iniciar_partida');
        try {
            $mesa = $this->mesaRepository->first_key($request->mesa_id);
            $partida = Partida::where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', 'en_espera');
                })
                ->latest()->first();

            $partida_encurso = Partida::where('mesa_id', '=', $mesa->id)
                ->where(function ($query) {
                    $query->where('estado_partida', '=', 'en_curso')->orWhere('estado_partida', 'en_pausa');
                })
                ->latest()->first();
            if (!is_null($partida_encurso)) {
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'La partida ya se encuentra en curso.',
                ], 200);
            }


            if ($partida) {
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida->id);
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
                    return response()->json([
                        'status' => 'success',
                        'code' => 200,
                        'message' => 'Existe jugador con saldo insuficiente,por favor debe cargar su saldo.',
                    ], 200);
                }


                DB::beginTransaction();
                $partida->estado_partida = 'en_curso';
                $partida->update();

               // $this->partidaRepository->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);

                //cartas para jugadores
                $partidaId = $partida->id;
                //    $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
                //$jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
                // return $jugadores;
                $cartas_repartidas = Cartas::repartirCartasAJugadores(count($jugadores));

                $arr_cartas =  $cartas_repartidas['jugadorManos'];
                $cartas_restantes = $cartas_repartidas['cartasRestantes'];
                $cartas_comunitarias = Cartas::repartirCartasComunitarias($cartas_restantes);
                // return $cartas_comunitarias->flop;
                $cartasFlop = $cartas_comunitarias['flop'];
                $cartasTurn = $cartas_comunitarias['turn'];
                $cartasRiver = $cartas_comunitarias['river'];
                $cartasComunitarias = $cartas_comunitarias['comunitarias'];

                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];
                //se asigna 2  cartas a cada jugador
                for ($i = 0; $i < count($arr_cartas); $i++) {
                    $cartas = $arr_cartas[$i];
                    $jugador = $jugadores[$i];
                    foreach ($cartas as $key => $carta) {
                        $partida_carta = new PartidaCartas();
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


                $this->crear_rondas($partidaId, 'preflop', 1, $cartas_preflop);
                $this->crear_rondas($partidaId, 'flop', 2, $cartas_flop);
                $this->crear_rondas($partidaId, 'turn', 3, $cartas_turn);
                $this->crear_rondas($partidaId, 'river', 4, $cartas_river);

                //aplicar descuento de apuestas a ciega menor y ciega mayor

                $ronda = $this->rondaRepository->first_ronda_partida($partidaId);
                foreach ($jugadores as $key => $item) {
                    $role_sm_blind_user = $this->jugadoresPartidaRepository->get_is_small_blind($item->partida_id, $item->user_id);
                    $role_big_blind_user = $this->jugadoresPartidaRepository->get_is_big_blind($item->partida_id, $item->user_id);
                    if (!is_null($role_sm_blind_user)) {

                        $role_sm_blind_user->monto_apuesta = $mesa->small_blind;
                        $role_sm_blind_user->update();

                        $model_r = new ApuestaEnRonda();
                        $model_r->monto = $mesa->small_blind;
                        $model_r->accion_jugador = 'small_blind';
                        $model_r->ronda_id = $ronda->id;
                        $model_r->user_id = $item->user_id;
                        $model_r->save();

                        $ronda->estado_ronda = 'en_curso';
                        $ronda->update();

                        $this->saldoRepository->descontarSaldoApuesta($item->user_id, $mesa->small_blind);
                        $this->partidaRepository->actualizarBotePartida($partidaId, $mesa->small_blind);
                    }
                    if (!is_null($role_big_blind_user)) {
                        $role_big_blind_user->monto_apuesta = $mesa->big_blind;
                        $role_big_blind_user->update();

                        $model_rm = new ApuestaEnRonda();
                        $model_rm->monto = $mesa->big_blind;
                        $model_rm->accion_jugador = 'big_blind';
                        $model_rm->ronda_id = $ronda->id;
                        $model_rm->user_id = $item->user_id;
                        $model_rm->save();

                        $ronda->estado_ronda = 'en_curso';
                        $ronda->update();

                        $this->saldoRepository->descontarSaldoApuesta($item->user_id, $mesa->big_blind);
                        $this->partidaRepository->actualizarBotePartida($partidaId, $mesa->big_blind);
                    }
                }

                //asignar turno
                $this->asignarPrimerTurno($partidaId);
                $this->jugadoresPartidaRepository->inicializar_time_banks_partida($partidaId, $mesa->time_bank);


                $dato = array();
                $dato["partida"] = $partida;
                $dato["jugadores"] = $jugadores;
                $dato["cartas_comunitarias_pre_flop"] = $cartas_preflop;
                $dato["cartas_usadas"] = $cartasComunitarias;
                $dato["partida_cartas"] = PartidaCartas::where('partida_id', '=', $partida->id)->get();
                $dato["rondas"] = Ronda::where('partida_id', '=', $partida->id)->get();

                $this->accionesRepository->guardar_accion($dato);

                 $this->partidaRepository->registrarBitacora( $partida, "Actualizar");

                DB::commit();

                //$resp = $this->emitir_evento_get_partida_mesa($partida->mesa_id);
                $resp = $this->partidaRepository->emitir_evento_get_partida_mesa($mesa->codigo);
                if (!$resp) {
                    return response()->json([
                        'status' => 'success',
                        'code' => 200,
                        'message' => 'Ups.. ocurrio un error al emitir el evento',
                    ], 200);
                }

                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => '¡Partida iniciada exitosamente!',
                    // 'cartas'=>$cartas_barajadas

                ], 200);
            }

            DB::rollBack();
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => '¡No se encontró la partida!',

            ], 200);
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

    public function reiniciar_y_iniciar_partida(Request $request)
    {
        try {
            error_log("🔁 reiniciar_y_iniciar_partida()");
            error_log("Request Mesa ID: " . $request->mesa_id);

            $mesa = $this->mesaRepository->first_key($request->mesa_id);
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
                 $this->partidaRepository->registrarBitacora( $partida_activa,BaseRepository::ACCION_ACTUALIZAR); //bitacora
            }

            // Create new partida
            $nueva_partida = new Partida();
            $nueva_partida->mesa_id = $mesa->id;
            $nueva_partida->codigo = "M";
            $nueva_partida->estado_partida = 'en_espera';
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
                    $nuevo_jugador->es_ganador = 0;
                    // Reset roles - they will be reassigned with rotation
                    $nuevo_jugador->is_dealer = false;
                    $nuevo_jugador->is_small_blind = false;
                    $nuevo_jugador->is_big_blind = false;
                    $nuevo_jugador->es_turno = false;
                    $nuevo_jugador->save();
                }

                // Assign rotated roles to the copied players
                $this->asignar_roles_rotados($nueva_partida->id, $mesa->id);

                // Verify role assignment worked correctly
                $this->verificar_asignacion_roles($nueva_partida->id);
            }
            $this->jugadoresPartidaRepository->inicializar_time_banks_partida($nueva_partida->id, $mesa->time_bank);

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
                    $partida_carta = new PartidaCartas();
                    $partida_carta->carta_id = $carta['id'];
                    $partida_carta->user_id = $userId;
                    $partida_carta->partida_id = $nueva_partida->id;
                    $partida_carta->save();
                }
            }

            // Create rounds
            $this->crear_rondas($nueva_partida->id, 'preflop', 1, $this->cargarCartas($cartas_comunitarias['flop']));
            $this->rondaRepository->cambiar_estado_ronda($nueva_partida->id, 'en_curso', 1);
            $this->crear_rondas($nueva_partida->id, 'flop', 2, $this->cargarCartas($cartas_comunitarias['flop']));
            $this->crear_rondas($nueva_partida->id, 'turn', 3, $this->cargarCartas($cartas_comunitarias['turn']));
            $this->crear_rondas($nueva_partida->id, 'river', 4, $this->cargarCartas($cartas_comunitarias['river']));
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
                    $this->aplicar_blind($jugador, $mesa->small_blind, 'small_blind', $ronda, $nueva_partida->id);
                }

                if ($this->jugadoresPartidaRepository->get_is_big_blind($nueva_partida->id, $jugador->user_id)) {
                    error_log(" -> Big Blind aplicado");
                    $this->aplicar_blind($jugador, $mesa->big_blind, 'big_blind', $ronda, $nueva_partida->id);
                }
            }

            // Initialize game state
            $this->asignarPrimerTurno($nueva_partida->id);
            $this->jugadoresPartidaRepository->inicializar_time_banks_partida(
                $nueva_partida->id,
                $mesa->time_bank
            );
            error_log("Primer turno asignado y time banks inicializados");


               $this->partidaRepository->registrarBitacora( $nueva_partida,BaseRepository::ACCION_GUARDAR); //bitacora

            DB::commit();

            JugadorRetirado::dispatch($mesa->id, $nueva_partida->id, "-1");
            error_log("llega antes de Reiniciar partida".$mesa->id);
            ReiniciarPartida::dispatch($mesa->id);
            error_log("llega despues de Reiniciar partida".$mesa->id);
            $this->partidaRepository->emitir_evento_get_partida_mesa($mesa->codigo);
            error_log("🎉 Partida reiniciada exitosamente");

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Partida reiniciada e iniciada exitosamente',
                'nueva_partida_id' => $nueva_partida->id,
                'bote_actual' => $nueva_partida->bote
            ], 200);
        } catch (\Throwable $th) {
            error_log("❌ Error en reiniciar_y_iniciar_partida");
            error_log($th->getMessage());
            error_log($th->getTraceAsString());
            DB::rollBack();

            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Error al reiniciar partida',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    private function aplicar_blind($jugador, $monto, $tipo, $ronda, $partida_id)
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
        $this->partidaRepository->actualizarBotePartida($partida_id, $monto);
    }

    public function asignarPrimerTurno($partidaId)
    {
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
        $numJugadores = count($jugadores);

        error_log("🎯 Asignando primer turno - Jugadores: {$numJugadores}");

        if ($numJugadores == 2) {
            // HEADS-UP PREFLOP: Small Blind (dealer) acts first
            $jugadorSmallBlind = $this->jugadoresPartidaRepository->first_is_small_blind($partidaId);
            if ($jugadorSmallBlind) {
                $jugadorSmallBlind->es_turno = true;
                $jugadorSmallBlind->update();
                error_log(" -> Primer turno asignado a Small Blind (Dealer): user_id={$jugadorSmallBlind->user_id}");
            }
        } else {
            // 3+ PLAYERS PREFLOP: Player to the left of Big Blind acts first (UTG)
            $jugadorBigBlind = $this->jugadoresPartidaRepository->first_is_big_blind($partidaId);
            if ($jugadorBigBlind) {
                $siguienteJugador = $this->jugadoresPartidaRepository->siguienteJugador($partidaId, $jugadorBigBlind->posicion_jugador_en_silla);
                if (!$siguienteJugador) {
                    // If no player after big blind, wrap around to first player
                    $siguienteJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
                }

                if ($siguienteJugador) {
                    $siguienteJugador->es_turno = true;
                    $siguienteJugador->update();
                    error_log(" -> Primer turno asignado a UTG (después de Big Blind): user_id={$siguienteJugador->user_id}");
                }
            }
        }
    }


    public function cargarCartas($cartas)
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


    public function pausar_partida(Request $request)
    {

     DB::beginTransaction();
     try{

              $partida = Partida::where('mesa_id', '=', $request->mesa_id)
            ->where(function ($query) {
                $query->where('estado_partida', '=', 'en_curso')->orWhere('estado_partida', 'en_pausa');
            })
            ->latest()->first();
        if ($partida) {

            $partida->estado_partida =  $partida->estado_partida === 'en_curso' ? 'en_pausa' : 'en_curso';
            $partida->save();

           $this->partidaRepository->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
             DB::commit();
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => '¡Partida actualizada exitosamente!',

            ], 200);
        }

       DB::rollBack();
        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => '¡No se encontró la partida!',

        ], 200);


     }catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }




    }
    public function continuar_partida(Request $request)
    {

            DB::beginTransaction();
                try{

                          $partida = Partida::where('mesa_id', '=', $request->mesa_id)
                            ->where(function ($query) {
                                $query->where('estado_partida', '=', 'en_pausa');
                            })
                            ->latest()->first();
                                    if ($partida) {

                                        $partida->estado_partida = 'en_curso';
                                        $partida->save();

                                        $this->partidaRepository->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
                                        DB::commit();
                                        return response()->json([
                                            'status' => 'success',
                                            'code' => 200,
                                            'message' => '¡Partida actualizada exitosamente!',

                                        ], 200);
                                    }

                                DB::rollBack();
                                return response()->json([
                                    'status' => 'success',
                                    'code' => 200,
                                    'message' => '¡No se encontró la partida!',

                                ], 200);


                }catch (\Throwable $th) {
                        DB::rollBack();
                        return response()->json([
                            'estatus' => 'error',
                            'code' => 500,
                            'error' => 'Ocurrió un error',
                            'message' => $th->getMessage()
                        ], 500);
                    }


    }
    public function crear_partida(Request $request)
    {

        try {




            $mesa =  $this->mesaRepository->get_mesa_id($request->mesa_id);
            if ($mesa->total_user_dispositivos < $mesa->min_jugadores) {
                return response()->json([
                    'status' => 'error',
                    'code' => 200,
                    'message' => 'La cantidad mínima de jugadores conectados es ' . $mesa->min_jugadores,
                    'data' => '',
                ], 200);
            }
            $partida_en_curso = Partida::active()->where('mesa_id', '=', $mesa->id)->where('estado_partida', '=', 'en_espera')->first();



            if (!$partida_en_curso) {


                DB::beginTransaction();
                $dato =  Partida::max('id');
                $newid =     $dato + 1;
                $partida = new Partida();
                $partida->codigo = "M" . $mesa->id . "P" . $newid;
                $partida->mesa_id = $mesa->id;
                $partida->fecha_hora_iniciado = now();


                $partida->save();




                $this->create_jugadores_partida($partida->id, $request->mesa_id);

                //actualizar mesa
                $m_mesa =  $this->mesaRepository->first_key($request->mesa_id);
                $m_mesa->estado_mesa = 'ocupado';
                $m_mesa->update();


                $dato = array();
                $dato["partida"] = Partida::where('id', '=', $partida->id)->first();
                $dato["mesa"] = $m_mesa;
                $this->accionesRepository->guardar_accion($dato);

                $this->partidaRepository->registrarBitacora($partida, BaseRepository::ACCION_ACTUALIZAR);
                DB::commit();


                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => '¡Partida creada exitosamente!',
                    'data' => $partida,
                ], 200);
            } else {
                DB::rollBack();
                return response()->json([
                    'estatus' => 'error',
                    'code' => 200,
                    'error' => 'Ocurrió un error',
                    'message' => 'La Mesa tiene una partida en proceso'
                ], 200);
            }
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

    public function create_jugadores_partida($partida_id, $mesa_id)
    {

        $m_sillas = $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
        $max_time_banks = $this->mesaRepository->get_max_time_bank($mesa_id);
        foreach ($m_sillas as $key => $item_s) {
            $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
            if ($m_user) {
                $item = new JugadoresPartida();
                $item->cantidad_ficha_jugador = 0;
                $item->posicion_jugador_en_silla = $item_s->orden;
                $item->is_small_blind = false;
                $item->is_big_blind = false;
                $item->monto_apuesta = 0;
                $item->partida_id = $partida_id;
                $item->user_id = $m_user->id;
                $item->time_banks_restantes_jugador = $max_time_banks;
                $item->save();
            }
        }

        $this->asignar_roles($partida_id, $mesa_id);
    }
    public function asignar_roles($partida_id, $mesa_id)
    {

        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $totalPartidas = $this->partidaRepository->get_partidas_activo_en_mesa($mesa_id);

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
            }


            /*
            for ($partida = 0; $partida < $totalPartidas; $partida++) {
                if($partida == ($totalPartidas-1)){
                    $numJugadores = count($jugadores);
                    $dealerIndex = $partida % $numJugadores;
                    $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
                    $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;

                    $dealer = $jugadores[$dealerIndex];
                    $smallBlind = $jugadores[$smallBlindIndex];
                    $bigBlind = $jugadores[$bigBlindIndex];

                    $dealer->is_dealer=true;
                    $dealer->update();

                    $smallBlind->is_small_blind=true;
                    $smallBlind->update();

                    $bigBlind->is_big_blind= true;
                    $bigBlind->update();
                }
            }
                */
        }
    }

    /**
     * Assign rotated roles based on previous partida roles
     * This ensures dealer position rotates clockwise for each new partida
     */
    public function asignar_roles_rotados($partida_id, $mesa_id)
    {
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        // Count ALL partidas for this table to get proper rotation
        $totalPartidas = $this->get_total_partidas_mesa($mesa_id);

        error_log("🎯 Asignando roles rotados - Total partidas: {$totalPartidas}, Jugadores: " . count($jugadores));

        if ($totalPartidas >= 1 && !empty($jugadores)) {
            $numJugadores = count($jugadores);

            // Calculate rotation based on total partidas created for this table
            $rotationOffset = ($totalPartidas - 1) % $numJugadores;

            error_log("🔄 Cálculo de rotación: totalPartidas={$totalPartidas}, numJugadores={$numJugadores}, rotationOffset={$rotationOffset}");

            if ($numJugadores == 2) {
                // For 2 players: dealer is also small blind, other player is big blind
                $dealerIndex = $rotationOffset % $numJugadores;
                $bigBlindIndex = ($dealerIndex + 1) % $numJugadores;

                $dealer = $jugadores[$dealerIndex];
                $bigBlind = $jugadores[$bigBlindIndex];

                // Dealer is also small blind in heads-up play
                $dealer->is_dealer = true;
                $dealer->is_small_blind = true;
                $dealer->update();
                error_log(" -> Jugador {$dealer->user_id} (posición {$dealerIndex}): Dealer + Small Blind");

                $bigBlind->is_big_blind = true;
                $bigBlind->update();
                error_log(" -> Jugador {$bigBlind->user_id} (posición {$bigBlindIndex}): Big Blind");

            } else if ($numJugadores >= 3) {
                // For 3+ players: dealer, small blind (next player), big blind (player after small blind)
                $dealerIndex = $rotationOffset % $numJugadores;
                $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
                $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;

                $dealer = $jugadores[$dealerIndex];
                $smallBlind = $jugadores[$smallBlindIndex];
                $bigBlind = $jugadores[$bigBlindIndex];

                $dealer->is_dealer = true;
                $dealer->update();
                error_log(" -> Jugador {$dealer->user_id} (posición {$dealerIndex}): Dealer");

                $smallBlind->is_small_blind = true;
                $smallBlind->update();
                error_log(" -> Jugador {$smallBlind->user_id} (posición {$smallBlindIndex}): Small Blind");

                $bigBlind->is_big_blind = true;
                $bigBlind->update();
                error_log(" -> Jugador {$bigBlind->user_id} (posición {$bigBlindIndex}): Big Blind");
            }
        }
    }

    /**
     * Get total count of all partidas ever created for this table
     */
    private function get_total_partidas_mesa($mesa_id)
    {
        return Partida::where('mesa_id', $mesa_id)->count();
    }

    /**
     * Verify that role assignment worked correctly
     */
    public function verificar_asignacion_roles($partida_id)
    {
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $dealer = null;
        $smallBlind = null;
        $bigBlind = null;

        foreach ($jugadores as $jugador) {
            if ($jugador->is_dealer) $dealer = $jugador;
            if ($jugador->is_small_blind) $smallBlind = $jugador;
            if ($jugador->is_big_blind) $bigBlind = $jugador;
        }

        $numJugadores = count($jugadores);

        if ($numJugadores == 2) {
            if (!$dealer || !$smallBlind || !$bigBlind) {
                error_log("❌ Error en asignación de roles para 2 jugadores");
                return false;
            }
            if ($dealer->user_id !== $smallBlind->user_id) {
                error_log("❌ Error: En juego de 2 jugadores, dealer debe ser también small blind");
                return false;
            }
            error_log("✅ Roles verificados para 2 jugadores - Dealer/SB: {$dealer->user_id}, BB: {$bigBlind->user_id}");
        } else {
            if (!$dealer || !$smallBlind || !$bigBlind) {
                error_log("❌ Error en asignación de roles para {$numJugadores} jugadores");
                return false;
            }
            if ($dealer->user_id === $smallBlind->user_id || $dealer->user_id === $bigBlind->user_id || $smallBlind->user_id === $bigBlind->user_id) {
                error_log("❌ Error: Los roles deben estar en jugadores diferentes para 3+ jugadores");
                return false;
            }
            error_log("✅ Roles verificados para {$numJugadores} jugadores - Dealer: {$dealer->user_id}, SB: {$smallBlind->user_id}, BB: {$bigBlind->user_id}");
        }

        return true;
    }

    public function limpiar_roles_asignados($partida_id, $mesa_id)
    {
        $sillas = $this->sillaRepository->get_sillas_para_asignar_rol_mesa($mesa_id);
        foreach ($sillas as $key => $item_s) {
            $item_s->es_asignado_rol = 'no';
            $item_s->update();
        }
    }

    /*
    public function get_cartas_comunitarias(Request $request)
    {
        try {
            DB::beginTransaction();
            $partidaId = $request->partida_id;
            $nroRonda = $request->nro_ronda;
            $mesaId = $request->mesa_id;
            error_log("Es te es el numero de ronda que llega aqui: " . $nroRonda);
            $partida_ronda = $this->partidaRepository->get_partida_ronda_cartas($partidaId, $nroRonda);
            error_log("$nroRonda");
            error_log("$partidaId");
            $ronda_eje = $this->rondaRepository->get_ronda_ejecutado($partidaId, $nroRonda);
            error_log("ronda_eje".json_encode($ronda_eje));
            if ($request->estadoFinal) {

                $this->finalizar_ronda($partidaId, $nroRonda);
                FinalizarRonda::dispatch($mesaId);

           // $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
            $this->partidaRepository->registrarBitacora($partida_ronda,BaseRepository::ACCION_ACTUALIZAR);  //bitacora

                DB::commit();
                return response()->json([
                    'status' => 'success',
                    'code' => 200,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' fue finalizado',
                    'ronda' => null,
                ], 200);
            }

            if ($ronda_eje->estado_ronda === 'finalizado' || $ronda_eje->estado_ronda === 'en_curso') {

              //    $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
                return response()->json([
                    'status' => 'success',
                    'code' => 403,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' ya fueron consultados',
                    'ronda' => null,
                ], 200);
            }


            $resultado = null;
            $estadoRonda = '';
            $arrar_cartas_r = $partida_ronda->rondas;
            foreach ($arrar_cartas_r as $key => $ronda) {

                if ($ronda->nro_ronda < $nroRonda) {
                    $this->actualizar_ronda($ronda->id, $ronda->estado_ronda);
                }

                if ($nroRonda == $ronda->nro_ronda) {
                    // $estado= $nroRonda==4 ? 'en_curso':'pendiente';
                    $this->actualizar_ronda($ronda->id, 'pendiente');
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
                    if ($resultado === null) {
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
                   $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);  //bitacora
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
            error_log(count($cartasSinId));
            if (count($cartasSinId) == 3) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 4) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias_turn($mesaId, $partidaId, $cartasSinId);
            } else if (count($cartasSinId) == 5) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias_river($mesaId, $partidaId, $cartasSinId);
            }

            //           $ronda_cartas_comunitarias = collect($resultado)->values();
            //            error_log("llega aqui");


            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
                'ronda' => $resultado,
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            error_log("---------------------------------------------- error_cartas_comunitarias  ----------------------------------------------");
            error_log($th->getMessage());
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }
    }
*/

    public function get_cartas_comunitarias(Request $request)
    {
        try {
            DB::beginTransaction();
            $partidaId = $request->partida_id;
            $nroRonda  = $request->nro_ronda;
            $mesaId    = $request->mesa_id;
            error_log($partidaId);
            error_log($nroRonda);
            error_log($mesaId);
            error_log("Es te es el numero de ronda que llega aqui: " . $nroRonda);

            $partida_ronda = $this->partidaRepository->get_partida_ronda_cartas($partidaId, $nroRonda);
            error_log($partida_ronda);

            $ronda_eje = $this->rondaRepository->get_ronda_ejecutado($partidaId, $nroRonda);
            error_log("ronda_eje".json_encode($ronda_eje));

            if ($request->estadoFinal) {
                $this->finalizar_ronda($partidaId, $nroRonda);
                FinalizarRonda::dispatch($mesaId);
                // $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);
                $this->partidaRepository->registrarBitacora($partida_ronda, BaseRepository::ACCION_ACTUALIZAR);

                DB::commit();
                return response()->json([
                    'status'  => 'success',
                    'code'    => 200,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' fue finalizado',
                    'ronda'   => null,
                ], 200);
            }

            if ($ronda_eje->estado_ronda === 'finalizado' || $ronda_eje->estado_ronda === 'en_curso') {
                // $this->rondaRepository->registrarBitacora($ronda_eje,BaseRepository::ACCION_ACTUALIZAR);
                return response()->json([
                    'status'  => 'success',
                    'code'    => 403,
                    'message' => 'Los datos para la ronda ' . $ronda_eje->nombre . ' ya fueron consultados',
                    'ronda'   => null,
                ], 200);
            }

            $resultado = null;
            $arrar_cartas_r = $partida_ronda->rondas; // asumo iterable

            error_log("log bloque before foreach ");
            error_log(json_encode($partida_ronda));
            error_log(json_encode($arrar_cartas_r));
            foreach ($arrar_cartas_r as $key => $ronda) {
                error_log("La key es: $key");
                // Marcar rondas anteriores
                if ($ronda->nro_ronda < $nroRonda) {
                    $this->actualizar_ronda($ronda->id, $ronda->estado_ronda);
                }
                error_log("nro_ronda ".$nroRonda);
                error_log("$ronda ->nro_ronda ".$ronda->nro_ronda);
                if ($nroRonda == $ronda->nro_ronda) {
                    $this->actualizar_ronda($ronda->id, 'pendiente');

                    $comunitarias = [];

                    if ($key == 1) {
                        $cartas_flop_json = $arrar_cartas_r[$key]->cartas_comunitarias ?? '[]';
                        $comunitarias = json_decode($cartas_flop_json) ?: [];
                    }

                    if ($key == 2) {
                        $flop = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias ?? '[]') ?: [];
                        $turn = json_decode($arrar_cartas_r[$key]->cartas_comunitarias ?? '[]') ?: [];
                        // usa índice distinto para no sobrescribir $key
                        foreach ($turn as $i => $value) {
                            $flop[] = (object)$value;
                        }
                        $comunitarias = $flop;
                    }

                    if ($key == 3) {
                        $flop  = json_decode($arrar_cartas_r[$key - 2]->cartas_comunitarias ?? '[]') ?: [];
                        $turn  = json_decode($arrar_cartas_r[$key - 1]->cartas_comunitarias ?? '[]') ?: [];
                        $river = json_decode($arrar_cartas_r[$key]->cartas_comunitarias ?? '[]') ?: [];

                        foreach ($turn as $i => $vTurn) {
                            $flop[] = (object)$vTurn;
                        }
                        foreach ($river as $j => $vRiver) {
                            $flop[] = (object)$vRiver;
                        }
                        $comunitarias = $flop;
                    }

                    // === FIX 1: no uses $resultado[$key] sobre un stdClass ===
                    if ($resultado === null) {
                        $resultado = (object)[
                            'id'                  => $ronda->id,
                            'nro_ronda'           => $ronda->nro_ronda,
                            'nombre'              => $ronda->nombre,
                            'monto_bote'          => $ronda->monto_bote,
                            'cartas_comunitarias' => $comunitarias
                        ];
                    }
                }
            }

            $this->rondaRepository->registrarBitacora($ronda_eje, BaseRepository::ACCION_ACTUALIZAR);
            DB::commit();

            // Guardas de seguridad
            if ($resultado === null) {
                return response()->json([
                    'status'  => 'error',
                    'code'    => 404,
                    'message' => 'No se encontró la ronda solicitada.',
                    'ronda'   => null,
                ], 200);
            }

            error_log("llega a cartasSinmId");
            $cartasSinId = [];
            $lista = $resultado->cartas_comunitarias ?? [];
            // Por si viniera como objeto único, normaliza a array
            if (!is_array($lista)) { $lista = [$lista]; }
            error_log("lista: ".json_encode($lista));
            foreach ($lista as $carta) {
                $filteredCarta = (array)$carta;
                unset($filteredCarta['id']);
                $cartasSinId[] = (object)$filteredCarta;
            }

            error_log("El numero de cartas sin id es: " . count($cartasSinId));
            error_log("las cartas son: ".json_encode($cartasSinId));
            error_log("llega antes de evento esperando dealer");

            EsperandoDealer::dispatch($mesaId, $partidaId, false);
            error_log("se emitio evento esperando dealer");

            if (count($cartasSinId) == 3) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias($mesaId, $partidaId, $cartasSinId);
            } elseif (count($cartasSinId) == 4) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias_turn($mesaId, $partidaId, $cartasSinId);
            } elseif (count($cartasSinId) == 5) {
                $this->partidaRepository->emitir_evento_cartas_comunitarias_river($mesaId, $partidaId, $cartasSinId);
            }

            return response()->json([
                'status'  => 'success',
                'code'    => 200,
                'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
                'ronda'   => $resultado,
            ], 200);

        } catch (\Throwable $th) {
            DB::rollBack();
            error_log("---------------------------------------------- error_cartas_comunitarias  ----------------------------------------------");
            error_log($th->getMessage());
            return response()->json([
                'status'  => 'error',
                'code'    => 500,
                'message' => 'An error occurred',
                'errors'  => $th->getMessage()
            ], 500);
        }
    }


    public function messageError($cod_error, $message)
    {
        return response()->json([
            'status' => 'errors',
            'code' => $cod_error,
            'message' => $message,
            'data' => null,
        ], $cod_error);
    }
    public function actualizar_ronda($rondaId, $estado)
    {
        $itemR = Ronda::find($rondaId);
        $itemR->estado_ronda = $estado === 'pendiente' ? 'en_curso' : 'finalizado';
        $itemR->update();
        return $itemR;
    }

    public function get_ganador2(Request $request)
    {
        try {
            $mesaId = $request->mesaId;
            $jugadores = PartidaCartas::with('carta')->where('partida_id', $request->partida_id)->get();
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
            $rondas = Ronda::where('nro_ronda', '>', 1)->where('partida_id', '=', $request->partida_id)->pluck('cartas_comunitarias');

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
            $this->jugadoresPartidaRepository->actualizarJugadorGanador($request->partida_id, $jugadorGanador['user_id']);
            $partida = $this->partidaRepository->get_bote_partida($request->partida_id);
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
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
                'ganador' => $jugadorGanador
            ], 200);
        } catch (\Exception $e) {
            error_log("Error in get_ganador2: " . $e->getMessage());
            error_log($e->getTraceAsString());
            return response()->json([
                'status' => 'success',
                'code' => 500,
                'message' => 'Ganador del juego, revisado y no seleccionado correctamente.!',
            ], 200);
        }
    }
    public function get_cartas_comunitarias_finalizadas(Request $request)
    {
        // $rondas=Ronda::where('nro_ronda','>',1)->where('partida_id','=',10)->pluck('cartas_comunitarias');
        $rondas = Ronda::where('nro_ronda', '>', 1)->where('partida_id', '=', $request->partidaId)->pluck('cartas_comunitarias');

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
        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Datos de cartas comunitarias recuperado exitosamente.!',
            'cartas_comunitarias' => $cartas_comunitarias
        ], 200);
    }
    public function designarGanador(Request $request)
    {
        //dd($request);
        $validate = $this->jugadoresPartidaRepository->verify_ganador($request->partidaId);
        error_log($validate);
        if ($validate) {
            return response()->json([
                'status' => 'success',
                'code' => 403,
                'message' => 'No se puede continuar, ya se ha determinado el jugador ganador de esta partida.',
            ], 200);
        }

        $this->jugadoresPartidaRepository->actualizarJugadorGanador($request->partidaId, $request->userId);

        $partida = $this->partidaRepository->get_bote_partida($request->partidaId);
        $saldo = $this->saldoRepository->agregarSaldoApuestaPartida($request->userId, $partida->monto_total_bote);

        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
        ], 200);
    }

    public function finalizar_ronda($partida_id, $ronda_id)
    {
        $this->rondaRepository->finalizar_ultima_ronda($partida_id, $ronda_id);
    }

    public function get_botes_partida(Request $request)
    {
        $partida_id = $request->partida_id;
        
        error_log("🔍 Debugging get_botes_partida for partida_id: {$partida_id}");
        
        // First, let's check if the pot exists and has ganador_id
        $potCheck = DB::table('pots')->where('partida_id', $partida_id)->get();
        error_log("🔍 Pot check: " . json_encode($potCheck));
        
        // Check if user with ID 3 exists
        $userCheck = DB::table('users')->where('id', 3)->first();
        error_log("🔍 User ID 3 check: " . json_encode($userCheck));

        // Fixed query with better handling of NULLs in GROUP BY
        $pots = DB::table('pots as p')
            ->selectRaw("
            p.id            AS pot_id,
            p.ronda_id,
            p.amount,
            p.status,
            p.ganador_id,

            /* ───── winner object OR null ───── */
            CASE
                WHEN p.ganador_id IS NULL THEN NULL
                ELSE JSON_OBJECT(
                    'ganador_id',         p.ganador_id,
                    'name',               COALESCE(w.name, 'Unknown'),
                    'username',           COALESCE(w.username, 'unknown'),
                    'profile_photo_path', COALESCE(w.profile_photo_path, '')
                )
            END AS ganador,

            /* ───── eligible players ───── */
            JSON_ARRAYAGG(
                JSON_OBJECT(
                    'user_id',            u.id,
                    'name',               u.name,
                    'username',           u.username,
                    'profile_photo_path', COALESCE(u.profile_photo_path, ''),
                    'contributed',        pp.contributed
                )
            ) AS eligible_players
        ")
            ->join('pot_player as pp', function ($j) {
                $j->on('pp.pot_id', '=', 'p.id')
                    ->where('pp.eligible', 1);
            })
            ->join('users as u', 'u.id', '=', 'pp.user_id')
            ->leftJoin('users as w', 'w.id', '=', 'p.ganador_id')   // winner (nullable)
            ->where('p.partida_id', $partida_id)
            ->groupBy(
                'p.id',
                'p.ronda_id',
                'p.amount',
                'p.status',
                'p.ganador_id'
            )
            ->orderBy('p.id')
            ->get()
            ->map(function ($row) {
                // Debug raw data
                error_log("🔍 Raw pot data: " . json_encode($row));
                
                $row->eligible_players = json_decode($row->eligible_players, true);
                
                // Debug ganador field before processing
                error_log("🔍 Raw ganador field: " . ($row->ganador ?? 'NULL'));
                
                $row->ganador = $row->ganador ? json_decode($row->ganador, true) : null;
                
                // Debug final ganador result
                error_log("🔍 Final ganador result: " . json_encode($row->ganador));
                
                return $row;
            });

        // Debug final result
        error_log("🔍 Final pots result: " . json_encode($pots));
        
        // Alternative simple query for testing
        $simpleTest = DB::table('pots as p')
            ->leftJoin('users as w', 'w.id', '=', 'p.ganador_id')
            ->where('p.partida_id', $partida_id)
            ->select([
                'p.id as pot_id',
                'p.ganador_id',
                'w.name as winner_name',
                'w.username as winner_username'
            ])
            ->get();
        error_log("🔍 Simple test query: " . json_encode($simpleTest));

        return $pots;
    }

    public function determinar_ganador_bote(Request $request)
    {
        $partida_id = $request->partida_id;
        $pot_id = $request->pot_id;
        error_log($partida_id);
        error_log($pot_id);

        //get cartas Comunitarias
        $rondas = Ronda::where('nro_ronda', '>', 1)->where('partida_id', '=', $partida_id)->pluck('cartas_comunitarias');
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
        $cartas_jugadores = DB::table('pots as p')
            ->join('pot_player      as pp', 'pp.pot_id',   '=', 'p.id')
            ->join('partida_cartas  as cj', function ($j) {
                // same player AND same hand/partida
                $j->on('cj.user_id',    '=', 'pp.user_id')
                    ->on('cj.partida_id', '=', 'p.partida_id');
            })
            ->join('cartas          as c',  'c.id',        '=', 'cj.carta_id')
            ->where('p.id', $pot_id)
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
        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
            'winner' => $winner
        ], 200);
    }

    public function asignar_ganador_bote(Request $request){
        try{
            
        $partida_id = $request->partida_id;
        $pot_id = $request->pot_id;
        $user_id = $request->user_id;
        $mesaId = $request->mesa_id;

        error_log("partida_id: " . $partida_id);
        error_log("pot_id: " . $pot_id);
        error_log("user_id: " . $user_id);
        error_log("mesaId: " . $mesaId);

        //obtener info pot
        $pot = DB::table('pots as p')
            ->where('p.id', $pot_id)
            ->first();
        error_log(json_encode($pot));
        $monto_total_bote = $pot->amount;
        $ronda_id = $pot->ronda_id;
        $partida_id = $pot->partida_id;

        //actualizar jugador ganador
        $jugador_ganador = DB::table('pots')
            ->where('id', $pot_id)
            ->first();
        error_log(json_encode($jugador_ganador));
        
        // Update using query builder since we're not using Eloquent model
        // Note: status ENUM allows only 'en_juego' or 'pagado'
        DB::table('pots')
            ->where('id', $pot_id)
            ->update([
                'ganador_id' => $user_id,
                'status' => 'pagado'  // Use 'pagado' instead of 'finalizado'
            ]);
            
        $this->saldoRepository->agregarSaldoApuestaPartida($user_id, $jugador_ganador->amount);
        GanadorDesignado::dispatch($mesaId, $user_id);

        
        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Ganador del juego, revisado y seleccionado correctamente.!',
        ], 200);
        }catch(\Exception $e){
            error_log("Error al asignar ganador del bote: " . $e->getMessage());
            error_log($e->getTraceAsString());
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'Error al asignar ganador del bote.',
            ], 500);
        }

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
                        $partida_carta=new PartidaCartas();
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
}
