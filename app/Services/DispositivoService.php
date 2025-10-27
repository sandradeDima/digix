<?php

namespace App\Services;

use App\Models\Dispositivo;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\UsuarioDispositivoRepository;
use App\Repositories\JugadoresPartidaRepository;
use App\Services\PartidaService;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Enums\Estado;
use Carbon\Carbon;

class DispositivoService extends DispositivoRepository
{
    public function __construct(
        protected  Dispositivo $dispositivo,
        protected SillaRepository $sillaRepository,
        protected UsuarioDispositivoRepository $usuarioDispositivoRepository,
        protected JugadoresPartidaRepository $jugadoresPartidaRepository,
        protected PartidaService $partidaService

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

            $mesaId= $item_silla->mesa_id;
            $this->sillaRepository->update($item_silla);

            $userDispositivos = $this->usuarioDispositivoRepository->obtenerTodaConexionActivaDispositivo( $item->id);
            //verifica si esta conectado
            $date = Carbon::now('America/La_Paz');
            foreach ($userDispositivos as  $userDisp) {
                $userDisp->estado_conectado = 0;
                $userDisp->fecha_hr_desconectado = $date;
                $userId= $userDisp->user_id;
                

                $partida= $this->partidaService->obtenerJugadorConectadoEnDispositivo($mesaId,$userId);
                if ($partida && $partida->jugadores_partidas->isNotEmpty()) {
                    foreach ($partida->jugadores_partidas as $jugador) {
                        $this->jugadoresPartidaRepository->eliminar($jugador);
                    }
                }
                $this->usuarioDispositivoRepository->update($userDisp);
                $this->usuarioDispositivoRepository->eliminar($userDisp);

            }

            

            //eliminar de jugadores partida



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
