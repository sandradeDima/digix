<?php

namespace App\Repositories;

use App\Models\LinkCode;
use App\Repositories\BaseRepository;

class LinkCodeRepository  extends BaseRepository
{
    public function __construct(LinkCode $linkCode)
    {
        parent::__construct($linkCode);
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


    public function listar()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')->get();
    }

}
