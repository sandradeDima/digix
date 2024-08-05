<?php

namespace App\Repositories;

use App\Models\Ficha;

class FichaRepository extends BaseRepository
{
    public function __construct(Ficha $ficha)
    {
        parent::__construct($ficha);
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
    public function dispositivo_disponible(){
        return $this->model->active()
        ->where('mesa_id',Null)
        ->orderBy('created_at', 'asc')
        ->get();
    }
    public function get_dispositivo_mesa($code){
        return $this->model->active()->with('mesa')
        ->where('codigo_dispositivo',$code)
        ->first();
    }
    public function all_inactive_p()
    {
        return $this->model->inactive()
            ->orderBy('created_at', 'asc')
            ->paginate(10);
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

    // api
    public function get_ficha_user($user_id)
    {
        return $this->model
            ->where('user_id',$user_id)
            ->get();
    }



}
