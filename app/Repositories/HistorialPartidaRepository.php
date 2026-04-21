<?php

namespace App\Repositories;

use App\Models\Bitacora;
use App\Models\HistorialPartida;
use App\Repositories\BaseRepository;


class HistorialPartidaRepository extends BaseRepository
{
    public function __construct(HistorialPartida $historial)
    {
        parent::__construct($historial);
    }

    public function all()
    {
        return $this->model->with('partida')
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function obtenerTodos()
    {
        return $this->model->with('partida')
            ->orderBy('created_at', 'desc');
    }









}
