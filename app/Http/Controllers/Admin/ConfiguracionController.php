<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfiguracionRequest;
use App\Models\Configuraciones;
use App\Utils\RespuestaMensaje;
use App\Services\Configuracion\ConfiguracionService;
use Exception;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConfiguracionController extends Controller
{
    

      protected ConfiguracionService $configuracionSrv;
     protected $rutaPaginaRaiz = 'Admin/Configuraciones/';
         protected $nombreRuta = 'configuracion';
    public function __construct(ConfiguracionService $configuracionSrv)
    {
        $this->configuracionSrv = $configuracionSrv;
    }

    public function index(){
        //return $this->fichaRepository->allp();

    
       // return $this->configuracionSrv->get_configuracion();
      
        return Inertia::render($this->rutaPaginaRaiz.'index',[
                'configuracion'=>$this->configuracionSrv->get_configuracion(),
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO
        ] );
    }
    public function get_dato(){
       

        return response()->json([
                    'configuracion'=>$this->configuracionSrv->get_configuracion()
                   
                ]);
      
    }


    public function update(ConfiguracionRequest $request)
     {

    try{
        $data = $request->only('id','monto_ficha_tope');
        if(empty($data['id'])){
            $config = $this->configuracionSrv->crearMontoTope($data['monto_ficha_tope']);
        }else{
            $config = $this->configuracionSrv->actualizar($data['id'],$data);
        }
    
        return to_route('configuracion.index');
    } catch (Exception $e) {
                return response()->json([
                    'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                    'error' => $e->getMessage(),
                    'dato' => "",
                    'estado' => 'error'
                ]);
        }
  
  
     }

}
