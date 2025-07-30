<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Enums\DefaultRowState;
use App\Http\Requests\MonedaPredefinidaRequest;
use App\Services\Monedas\MonedasPredefinidasService;
use App\Utils\RespuestaMensaje;  
use Throwable;
use Exception;
class MonedasPredefinidasController extends Controller
{
    

      protected  MonedasPredefinidasService   $monedasPredefSrv;
     protected $rutaPaginaRaiz = 'Admin/ConfiguracionCajero/Motivos/';
         protected $nombreRuta = 'motivos_retiro';
    public function __construct(MonedasPredefinidasService $monedasPredefSrv)
    {
        $this->monedasPredefSrv = $monedasPredefSrv;
    }


    public function store(MonedaPredefinidaRequest $request) {

        try{
            $data  = request()->only('monto','tipo','color','ingreso_retiro');
     
            $data['estado'] = DefaultRowState::Activo;
          
            $is_ingreso_retiro=$data['ingreso_retiro'];
             if(!$is_ingreso_retiro){
            $this->monedasPredefSrv->guardar($data);
             }else{
             $data["tipo"]='ingreso';
             $this->monedasPredefSrv->guardar($data);
             $data["tipo"]='retiro';
              $this->monedasPredefSrv->guardar($data);
             }
      
        
        
     
            return to_route($this->nombreRuta.'.index',['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);

        }
        catch(Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error'=> $e->getMessage(),
                'estado' => 'error'
            ],$e->getCode());
        }
    }



        public function update(Request $request) {
        try {
            $moneda = request()->only('id','monto','tipo','color','ingreso_retiro');
      
            if($request->exists('estado')) {
                $moneda['estado'] = $request->get('estado');
            }

            $moneda = $this->monedasPredefSrv->actualizar($moneda['id'], $moneda);
            return to_route($this->nombreRuta.'.index',['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);

        }   catch (Exception $e) {
                return response()->json([
                    'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                    'error' => $e->getMessage(),
                    'dato' => "",
                    'estado' => 'error'
                ],$e->getCode());
        }
    }

       public function delete(Request $request) {
        try {
           
            //return $request->get('id');
            $moneda = $this->monedasPredefSrv->eliminar($request->get('id'));
         
            
            return back()->with([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'estado' => RespuestaMensaje::OK
            ]);

         

        } catch (Throwable $e) {
            dd( $e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                "error"=> $e->getMessage(),
                'estado' => 'error'
            ],$e->getCode());
        }
    }

}
