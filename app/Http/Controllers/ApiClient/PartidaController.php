<?php

namespace App\Http\Controllers\ApiClient;

use App\Events\MostrarCartasComunitarias;
use App\Http\Controllers\Controller;
use App\Services\Configuracion\ConfiguracionService;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use mysql_xdevapi\Exception;

class PartidaController extends Controller
{
    public function __construct(
        protected PartidaService $partidaService,
        protected ConfiguracionService $configuracionSrv,
    ) {
        $this->middleware('auth:api')->except(['get_partida_mesa_local', 'test_pusher', 'get_winner', 'emitir_evento']);
    }
    public function get_winner(Request $request)
    {
        return "prueba";
    }
    public function test_pusher(Request $Request)
    {
        $mesaId = $Request->mesaId;
        $partida = $Request->partida;
        $cartas_comunitarias = $Request->cartas_comunitarias;

        MostrarCartasComunitarias::dispatch($mesaId, $partida, $cartas_comunitarias);
        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Datos recuperado exitosamente!',
            'partida' => $partida,
            'cartas_comunitarias' => $cartas_comunitarias,
        ], 200);
    }

    public function get_partida_mesa_local($codigoMesa)
    {
        try {
            return $this->partidaService->obtenerPartidaMesaLocal($codigoMesa);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function get_partida_mesa(Request $request)
    {
        try {
            return $this->partidaService->obtenerPartidaMesa($request->codigo_mesa);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function emitir_evento(Request $request)
    {
        try {
             $this->partidaService->emitir_evento(
                $request->canal_id,
                $request->evento_nombre,
                $request->evento_datos,
            );
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'message' => 'Evento registrado correctamente!',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function obtener_informacion_partida(Request $request)
    {
        try {

            return $this->partidaService->obtener_info_partida_mesa($request->codigo_mesa);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }
    }
    public function obtener_informacion_partida_actual(Request $request)
    {
        try {
            return $this->partidaService->obtenerInformacionPartidaActual();
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function enviar_informacion_partida(Request $request)
    {
        $webhookUrl = $this->configuracionSrv->obtenerPorAtributo("codigo", "N8N_URL_JSON_INICIAL");

        $data = [
            'message' => 'Hola desde Laravel',
            'user_id' => 123,
            'timestamp' => now()->toISOString(),
            'action' => 'user_registered'
        ];

        // Enviar POST request
        $response = Http::post($webhookUrl->valor, $data);

        if ($response->successful()) {
            $n8nResponse = $response->json();

            return response()->json([
                'status' => 'success',
                'n8n_response' => $n8nResponse
            ]);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Error al enviar'], 500);
        }
    }

    public function actualizar_informacion_partida(Request $request)
    {
        try {
            $data = json_decode($request->getContent());
            return $this->partidaService->actualizarInformacionPartida($data);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function crear_partida($mesa_id)
    {
        try {
            return $this->partidaService->crearPartida($mesa_id);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function iniciar_partida(Request $request)
    {
        try {
            return $this->partidaService->iniciarPartidaPorCodigo($request->codigo_mesa);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function get_cartas_comunitarias(Request $request)
    {
        try {
            $partidaId = $request->partida_id;
            $nroRonda = $request->nro_ronda;
            return $this->partidaService->listarCartasComunitariasRonda($partidaId, $nroRonda);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function get_cartas_preflop_user($partidaId, $userId)
    {
        try {
            return $this->partidaService->listarCartasPreflopUsuario($partidaId, $userId);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function get_repartir_cartas_preflop(Request $request)
    {
        try {
            return $this->partidaService->listarCartasPreflop($request->partida_id);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function get_rondas_partida(Request $request)
    {
        try {
            return $this->partidaService->listarRondasPartida(
                $request->partida_id,
            );
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }



    public function apostar_ficha_en_partida_obligatoria(Request $request)
    {
        try {
            return $this->partidaService->apostarFichaPartidaObligatoria(
                $request->partida_id,
                $request->valor_ficha,
            );
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function apostar_ficha_en_partida(Request $request)
    {
        try {
            return $this->partidaService->apostarFichaPartida(
                $request->valor_ficha,
                $request->partida_id,
                $request->accion_jugador,
                $request->ronda_id,
            );
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function utilizar_time_bank_jugador(Request $request)
    {
        try {
            return $this->partidaService->utilizarTimeBankJugador($request->partida_id);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function guardar_apuestas_jugador(Request $request)
    {
        try {

            return $this->partidaService->guardarApuestasJugador($request->valor_ficha, $request->partida_id, $request->accion_jugador);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function finalizar_partida(Request $request)
    {
        try {
            return $this->partidaService->finalizarPartida($request->partida, $request->ronda);
        } catch (\Exception $e) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
