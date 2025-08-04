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
use Illuminate\Support\Facades\DB;

class MonedasPredefinidasController extends Controller
{


    protected  MonedasPredefinidasService   $monedasPredefSrv;
    protected $rutaPaginaRaiz = 'Admin/Configuraciones/MonedasPredefinidas/';
    protected $nombreRuta = 'monedas_predefinidas';
    public function __construct(MonedasPredefinidasService $monedasPredefSrv)
    {
        $this->monedasPredefSrv = $monedasPredefSrv;
    }

    public function index()
    {
        return Inertia::render($this->rutaPaginaRaiz . 'index', [
            'monedas_ingreso' => $this->monedasPredefSrv->get_monedas_ingreso(),
            'monedas_retiro' => $this->monedasPredefSrv->get_monedas_retiro(),
            'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
            // 'monto_ficha_tope'=>$this->configuracionSrv->get_configuracion()
        ]);
    }

    public function store(MonedaPredefinidaRequest $request)
    {
        DB::beginTransaction();
        try {
            $data  = request()->only('monto', 'tipo', 'color', 'ingreso_retiro');

            $data['estado'] = DefaultRowState::Activo;
            $tipo_retiro = 'retiro';
            $tipo_ingreso = 'ingreso';

            $is_ingreso_retiro = $data['ingreso_retiro'];

            $mensaje = "El monto o color ya se encuentra registrado en";



            if (!$is_ingreso_retiro) {
                $this->monedasPredefSrv->guardar($data);
            } else {

                $existe_moneda_ingreso = $this->monedasPredefSrv->existe_moneda_igual_tipo($data, $tipo_ingreso);
                $existe_moneda_retiro = $this->monedasPredefSrv->existe_moneda_igual_tipo($data, $tipo_retiro);
                if (!$existe_moneda_ingreso && !$existe_moneda_retiro) {
                    $data["tipo"] = $tipo_ingreso;
                    $this->monedasPredefSrv->guardar($data);
                    $data["tipo"] =  $tipo_retiro;
                    $this->monedasPredefSrv->guardar($data);
                } else {

                    /* if($data["tipo"]==$tipo_ingreso){

                                            return redirect()->back()->with([
                                                'mensaje' => $mensaje . " Retiro ¿Desea continuar solo con Ingreso?",
                                                'estado' => 'error',
                                                'data' => $data, // opcional
                                            ]);
                          }else{
                            if($data["tipo"]==$tipo_retiro){

                                    return redirect()->back()->with([
                                                'mensaje' => $mensaje . " Ingreso ¿Desea continuar solo con Retiro?",
                                                'estado' => 'error',
                                                'data' => $data, // opcional
                                            ]);

                            }
                          }
                          */


                    if ($existe_moneda_ingreso || $existe_moneda_retiro) {
                        $tipo_existente = $existe_moneda_ingreso ? 'Ingreso' : 'Retiro';
                        $mensaje = "El monto o color ya se encuentra registrado en {$tipo_existente}. ¿Desea continuar solo con el otro tipo?";
                        DB::commit();
                        return response()->json([
                            'confirmacion_requerida' => true,
                            'mensaje' => $mensaje,
                            'estado' => 'advertencia',
                            'data' => $data,
                        ]);
                    }
                }
            }


            DB::commit();

            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Throwable $e) {
            DB::rollback();
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                'error' => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }



    public function update(MonedaPredefinidaRequest $request)
    {
        try {
            $moneda = request()->only('id', 'monto', 'tipo', 'color', 'ingreso_retiro');

            if ($request->exists('estado')) {
                $moneda['estado'] = $request->get('estado');
            }

            $moneda = $this->monedasPredefSrv->actualizar($moneda['id'], $moneda);
            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Exception $e) {
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'error' => $e->getMessage(),
                'dato' => "",
                'estado' => 'error'
            ], $e->getCode());
        }
    }

    public function delete(Request $request)
    {
        try {

            //return $request->get('id');
            $moneda = $this->monedasPredefSrv->eliminar($request->get('id'));


            return back()->with([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'estado' => RespuestaMensaje::OK
            ]);
        } catch (Throwable $e) {
            dd($e->getMessage());
            return response()->json([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'dato' => "",
                "error" => $e->getMessage(),
                'estado' => 'error'
            ], $e->getCode());
        }
    }
}
