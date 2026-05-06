<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Estado;
use App\Http\Controllers\Controller;
use App\Http\Requests\MesaRequest;
use App\Models\Mesa;
use App\Services\MesaService;
use App\Services\PartidaService;
use App\Services\SillaService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use App\Utils\RespuestaHelper;

class MesaController extends Controller
{

    public function __construct(
        protected MesaService $mesaService,
        protected PartidaService $partidaService,
        protected SillaService $sillaService,
    ) {

    }
    public function index()
    {
        try {
            $todos = $this->mesaService->allp();
            return Inertia::render('Admin/Mesa/index', ['lista' => $todos]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function listar()
    {
        return Inertia::render('Admin/Mesa/index', []);
    }
    public function get_modalidades()
    {
        try {
            $query = $this->mesaService->get_modalidades();

            return response()->json(
                [
                    'data' => $query,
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
    public function paginar(Request $request)
    {
        try {
            $query = $this->mesaService->obtenerTodos();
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
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function create()
    {
        return Inertia::render('Admin/Mesa/nuevo');
    }
    public function store(MesaRequest $request)
    {
        try {
            $item = new Mesa();
            $maxId = Mesa::max('id');
            $item->codigo = 'mesa-' . ($maxId + 1);
            $item->descripcion = $request->descripcion . ' ' . ($maxId + 1);
            $item->modalidad = $request->modalidad;
            $item->modo_juego = $request->modo_juego ?? 'semi_automatica';
            $item->max_jugadores = $request->max_jugadores;
            $item->small_blind = $request->small_blind;
            $item->big_blind = $request->big_blind;
            $item->straddle = $request->straddle;
            $this->mesaService->guardar($item);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
        return to_route('mesa.listar');
    }
    public function edit($slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);

            return Inertia::render('Admin/Mesa/editar', ['mesa' => $mesa]);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function update(MesaRequest $request)
    {
        try {
            $item = Mesa::find($request->id);
            $item->codigo = $request->codigo;
            $item->descripcion = $request->descripcion;
            $item->modalidad = $request->modalidad;
            $item->modo_juego = $request->modo_juego ?? $item->modo_juego ?? 'semi_automatica';
            $item->max_jugadores = $request->max_jugadores;

            $item->straddle = $request->straddle;
            $item->small_blind = $request->small_blind;
            $item->big_blind = $request->big_blind;
            $item->time_bank = $request->time_bank;
            $item->max_time_bank = $request->max_time_bank;
            $item->tiempo_turno = $request->tiempo_turno;
            $item->modo_juego = $request->modo_juego;

            $this->mesaService->update($item);
            return to_route('mesa.listar');
        } catch (\Throwable $th) {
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
        try {
            $this->mesaService->eliminar($request->id);
            return to_route('mesa.listar');
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function emitir_evento_mesa_agente(Request $request)
    {
        try {
            DB::beginTransaction();

            $mesa = $this->mesaService->obtenerPorId($request->mesa_id);
            if (!$mesa) {
                throw new Exception("El id de la mesa no es válido.");
            }

            $partida = $this->partidaService->obtener_info_partida_mesa($mesa->id);
            $tieneSnapshotPartida = is_array($partida)
                && isset($partida['partida'])
                && !empty($partida['partida']);

            if ($tieneSnapshotPartida) {
                $this->partidaService->emitir_evento(
                    'channel-mesa-' . $mesa->id,
                    "actualizar_juego",
                    $partida,
                );
                $this->partidaService->emitir_evento(
                    'channel-mesa-' . $mesa->id,
                    "actualizar-juego",
                    $partida,
                );
            } else {
                if ($mesa->estado_mesa == Estado::DISPONIBLE->value) {

                    $jugadores = $this->mesaService->obtenerJugadoresLogeados($mesa->id);
                    if (empty($jugadores)) {
                        Log::info('[mesa][emitir_evento_mesa_agente][skip_empty_usuario_logueado]', [
                            'mesa_id' => $mesa->id,
                        ]);
                        DB::commit();
                        return response()->json([
                            'status' => 'success',
                            'code' => 200,
                            'message' => 'Sin jugadores logueados para emitir evento.',
                        ], 200);
                    }
                    $usuariosLogueados = [
                        "evento" => "usuario_logueado",
                        "mesa_id" => $mesa->id,
                        "estado_mesa" => $mesa->estado_mesa,
                        "jugadores_en_mesa" => $jugadores
                    ];
                    $this->partidaService->emitir_evento(
                        'channel-mesa-' . $mesa->id,
                        "usuario_logueado",
                        $usuariosLogueados,
                    );
                }
            }
            DB::commit();
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Información enviada correctamente!',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function mesa_dipositivos($slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);
            $dispositivos = $this->mesaService->obtenerDispositivos($mesa->id);

            return Inertia::render('Admin/Mesa/Partials/Mesa_dispositivo', $dispositivos);
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function estore_dispositivo(Request $request)
    {
        try {
            $dispositivos = $request->selected_dispositivos;
            $mesa_id = $request->mesa_id;
            $this->mesaService->vincularDispositivo($mesa_id, $dispositivos);

            return to_route('mesa.listar');
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function mesa_sillas($slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);
            $sillas = $this->mesaService->obtenerSillas($mesa->id);

            return Inertia::render('Admin/Mesa/Partials/Mesa_silla', $sillas);
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function mesa_sillas_paginar(Request $request, $slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);
            $sillas = $this->sillaService->obtenerSillas($mesa->id);

            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $sillas
            );
            $listaExcel = $resultados->getCollection()->toArray();

            return response()->json(
                [
                    'data' => $resultados,
                    'mesa' => $mesa,
                    'listaExcel' => $listaExcel
                ]
            );
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function finalizar_grupo(Request $request)
    {
        try {
            $this->mesaService->finalizarGrupo($request->id);
            return to_route('mesa.listar');
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function abrir_mesa(Request $request)
    {
        try {
            $this->mesaService->abrirMesa($request->id);
            return to_route('mesa.listar');
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function cerrar_mesa(Request $request)
    {
        try {
            $this->mesaService->cerrarMesa($request->id);
            return to_route('mesa.listar');
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function controlar_juego($slug)
    {

        try {
            $mesa = $this->mesaService->first_slug($slug);
            $juegoDetalle = $this->mesaService->controlarJuego($mesa->id);

            return Inertia::render('Admin/Mesa/Partials/Mesa_controlJuego', $juegoDetalle);
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function vista_grafica($slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);
            $data = $this->partidaService->obtener_info_partida_mesa($mesa->id);
            //$data = $this->mesaService->vista_test(1);
            return Inertia::render('Admin/Mesa/Partials/Mesa_vista_control_partida', ['data' => $data, 'mesa' => $mesa]);
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function configuracion_partida_actual($slug)
    {
        try {
            $mesa = $this->mesaService->first_slug($slug);
         
          //  $informacion = $this->partidaService->obtener_info_partida_mesa($mesa->id);
            $informacion = $this->json_test_info_partida()->getData(true);

            $rondas = null;
            if ($informacion['partida'] !== null) {
                $rondas = $this->partidaService->listarRondas($informacion['partida']['id']);
            } 
          
 


            return Inertia::render(
                'Admin/Mesa/Partials/Mesa_configuracion_partida_actual',
                [

                    'partidaActual' => $informacion['partida'],
                    'detallesMesa' => $informacion['mesa'],
                    'mesa' => $mesa,
                    'rondas' => $rondas
                ]
            );
        } catch (Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function json_test_info_partida()
    {
        $data = [
            "mesa" => [
                "id" => 4,
                "mesa_id" => "mesa-4",
                "estado_mesa" => "activa",
                "modalidad" => "texas_holdem",
                "modo_juego" => "semi_automatica",
                "small_blind" => 10,
                "big_blind" => 20,
                "max_jugadores" => 10,
                "ronda_actual" => "river",
                "bote_total" => 3000,
                "tiempo_turno" => 20
            ],
            "partida" => [
                "id" => 10,
                "mesa_id" => 4,
                "estado_partida" => "finalizada",
                "ronda_actual" => "river",
                "jugadores" => [
                    [
                        "id" => 7,
                        "name" => "limber",
                        "username" => "limber",
                        "email" => "limber@gmail.com",
                        "saldo" => 4660,
                        "avatar" => "/images/default_user.jpg",
                        "estado_jugador" => "activo",
                        "posicion_silla" => "1",
                        "is_dealer" => 1,
                        "is_small_blind" => 0,
                        "is_big_blind" => 0,
                        "apuesta_ronda" => "0",
                        "apuesta_partida" => 1000,
                        "es_turno" => 0,
                        "cronometro_activo" => 0,
                        "listo_siguiente_partida" => false,
                        "time_banks_restantes" => 5,
                        "cartas_privadas" => [
                            ["valor" => "6", "palo" => "corazones"],
                            ["valor" => "2", "palo" => "diamantes"]
                        ]
                    ],
                    [
                        "id" => 2,
                        "name" => "player 1",
                        "username" => "player1",
                        "email" => "player1@player.com",
                        "saldo" => 710,
                        "avatar" => "/images/default_user.jpg",
                        "estado_jugador" => "activo",
                        "posicion_silla" => "2",
                        "is_dealer" => 0,
                        "is_small_blind" => 1,
                        "is_big_blind" => 0,
                        "apuesta_ronda" => "0",
                        "apuesta_partida" => 1000,
                        "es_turno" => 0,
                        "cronometro_activo" => 0,
                        "listo_siguiente_partida" => false,
                        "time_banks_restantes" => 5,
                        "cartas_privadas" => [
                            ["valor" => "7", "palo" => "treboles"],
                            ["valor" => "8", "palo" => "corazones"]
                        ]
                    ],
                    [
                        "id" => 8,
                        "name" => "oliver",
                        "username" => "oliver",
                        "email" => "developerdimabol@gmail.com",
                        "saldo" => 0,
                        "avatar" => "/images/default_user.jpg",
                        "estado_jugador" => "activo",
                        "posicion_silla" => "3",
                        "is_dealer" => 0,
                        "is_small_blind" => 0,
                        "is_big_blind" => 1,
                        "apuesta_ronda" => "0",
                        "apuesta_partida" => 1000,
                        "es_turno" => 0,
                        "cronometro_activo" => 0,
                        "listo_siguiente_partida" => false,
                        "time_banks_restantes" => 3,
                        "cartas_privadas" => [
                            ["valor" => "J", "palo" => "diamantes"],
                            ["valor" => "9", "palo" => "picas"]
                        ]
                    ]
                ],
                "jugadores_espera" => [],
                "cartas_comunitarias" => [
                    "ronda_actual" => "river",
                    "flop" => [
                        ["valor" => "2", "palo" => "picas"],
                        ["valor" => "8", "palo" => "diamantes"],
                        ["valor" => "2", "palo" => "corazones"]
                    ],
                    "turn" => [
                        ["valor" => "A", "palo" => "diamantes"]
                    ],
                    "river" => [
                        ["valor" => "Q", "palo" => "treboles"]
                    ]
                ],
                "pozos" => [
                    [
                        "pot_id" => 73,
                        "tipo" => "main",
                        "monto" => 3000,
                        "estado" => "cerrado",
                        "jugadores_elegibles" => [
                            ["user_id" => 2, "monto_contribuido" => 1000],
                            ["user_id" => 8, "monto_contribuido" => 1000],
                            ["user_id" => 7, "monto_contribuido" => 1000]
                        ]
                    ]
                ],
                "ganadores" => [
                    [
                        "pot_id" => 73,
                        "user_id" => 7,
                        "user" => [
                            "id" => 7,
                            "name" => "limber",
                            "username" => "limber",
                            "email" => "limber@gmail.com",
                            "email_verified_at" => null,
                            "two_factor_confirmed_at" => null,
                            "current_team_id" => null,
                            "profile_photo_path" => "/images/default_user.jpg",
                            "estado" => "activo",
                            "rol" => "jugador",
                            "created_at" => "2026-04-29T22:07:14.000000Z",
                            "updated_at" => "2026-04-29T22:07:14.000000Z",
                            "profile_photo_url" => "https://digixdev.on-forge.com/storage/images/default_user.jpg"
                        ],
                        "monto_ganado" => 3000,
                        "jugada" => "asignado_manual",
                        "cartas_finales" => []
                    ]
                ],
                "turno_actual" => [
                    "jugador_id" => "",
                    "fase" => "",
                    "acciones_permitidas" => []
                ],
                "fase_siguiente_partida" => [
                    "activa" => false,
                    "modo_juego" => "semi_automatica",
                    "deadline_at" => null,
                    "segundos_restantes" => 0,
                    "jugadores_listos" => 0,
                    "jugadores_totales" => 3,
                    "jugadores_minimos" => 2
                ]
            ]
        ];

        return response()->json($data);
    }

    public function actualizar_modo_juego(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
                'modo_juego' => 'required|string|in:manual,semi_automatica,automatica',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 422,
                    'message' => 'Datos inválidos para actualizar modalidad.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $payload = $validator->validated();
            $mesa = $this->mesaService->cambiar_modo_juego_mesa((int) $payload['mesa_id'], $payload['modo_juego']);

            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Modalidad de juego actualizada correctamente.',
                'data' => [
                    'mesa_id' => (int) $payload['mesa_id'],
                    'modo_juego' => (string) $payload['modo_juego'],
                ],
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function mesa_actualizar_modo_juego(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'mesa_id' => 'required|integer|min:1',
                'modo_juego' => 'required|string|in:manual,semi_automatica,automatica',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 422,
                    'message' => 'Datos inválidos para actualizar modalidad.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $payload = $validator->validated();

            return $this->mesaService->actualizar_modo_juego((int) $payload['mesa_id'], $payload['modo_juego']);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
}
