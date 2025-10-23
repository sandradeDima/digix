<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioDispositivoRepository;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Enums\Estado;

class DispositivoService extends DispositivoRepository
{
    public function __construct(
        protected  Dispositivo $dispositivo,
        protected SillaRepository $sillaRepository,
        protected UsuarioDispositivoRepository $usuarioDispositivoRepository
        
    ) {
        parent::__construct($dispositivo);
    }

    function eliminar($dispositivoId)
    {
        try {
            DB::beginTransaction();

            $item = $this->first_key($dispositivoId);
            $item_silla = $this->sillaRepository->first_codigo('dispositivo_id', $item->id);

            $item_silla->dispositivo_id = null;
            $item_silla->estado_silla = Estado::DISPONIBLE->value;
            $this->sillaRepository->update($item_silla);
            $this->sillaRepository->eliminar($item_silla);

            $userDisp = $this->usuarioDispositivoRepository->first_codigo('dispositivo_id', $item->id);
            //verifica si esta conectado
            if($userDisp){
                $userDisp->estado_conectado = 0;
                //$userDisp->estado = 'inactivo';
                $this->usuarioDispositivoRepository->update($userDisp);
                $this->usuarioDispositivoRepository->eliminar($userDisp);

            }


            $item->vinculado = 0;
            $item->estado_dispositivo = Estado::DISPONIBLE->value;
            $this->update($item);
            $this->delete($item);

            DB::commit();

            return to_route('dispositivo.listar');
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    function desvincular($dispositivoId)
    {
        $item = $this->first_key($dispositivoId);
        $item->vinculado = 0;
        $item->mesa_id = NULL;
        $this->update($item);
    }

    function activar($dispositivoId)
    {
        $item = Dispositivo::find($dispositivoId);
        $item->estado = 'activo';
        $item->vinculado = 0;
        $item->mesa_id = NULL;
        $this->update($item);
    }
}
