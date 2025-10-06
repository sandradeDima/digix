<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfiguracionRequest;
use App\Services\Configuracion\ConfiguracionService;
use App\Utils\RespuestaMensaje;
use Exception;
use Inertia\Inertia;

class ConfiguracionController extends Controller
{
    protected $rutaPaginaRaiz = 'Admin/Configuraciones/';
    protected $nombreRuta = 'configuracion';
    public function __construct(protected ConfiguracionService $configuracionSrv) {}
    public function index()
    {
        return Inertia::render($this->rutaPaginaRaiz . 'index', [
            'configuracionFichaMonto' => $this->configuracionSrv->obtenerPorAtributo("codigo", "FICHA_MONTO_MAXIMO"),
            'configuracionN8NUrl' => $this->configuracionSrv->obtenerPorAtributo("codigo", "N8N_URL_JSON_INICIAL"),
            'mensaje' => RespuestaMensaje::MENSAJE_SATISFACTORIO
        ]);
    }
    public function get_dato()
    {
        return response()->json([
            'configuracion' => $this->configuracionSrv->obtenerPorAtributo("codigo", "FICHA_MONTO_MAXIMO")
        ]);
    }
    public function update(ConfiguracionRequest $request)
    {
        try {
            $valor = [
                'valor' => $request->monto_maximo,
            ];
            $config = $this->configuracionSrv->actualizarConfiguracion($request->ficha_monto_id, $valor);
            $valor = [
                'valor' => $request->url,
            ];
            $config = $this->configuracionSrv->actualizarConfiguracion($request->n8n_url_id, $valor);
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
