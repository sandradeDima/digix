<?php

namespace App\Services\Bitacora;

use App\Models\Bitacora;
use App\Repositories\BitacoraRepository;
 
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;

class BitacoraService
{
    public function __construct(
        protected  BitacoraRepository $bitacoraRepository,
 
    ){}

    
 

  
    public function obtenerTodos() {
     
        return $this->bitacoraRepository->obtenerTodos();
    }


 
  
}
