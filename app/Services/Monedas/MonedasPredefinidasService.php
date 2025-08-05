<?php

namespace App\Services\Monedas;

use App\Models\MonedasPredefinidas;
use App\Repositories\MonedasPredefinidasRepository;
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;

class MonedasPredefinidasService
{
    public function __construct(
         protected MonedasPredefinidasRepository $monedasPredefinidasRepository
    ){}

    
    /*public function buscarTodos(string $buscar = null, string $filtro = null, string $orden = null, int $porPagina = 15) {

        return $this->marcaRepository->buscarTodos($buscar,$filtro,$orden,$porPagina);
    }
    */

    public function guardar(array $data): Model {
        $moneda = new MonedasPredefinidas($data);
        return $this->monedasPredefinidasRepository->save($moneda);
    }
    public function existe_moneda_igual_tipo(array $data,$tipo): Bool {
     

       $existe=MonedasPredefinidas::active()
                ->where('tipo', $tipo)
                ->where(function($query) use ($data) {
                    $query->where('monto', $data['monto'])
                        ->orWhere('color', $data['color']);
                })
                ->exists();

           
        return $existe;
    }
  

     public function eliminar(int|string $id){
        try {
            $moneda = $this->monedasPredefinidasRepository->obtenerPorId($id);
       
            if(!$moneda) {
                throw new Exception('Moneda no encontrada ID: ' . $id, Response::HTTP_NOT_FOUND);
            }
            return $this->monedasPredefinidasRepository->eliminar($moneda);
        } catch (Exception $e){
            throw new Exception($e->getMessage(), $e->getCode());
        }
    }


      public function actualizar(int $id, array $data): Model {
        try{
            $moneda = $this->monedasPredefinidasRepository->obtenerPorId($id);
            if(!$moneda) {
                throw new Exception('Moneda no encontrada ID: ' . $id, Response::HTTP_NOT_FOUND );
            }
            $moneda->fill($data);
      
            return $this->monedasPredefinidasRepository->update($moneda);
        } catch (Exception $e){
            throw new Exception($e->getMessage(),$e->getCode());
        }
    }


    /*
    public function get_model_slug($slug){
        try {
            $motivo = $this->monedasPredefinidasRepository->first_slug($slug);
       
            if(!$motivo) {
                throw new Exception('Motivo no encontrado SLUG: ' . $slug, Response::HTTP_NOT_FOUND);
            }
            return $motivo;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), $e->getCode());
        }
    }


    */

   
    public function get_monedas_ingreso($campo = 'created_at', $orden = 'asc'){
        try {
        
            $monedas = $this->monedasPredefinidasRepository->obtenerTodasIngreso($campo,$orden);
            return $monedas;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), $e->getCode());
        }
    }
    public function get_monedas_retiro($campo = 'created_at', $orden = 'asc'){
        try {
            $monedas = $this->monedasPredefinidasRepository->obtenerTodasRetiro($campo,$orden);
            return $monedas;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), $e->getCode());
        }
    }

   

  
  
}
