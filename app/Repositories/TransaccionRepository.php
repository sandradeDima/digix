<?php

namespace App\Repositories;

use App\Models\Transaccion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;


class TransaccionRepository extends BaseRepository
{
    private ?bool $hasRegistradoPorIdColumn = null;

    public function __construct(Transaccion $transaccion)
    {
        parent::__construct($transaccion);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function first_codigo($campo, $code)
    {
        return $this->model->where($campo, $code)->first();
    }

    public function allFiltro($filtro)
    {


        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }
    public function registrar_transaccion($saldo, $evento, $user_id)
    {
        try {
            $date = Carbon::now('America/La_Paz');
            $itemTransac = new Transaccion();
            $itemTransac->monto = $saldo;
            $itemTransac->tipo_transaccion = $evento;
            $itemTransac->fecha_transaccion = $date;
            $itemTransac->user_id = $user_id;
            $itemTransac->save();
            return true;
            return response()->json([
                'status' => 'success',
                'code' => 200,
                'error' => 'Registrado exitosamente.!',
                'message' => $itemTransac
            ], 200);
        }
        catch (\Throwable $th) {
            //throw $th;
            return response()->json([
                'status' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }
    }
    public function registrar_transaccion_saldo($saldo, $accion, $user_id)
    {
        $date = Carbon::now('America/La_Paz');
        $itemTransac = new Transaccion();
        $itemTransac->monto = $saldo;
        $itemTransac->tipo_transaccion = $accion;
        $itemTransac->fecha_transaccion = $date;
        $itemTransac->user_id = $user_id;

        if ($this->supportsRegistradoPorIdColumn()) {
            $itemTransac->registrado_por_id = auth()->id();
        } else {
            Log::warning('[transaccion][registrar_transaccion_saldo][missing_column_registrado_por_id]', [
                'user_id' => $user_id,
                'accion' => $accion,
                'auth_user_id' => auth()->id(),
            ]);
        }

        $this->save($itemTransac);

        return $itemTransac;

    }

    private function supportsRegistradoPorIdColumn(): bool
    {
        if ($this->hasRegistradoPorIdColumn === null) {
            $this->hasRegistradoPorIdColumn = Schema::hasColumn('transacciones', 'registrado_por_id');
        }

        return $this->hasRegistradoPorIdColumn;
    }

    // api
    public function get_saldo_user($user_id)
    {
        return $this->model
            ->where('user_id', $user_id)
            ->first();
    }

    public function listarPorUsuario($usuarioId)
    {
        return Transaccion::where('user_id', $usuarioId)->with('motivo')->orderBy('fecha_transaccion', 'desc');
    }
    public function listarPorUsuario_sp($usuarioId)
    {
        return Transaccion::where('user_id', $usuarioId)->orderBy('fecha_transaccion', 'desc')->limit(10)->get();
    }
}
