<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotivoRetiroRequest;
use App\Repositories\MotivoRetiroRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Enums\DefaultRowState;
use App\Services\Configuracion\ConfiguracionService;
use App\Utils\RespuestaMensaje;  
use Throwable;
 
use App\Services\MotivoRetiro\MotivoRetiroService;
use Exception;

class MotivoRetiroController extends Controller
{
   
     protected MotivoRetiroService $motivoRetiroSrv;
     protected ConfiguracionService $configuracionSrv;
     protected $rutaPaginaRaiz = 'Admin/ConfiguracionCajero/Motivos/';
         protected $nombreRuta = 'motivos_retiro';
    public function __construct(MotivoRetiroService $motivoRetiroSrv, ConfiguracionService $configuracionSrv)
    {
        $this->motivoRetiroSrv = $motivoRetiroSrv;
        $this->configuracionSrv = $configuracionSrv;
    }

    public function index(Request $request){
        $orden = $request->get('orden', 'asc');
        $campo = $request->get('campo', 'created_at');
      
        return Inertia::render($this->rutaPaginaRaiz.'index',[  
            'monedas_ingreso' => $this->motivoRetiroSrv->get_monedas_ingreso($campo, $orden),   
            'monedas_retiro'=>$this->motivoRetiroSrv->get_monedas_retiro($campo, $orden),      
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
               // 'monto_ficha_tope'=>$this->configuracionSrv->get_configuracion()
        ] );
    }

    public function paginar(Request $request)
    {
        $query = $this->motivoRetiroSrv->obtenerTodos();
        $resultados = $this->filtrarPaginadoQuery(
            $request,
            $query
        );
        $listaExcel =  $resultados->getCollection()->toArray();

        return response()->json(
            [
                'data' =>  $resultados,
                'listaExcel' => $listaExcel
            ]
        );
    }

      public function create()
    {
      
   
          
        return Inertia::render($this->rutaPaginaRaiz.'nuevo',[
              'datos' => [
                'motivoRetiro' => null
            ]
        ]);
    }


        public function edit($slug) {
        $motivo = $this->motivoRetiroSrv->get_model_slug($slug);
       
        if (empty($motivo)){
            return back()->withErrors('Motivo no encontrado');
        }
        
        return Inertia::render($this->rutaPaginaRaiz.'editar', [
            'datos' => [
                'motivoRetiro' => $motivo
            ]
        ]);
    }
       public function store(MotivoRetiroRequest $request) {

        try{
            $data  = request()->only('descripcion');
     
            $data['estado'] = DefaultRowState::Activo;
        
          $motivo = $this->motivoRetiroSrv->guardar($data);
     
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
            $motivo = $request->only('id','descripcion');
            $motivo['slug'] = $motivo['descripcion'];
            if($request->exists('estado')) {
                $motivo['estado'] = $request->get('estado');
            }

            $marca = $this->motivoRetiroSrv->actualizar($motivo['id'], $motivo);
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
           
            $motivo = $this->motivoRetiroSrv->eliminar($request->get('id'));
         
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
