<?php

namespace App\Repositories;

use App\Enums\Estado;
use App\Models\Silla;

class SillaRepository extends BaseRepository
{
    public function __construct(Silla $silla)
    {
        parent::__construct($silla);
    }

    public function allp()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function get_relation_id($column_id, $id)
    {
        return $this->model->active()->with('mesa', 'dispositivo')
            ->where($column_id, $id)
            ->get();
    }
    public function get_sillas_para_ubicar_user_mesa($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->where('estado_silla', Estado::OCUPADO->value)
            ->whereNotNull('dispositivo_id')
            ->orderBy('orden', 'asc')
            ->get();
    }
    public function get_sillas_para_asignar_rol_mesa($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->where('es_asignado_rol', 'no')
            ->where('estado_silla', 'ocupado')
            ->whereNotNull('dispositivo_id')
            ->orderBy('orden', 'asc')
            ->get();
    }
    public function get_silla_mesa($code)
    {
        return $this->model->active()
            ->where('mesa_id', $code)
            ->whereNull('dispositivo_id')
            ->orderBy('orden', 'asc')
            ->first();
    }
    public function first_silla_dispositivo($dispositivoId)
    {
        return $this->model->active()
            ->where('dispositivo_id', $dispositivoId)
            ->where('estado_silla', 'ocupado')
            ->first();
    }
    public function obtenerSillaAsignadaDispositivo($mesaId, $dispositivoId)
    {
        return $this->model->active()
            ->where('mesa_id', $mesaId)
            ->where('dispositivo_id', $dispositivoId)
            ->orderBy('orden', 'asc')
            ->first();
    }


    // api
    public function getCount($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->get();
    }

    public function cambiarEstadoSilla($dispositivoId, $estado = Estado::DISPONIBLE->value)
    {
        $silla = $this->model->active()->where('dispositivo_id', $dispositivoId)->firstOrFail();
        return $this->actualizar($silla, [
            'estado_silla' => $estado
        ]);
    }


}
