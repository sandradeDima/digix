<?php

namespace App\Repositories;

use App\Models\DetalleMotivo;
use App\Repositories\BaseRepository;
 

class DetalleMotivoRepository  extends BaseRepository
{
    public function __construct(DetalleMotivo $detalleMotivo)
    {
        parent::__construct($detalleMotivo);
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


 public function listar()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc')->get();
    }








}
