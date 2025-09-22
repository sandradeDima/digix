<?php

 namespace App\Services\Configuracion;

use App\Models\Configuraciones;
use App\Repositories\ConfiguracionRepository;
 
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionService
{
    public function __construct(
        protected  ConfiguracionRepository $configuaracionRepository,
 
    ){}

    
 

  
    public function obtenerTodos() {
     
        return $this->configuaracionRepository->obtenerTodos();
    }
  
    public function get_configuracion() {
     
        return $this->configuaracionRepository->get_configuracion();
    }
    public function get_configuracion_id($id) {
     
        return $this->configuaracionRepository->first_key($id);
    }
      public function actualizar(int $id,array $data ): Model {
        try{
            $confi= $this->configuaracionRepository->obtenerPorId($id);
            if(!$confi) {
                throw new Exception('Configuracion no encontrada ID: ' . $id, Response::HTTP_NOT_FOUND );
            }

            $confi->fill($data);
      
            return $this->configuaracionRepository->update($confi);
        } catch (Exception $e){
            throw new Exception($e->getMessage(),$e->getCode());
        }
    }
    public function crearMontoTope($monto){
        return $this->configuaracionRepository->crear([
            'monto_ficha_tope'=>    $monto,
            'slug'=>    'monto-tope-'.$monto
        ]);
    }
 
  
}
