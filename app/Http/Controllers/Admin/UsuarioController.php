<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Models\Saldo;
use App\Models\User;
use App\Repositories\SaldoRepository;
use App\Repositories\UsuarioRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UsuarioController extends Controller
{
    private $usuarioRepository, $saldoRepository;
    public function __construct(UsuarioRepository $usuarioRepository, SaldoRepository $saldoRepository)
    {
        $this->usuarioRepository = $usuarioRepository;
        $this->saldoRepository = $saldoRepository;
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
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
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
            $item->password = bcrypt($request->password);
            //$item->save();
            $this->usuarioRepository->save($item);

            $item_s = new Saldo();
            $item_s->saldo = 0;
            $item_s->fecha_actualizacion = $this->saldoRepository->get_current_date();
            $item_s->user_id = $item->id;
            // $item_s->save();

            $this->saldoRepository->save($item_s);
            DB::commit();

            return to_route('user.listar');
        } catch (\Throwable $th) {
            //throw $th;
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
            $item->password =  bcrypt($request->password);
        }

        //$item->update();
        $this->usuarioRepository->update($item);
        return to_route('user.listar');
    }
    public function eliminar(Request $request)
    {
        $item = User::find($request->id);
        /*$item->estado= 'inactivo';
        $item->update();*/
        $this->usuarioRepository->delete($item);
        return to_route('user.listar');
    }

    public function vista_360()
    {
        return Inertia::render('Admin/Usuario/vista_360', []);
    }
}
