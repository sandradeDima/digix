<?php

namespace App\Http\Controllers\ApiClient;


use App\Http\Controllers\Controller;
use App\Services\Configuracion\ConfiguracionService;
use App\Services\PartidaService;
use Illuminate\Http\Request;
use mysql_xdevapi\Exception;

class PartidaController extends Controller
{
    public function __construct(
        protected PartidaService $partidaService,
        protected ConfiguracionService $configuracionSrv,
    ) {
        $this->middleware('auth:api')->except(['get_partida_mesa_local', 'test_pusher', 'get_winner', 'emitir_evento']);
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

    public function obtener_informacion_partida_actual(Request $request)
    {
        try {
            return $this->partidaService->obtenerInformacionPartidaActual();
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function enviar_informacion_partida(Request $request)
    {
        try {
            $this->partidaService->enviarInformacionPartida($request->mesa_id);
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

    public function actualizar_informacion_partida(Request $request)
    {

        try {
            $data = json_decode($request->getContent());

            return $this->partidaService->actualizarInformacionPartida($data);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function actualizar_apuesta_jugador(Request $request)
    {
        try {
            // return $request->all();
            return $this->partidaService->actualizarApuestaJugador($request->all());
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function obtener_informacion_partida(Request $request)
    {
        try {
            return $this->partidaService->obtener_info_partida_mesa($request->mesa_id);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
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











}
