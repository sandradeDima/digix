<?php

namespace App\Repositories;

 use App\Repositories\BaseRepository;
use App\Models\Motivo;

class MotivoRepository  extends BaseRepository
{
    public function __construct(Motivo $motivo)
    {
        parent::__construct($motivo);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc') 
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc');
    }
    public function listar_tipo($tipo)
    {
        return $this->model->active() 
        ->where('tipo','=',$tipo)
            ->orderBy('created_at', 'desc')->get();
    }


 public function listar()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc')->get();
    }








}
