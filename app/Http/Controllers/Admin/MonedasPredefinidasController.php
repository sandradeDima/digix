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

    public function index(Request $request){
        $orden = $request->get('orden', 'asc');
        $campo = $request->get('campo', 'created_at');

        return Inertia::render($this->rutaPaginaRaiz.'index',[
            'monedas_ingreso' => $this->monedasPredefSrv->get_monedas_ingreso($campo, $orden),
            'monedas_retiro'=>$this->monedasPredefSrv->get_monedas_retiro($campo, $orden),
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
               // 'monto_ficha_tope'=>$this->configuracionSrv->get_configuracion()
        ] );
    }

    public function store(MonedaPredefinidaRequest $request)
    {
        DB::beginTransaction();
        try {
            $data  = request()->only('monto', 'tipo', 'color', 'ingreso_retiro');

            $data['estado'] = DefaultRowState::Activo;
            $actual     = $request->actual;
            $opuesto    = $request->opuesto;

            if ($actual === 'registrar_actual') {
                $this->monedasPredefSrv->guardar($data);
            }

            if ($opuesto === 'registrar_opuesto') {
                $data["tipo"] = $request->tipo === 'ingreso' ? 'retiro' : 'ingreso';
                $this->monedasPredefSrv->guardar($data);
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

            /*
            $moneda = request()->only('id','monto','tipo','color','ingreso_retiro');

            if($request->exists('estado')) {
                $moneda['estado'] = $request->get('estado');
            }

            $moneda = $this->monedasPredefSrv->actualizar($moneda['id'], $moneda);

            */
            $moneda = request()->only('id', 'monto', 'tipo', 'color', 'ingreso_retiro');
            $data  = request()->only('monto', 'tipo', 'color', 'ingreso_retiro');
            // $isIngresoOpuesto = $request->ingreso_retiro;

            $valorModel = $this->monedasPredefSrv->actualizar($moneda['id'], $moneda);

            $tipoOpuesto = $request->tipo === 'ingreso' ? 'retiro' : 'ingreso';

            $existe = $this->monedasPredefSrv->existe_moneda_igual_tipo($moneda, $tipoOpuesto);
            if (!$existe) {
                $data["tipo"] = $tipoOpuesto;
                $this->monedasPredefSrv->guardar($data);
            }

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
