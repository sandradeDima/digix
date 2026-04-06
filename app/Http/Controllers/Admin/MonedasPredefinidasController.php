<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DefaultRowState;
use App\Http\Controllers\Controller;
use App\Http\Requests\MonedaPredefinidaRequest;
use App\Services\Monedas\MonedasPredefinidasService;
use App\Utils\RespuestaMensaje;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Throwable;

class MonedasPredefinidasController extends Controller
{
    protected $rutaPaginaRaiz = 'Admin/Configuraciones/MonedasPredefinidas/';
    protected $nombreRuta = 'monedas_predefinidas';
    public function __construct(protected MonedasPredefinidasService $monedasPredefServicio) {}
    public function index(Request $request)
    {
        try {
            $orden = $request->get('orden', 'asc');
            $campo = $request->get('campo', 'created_at');

            return Inertia::render($this->rutaPaginaRaiz . 'index', [
                'monedas_ingreso' => $this->monedasPredefServicio->obtenerMonedasIngreso($campo, $orden),
                'monedas_retiro' => $this->monedasPredefServicio->obtenerMonedasRetiro($campo, $orden),
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
            ]);
        } catch (Throwable $e) {
            DB::rollback();
            return $this->errorResponse($e, __METHOD__);
        }
    }

    public function store(MonedaPredefinidaRequest $request)
    {
        try {
            DB::beginTransaction();
            $data  = request()->only('monto', 'tipo', 'color', 'ingreso_retiro');

            $data['estado'] = DefaultRowState::Activo;
            $actual     = $request->actual;
            $opuesto    = $request->opuesto;

            if ($actual === 'registrar_actual') {
                $this->monedasPredefServicio->guardar($data);
            }

            if ($opuesto === 'registrar_opuesto') {
                $data["tipo"] = $request->tipo === 'ingreso' ? 'retiro' : 'ingreso';
                $this->monedasPredefServicio->guardar($data);
            }

            DB::commit();

            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Throwable $e) {
            DB::rollback();
            return $this->errorResponse($e, __METHOD__);
        }
    }
    public function update(MonedaPredefinidaRequest $request)
    {
        try {

            $moneda = request()->only('id', 'monto', 'tipo', 'color', 'ingreso_retiro');
            $data  = request()->only('monto', 'tipo', 'color', 'ingreso_retiro');

            $this->monedasPredefServicio->actualizar($moneda['id'], $moneda);

            $tipoOpuesto = $request->tipo === 'ingreso' ? 'retiro' : 'ingreso';

            $existe = $this->monedasPredefServicio->existe_moneda_igual_tipo($moneda, $tipoOpuesto);
            if (!$existe) {
                $data["tipo"] = $tipoOpuesto;
                $this->monedasPredefServicio->guardar($data);
            }

            return to_route($this->nombreRuta . '.index', ['mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO]);
        } catch (Exception $e) {
            return $this->errorResponse($e, __METHOD__);
        }
    }
    public function delete(Request $request)
    {
        try {
            $moneda = $this->monedasPredefServicio->eliminar($request->get('id'));

            return back()->with([
                'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO,
                'estado' => RespuestaMensaje::OK
            ]);
        } catch (Throwable $e) {
            return $this->errorResponse($e, __METHOD__);
        }
    }

    private function errorResponse(Throwable $e, string $context)
    {
        $status = $this->resolveStatusCode($e);

        Log::error('[monedas-predefinidas][controller][exception]', [
            'context' => $context,
            'status' => $status,
            'exception_code' => $e->getCode(),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        if (!$this->shouldReturnJson()) {
            return back()->withInput()->with([
                'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
                'status' => 'error',
                'estado' => 'error',
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'mensaje' => RespuestaMensaje::MENSAJE_ERROR,
            'dato' => '',
            'error' => $e->getMessage(),
            'estado' => 'error',
        ], $status);
    }

    private function resolveStatusCode(Throwable $e): int
    {
        $code = (int) $e->getCode();
        if ($code < 400 || $code > 599) {
            return 500;
        }
        return $code;
    }

    private function shouldReturnJson(): bool
    {
        $request = request();
        if ($request->headers->has('X-Inertia')) {
            return false;
        }
        return $request->expectsJson() || $request->wantsJson() || $request->ajax();
    }
}
