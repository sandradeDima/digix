<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeletePhotoRequest;
use App\Http\Requests\UpdatePhotoRequest;
use App\Http\Requests\UsuarioRequest;
use App\Models\Saldo;
use App\Models\User;
use App\Repositories\SaldoRepository;
use App\Repositories\UsuarioRepository;
use App\Repositories\TransaccionRepository;
use App\Services\UsuarioService;
use App\Services\TransaccionService;
use App\Utils\RespuestaMensaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Throwable;
use App\Services\PartidaService;
use App\Services\SaldoService;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    private $usuarioRepository, $saldoService, $saldoRepository, $usuarioService, $transaccionService, $partidaService, $transaccionRepository;
    public function __construct(UsuarioRepository $usuarioRepository, SaldoRepository $saldoRepository, UsuarioService $usuarioService, TransaccionService $transaccionService, PartidaService $partidaService, TransaccionRepository $transaccionRepository, SaldoService $saldoService)
    {
        $this->usuarioRepository = $usuarioRepository;
        $this->saldoRepository = $saldoRepository;
        $this->usuarioService = $usuarioService;
        $this->transaccionService = $transaccionService;
        $this->partidaService = $partidaService;
        $this->saldoService = $saldoService;
        $this->transaccionRepository = $transaccionRepository;
    }
    public function index()
    {
        return Inertia::render('Admin/Usuario/index', ['lista' => $this->usuarioRepository->allp()]);
    }
    public function listar()
    {
        return Inertia::render('Admin/Usuario/index', []);
    }
    public function paginar(Request $request)
    {
        $query = $this->usuarioRepository->obtenerTodos();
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
    }
    public function delete(Request $request)
    {
        $item = $this->usuarioRepository->first_key($request->id);
        $item->estado = 'inactivo';
        $item->update();
        return to_route('user.listar');
    }
    public function create()
    {
        $numb = $this->generateNumericPassword(3);
        $passw = 'digix' . $numb;
        return Inertia::render('Admin/Usuario/nuevo', ['passw' => $passw]);
    }
    public function generateNumericPassword($length = 10)
    {
        $numericPassword = '';
        for ($i = 0; $i < $length; $i++) {
            $numericPassword .= random_int(0, 9);
        }
        return $numericPassword;
    }
    public function store(UsuarioRequest $request)
    {
        try {
            DB::beginTransaction();
            $item = new User();
            $item->name = $request->name;
            $item->username = $request->username;
            $item->email = $request->email;
            $item->password = Hash::make($request->password);

            $this->usuarioRepository->save($item);

            $item_s = new Saldo();
            $item_s->saldo = 0;
            $item_s->fecha_actualizacion = $this->saldoRepository->get_current_date();
            $item_s->user_id = $item->id;
            $item_s->estado_cuenta = 'disponible';


            $this->saldoRepository->save($item_s);
            DB::commit();

            return to_route('user.listar');
        } catch (\Throwable $th) {

            DB::rollBack();
        }
    }
    public function edit($id)
    {
        $user = User::find($id);
        return Inertia::render('Admin/Usuario/editar', ['usuario' => $user]);
    }
    public function update(UsuarioRequest $request)
    {
        $item = User::find($request->id);
        $item->name = $request->name;
        $item->username = $request->username;
        $item->email = $request->email;
        if ($request->password) {
            $item->password = bcrypt($request->password);
        }


        $this->usuarioRepository->update($item);
        return to_route('user.listar');
    }
    public function eliminar(Request $request)
    {
        $item = User::find($request->id);
        $this->usuarioRepository->delete($item);
        return to_route('user.listar');
    }

    public function vista_360()
    {
        $jugadores = $this->usuarioService->listadoJugadores();
        // return $jugadores;

        return Inertia::render('Admin/Usuario/perfil', ['listado_jugadores' => $jugadores]);
    }

    public function listadoJugadores()
    {
        try {
            return response()->json(
                [
                    'listado_jugadores' => $this->usuarioService->listadoJugadores(),

                ]
            );
        } catch (Throwable $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode() ?: 500);
        }
    }

    // =========================================================
    // Foto de perfil
    // =========================================================

    /**
     * Sube / reemplaza la foto de perfil del jugador.
     * POST /admin/user-update-photo
     */
    public function updatePhoto(UpdatePhotoRequest $request)
    {
        try {
            $user = User::findOrFail($request->user_id);
            $result = $this->usuarioService->subirFoto($user, $request->file('photo'));

            return response()->json([
                'estado' => 'success',
                'mensaje' => 'Foto actualizada correctamente.',
                'foto_url' => $result['foto_url'],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'estado' => 'error',
                'mensaje' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Elimina la foto de perfil del jugador.
     * POST /admin/user-delete-photo
     */
    public function deletePhoto(DeletePhotoRequest $request)
    {
        try {
            $user = User::findOrFail($request->user_id);
            $this->usuarioService->eliminarFoto($user);

            return response()->json([
                'estado' => 'success',
                'mensaje' => 'Foto eliminada correctamente.',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'estado' => 'error',
                'mensaje' => $e->getMessage(),
            ], 500);
        }
    }


    public function obtenerSaldos($usuarioId)
    {
        try {
            $data = $this->saldoService->mostrar($usuarioId);
            $movimientos = $this->transaccionRepository->listarPorUsuario_sp($usuarioId);
            $partidas = $this->partidaService->obtener_partidas_usuario($usuarioId);



            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'dato' => $data,
                'movimientos' => $movimientos,
                'partidas' => $partidas,
                'usuario_id' => $usuarioId,
                'estado' => 'success'
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], 500);
        }
    }

    public function paginarMovimientos(Request $request, $usuarioId)
    {
        $query = $this->transaccionRepository->listarPorUsuario($usuarioId);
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
    }

    public function paginarPartidas(Request $request, $usuarioId)
    {
        $query = $this->partidaService->obtener_query_partidas_usuario($usuarioId);
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $query
        );
        //  $resultados = $this->partidaService->transformarPaginadorPartidasUsuario($resultados);
        $listaExcel = $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' => $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }
}
