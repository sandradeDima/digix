<?php

namespace App\Repositories;

use App\Models\ApuestaEnRonda;

class ApuestaEnRondaRepository extends BaseRepository
{
    public function __construct(ApuestaEnRonda $apuestaRonda)
    {
        parent::__construct($apuestaRonda);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    public function get_sumaTotal()
    {
        return $this->model
            ->orderBy('created_at', 'asc')->with('user')
            ->paginate(10);
    }
    
    
  




}
