<?php

 namespace App\Services\Configuracion;

use App\Models\Configuraciones;
use App\Repositories\ConfiguracionRepository;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Response;

class ConfiguracionService extends ConfiguracionRepository
{

    public function __construct(
        protected  Configuraciones $configuraciones,
    ) {
        parent::__construct($configuraciones);
    }





    public function obtenerTodos() {

        return $this->obtenerTodos();
    }

    public function get_configuracion() {

        return $this->get_configuracion();
    }
    public function get_configuracion_id($id) {

        return $this->first_key($id);
    }
      public function actualizarConfiguracion(int $id,array $data ): Model {
        try{
            $confi= $this->obtenerPorId($id);
            if(!$confi) {
                throw new Exception('Configuracion no encontrada ID: ' . $id, Response::HTTP_NOT_FOUND );
            }

            $confi->fill($data);

            return $this->update($confi);
        } catch (Exception $e){
            throw new Exception($e->getMessage(), (int) $e->getCode(), $e);
        }
    }
    public function crearMontoTope($monto){
        return $this->crear([
            'monto_ficha_tope'=>    $monto,
            'slug'=>    'monto-tope-'.$monto
        ]);
    }


}
