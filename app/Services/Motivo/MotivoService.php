<?php

namespace App\Services\Motivo;


 
use App\Models\Motivo;
use App\Repositories\MonedasPredefinidasRepository;
use App\Repositories\MotivoRepository;
use Illuminate\Http\Response;
use Exception;
use Illuminate\Database\Eloquent\Model;

class MotivoService
{
    public function __construct(
        protected MotivoRepository $MotivoRepository,
         protected MonedasPredefinidasRepository $monedasPredefinidasRepository
    ){}

    
    /*public function buscarTodos(string $buscar = null, string $filtro = null, string $orden = null, int $porPagina = 15) {

        return $this->marcaRepository->buscarTodos($buscar,$filtro,$orden,$porPagina);
    }
    */

    public function guardar(array $data): Model {
        $motivo = new Motivo($data);
        return $this->MotivoRepository->save($motivo);
    }
    public function obtenerTodos() {
     
        return $this->MotivoRepository->obtenerTodos();
    }
    public function listar($tipo) {
     
        return $this->MotivoRepository->listar_tipo($tipo);
    }


      public function eliminar(int|string $id){
        try {
            $motivo = $this->MotivoRepository->obtenerPorId($id);
       
            if(!$motivo) {
                throw new Exception('Motivo no encontrado ID: ' . $id, Response::HTTP_NOT_FOUND);
            }
            return $this->MotivoRepository->eliminar($motivo);
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    public function get_model_slug($slug){
        try {
            $motivo = $this->MotivoRepository->first_slug($slug);
       
            if(!$motivo) {
                throw new Exception('Motivo no encontrado SLUG: ' . $slug, Response::HTTP_NOT_FOUND);
            }
            return $motivo;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

   
    public function get_monedas_ingreso($campo = 'created_at', $orden = 'asc'){
        try {
        
            $monedas = $this->monedasPredefinidasRepository->obtenerTodasIngreso($campo,$orden);
            return $monedas;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
    public function get_monedas_retiro($campo = 'created_at', $orden = 'asc'){
        try {
            $monedas = $this->monedasPredefinidasRepository->obtenerTodasRetiro($campo,$orden);
            return $monedas;
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }

   

    public function actualizar(int $id, array $data): Model {
        try{
            $motivo = $this->MotivoRepository->obtenerPorId($id);
            if(!$motivo) {
                throw new Exception('Motivo no encontrado ID: ' . $id, Response::HTTP_NOT_FOUND );
            }
            $motivo->fill($data);
      
            return $this->MotivoRepository->update($motivo);
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
  
}
