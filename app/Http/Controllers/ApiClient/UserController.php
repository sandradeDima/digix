<?php

namespace App\Http\Controllers\ApiClient;

use App\Http\Controllers\Controller;
use App\Models\CartasPrivadas;
use Illuminate\Http\Request;
use App\Events\IgualarApuestaJugador;
use App\Events\PartidaStart;
use App\Events\PasarTurnoJugador;
use App\Events\SalaListaUpdated;
use App\Events\PartidaStatusChanged;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\Mesa;
use App\Models\Silla;
use App\Models\User;
use App\Services\UsuarioService;

class UserController extends Controller
{
    public function __construct(
        protected UsuarioService $usuarioService
    ) {}
    public function getUser(Request $request)
    {
        try {
            return $this->usuarioService->obtenerUsuario($request->get('username'));
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function getMesas(Request $request)
    {
        try {
            return $this->usuarioService->listarMesas();
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function get_cartas_partida_jugador(Request $request)
    {
        try {
            return $this->usuarioService->listarCartasPartidaJugador($request->user_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function get_ganador(Request $request)
    {
        try {
            return $this->usuarioService->obtenerGanador($request->user_id);
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function getSala(Request $request)
    {
        try {
            return $this->usuarioService->obtenerSala($request->get('codigo'));
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function ingresarSala(Request $request)
    {
        try {
            return $this->usuarioService->ingresarSala($request->get('user_id'), $request->get('sala_id'));
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }


    public function declararGanadorRival(Request $request)
    {
        try {
            return $this->usuarioService->declararGanadorRival($request->get('pozo'), $request->get('jugador_id'));
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function pasarTurno(Request $request)
    {
        try {
            return $this->usuarioService->pasarTurno($request->get('codigo'));
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function igualarApuesta(Request $request)
    {
        try {
            return $this->usuarioService->igualarApuesta(
                $request->get('codigo'),
                $request->get('pozo'),
                $request->get('apuesta_general'),
                $request->get("cartas")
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

    public function getCartas(Request $request)
    {
        try {
            return $this->usuarioService->listarCartas();
        } catch (\Throwable $th) {
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }

    public function iniciarJuego(Request $request)
    {
        try {
            return $this->usuarioService->iniciarJuego($request->get('codigo'));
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
