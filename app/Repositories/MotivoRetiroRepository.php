<?php

namespace App\Repositories;

 
use App\Models\MotivoRetiro;

class MotivoRetiroRepository  extends BaseRepository
{
    public function __construct(MotivoRetiro $motivoRetiro)
    {
        parent::__construct($motivoRetiro);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc') 
            ->paginate(10);
    }
   









}
