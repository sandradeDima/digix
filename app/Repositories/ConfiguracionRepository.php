<?php

namespace App\Repositories;

use App\Models\Configuraciones;
use App\Repositories\BaseRepository;
use App\Models\MotivoRetiro;

class ConfiguracionRepository  extends BaseRepository
{
    public function __construct(Configuraciones $configuracion)
    {
        parent::__construct($configuracion);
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
    public function get_configuracion()
    {
        return $this->model->active() 
    
            ->orderBy('created_at', 'desc')->first();
    }
    


 public function listar()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc')->get();
    }








}
