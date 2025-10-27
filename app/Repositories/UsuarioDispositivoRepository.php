<?php

namespace App\Repositories;

use App\Models\Dispositivo;
use Carbon\Carbon;
use App\Models\UserDispositivo;
use App\Enums\Estado;

class UsuarioDispositivoRepository extends BaseRepository
{
    protected $dispositivoRepo;
    public function __construct(UserDispositivo $user_dispositivo,
    DispositivoRepository $dispositivo_repository
    )
    {
        parent::__construct($user_dispositivo);
        $this->dispositivoRepo = $dispositivo_repository;
    }


    public function conectarUsurioDispositivo($userId, $dispositivoId){
        $date = Carbon::now('America/La_Paz');

        $existe = $this->usuarioConectadoEnDispositivo($userId,$dispositivoId);
        if ($existe) {
            return $existe;
        }
        $modelo= $this->crear([
            'fecha_hr_conectado' => $date,
            'user_id'=>$userId,
            'dispositivo_id' => $dispositivoId,
        ]);
        $this->dispositivoRepo->cambiarEstadoDispositivo($dispositivoId ,Estado::OCUPADO->value);

        return $modelo;

    }
    public function desconectarUsurioDispositivo($userDispositivo){
        $date = Carbon::now('America/La_Paz');

        $modelo= $this->actualizar($userDispositivo,[
            'fecha_hr_desconectado' => $date,
            'estado_conectado' => false,
        ]);
        $this->dispositivoRepo->cambiarEstadoDispositivo($userDispositivo->dispositivo_id ,Estado::DISPONIBLE->value);
        return $modelo;

    }
    public function usuarioConectadoEnDispositivo($userId,$dispositivoId){
        return $this->model
            ->where('user_id', $userId)
            ->where('dispositivo_id', $dispositivoId)
            ->whereNull('fecha_hr_desconectado')
            ->first();
    }
    public function jugadorConectadoEnDispositivo($dispositivoId)
    {
         return $this->model
        ->where('dispositivo_id', $dispositivoId)
        ->whereNull('fecha_hr_desconectado')
        ->first();
    }

    public function getUsuarioConectado($userId){
        $datoUD = $this->model
            ->where('user_id',$userId)
            ->whereNull('fecha_hr_desconectado')
            ->where('estado_conectado',true)
            ->first();
        return $datoUD;
    }
    public function obtenerTodaConexionActivaDispositivo($dispositivoId){
        return $this->model->active()
        ->where('dispositivo_id', $dispositivoId)
        ->where('estado_conectado', true)
        ->whereNull('fecha_hr_desconectado')
        ->get();
    } 





}
