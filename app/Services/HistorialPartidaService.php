<?php

namespace App\Services;

use App\Models\HistorialPartida;
use App\Repositories\HistorialPartidaRepository;
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;

class HistorialPartidaService extends HistorialPartidaRepository
{
    public function __construct( HistorialPartida $historial,
        protected  HistorialPartidaRepository $historialPartidaRepository,
 
    ){
                 parent::__construct($historial);

    }
    
  
   public function save_historial(array $data)
    {
      

        try {
           
                 $historial = $this->crear($data);
        
            
            return $historial;

        } catch (Exception $e) {
            
            throw $e;  
        }
    }
    
  
}
