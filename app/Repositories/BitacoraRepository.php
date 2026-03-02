<?php

namespace App\Repositories;

use App\Models\Bitacora;
use App\Repositories\BaseRepository;
 

class BitacoraRepository  extends BaseRepository
{
    public function __construct(Bitacora $bitacora)
    {
        parent::__construct($bitacora);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc') 
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model->active()->with('user') 
            ->orderBy('created_at', 'desc');
    }

//verificar_no_uso
 public function listar()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc')->get();
    }








}
