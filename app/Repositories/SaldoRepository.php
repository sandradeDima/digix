<?php

namespace App\Repositories;

use App\Models\Saldo;

class SaldoRepository extends BaseRepository
{
    public function __construct(Saldo $saldo)
    {
        parent::__construct($saldo);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user');
    }
    public function obtenerJugadores()
    {
        return  $this->model
                ->whereHas('user', function ($q) {
                    $q->where('tipo', 'jugador');
                })
                ->with('user')
                ->orderBy('created_at', 'asc');
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function first_codigo($campo,$code)
    {
        return $this->model->where($campo,$code)->first();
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
    public function get_transaccioens_user()
    {
        return $this->model->active()->with('transacciones')
            ->orderBy('created_at', 'asc')
            ->get();
    }



    // api
    public function get_saldo_user($user_id){
        return $this->model
            ->where('user_id',$user_id)
            ->first();
    }
    public function descontarSaldoApuesta($userId, $valorApuesta){
        $msaldo = $this->get_saldo_user($userId);
        $msaldo->saldo -= $valorApuesta;
        $msaldo->update();
    }
    public function verifySaldoAceptado($userId,$montoMinimo){
        $msaldo = $this->get_saldo_user($userId);
        if($msaldo->saldo > $montoMinimo){
            return true;
        }
        return false;
    }
    public function agregarSaldoApuestaPartida($userId, $valorBote){
        $msaldo = $this->get_saldo_user($userId);
        $msaldo->saldo += $valorBote;
        $msaldo->update();
    }



}
