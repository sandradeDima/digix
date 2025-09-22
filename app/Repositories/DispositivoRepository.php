<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Models\Dispositivo;

class DispositivoRepository extends BaseRepository
{
    public function __construct(Dispositivo $dispositivo)
    {
        parent::__construct($dispositivo);
    }

    public function obtenerTodosPaginado()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc');
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }
    public function dispositivo_disponible(){
        return $this->model->active()
        ->where('mesa_id',Null)
        ->orderBy('created_at', 'asc')
        ->get();
    }
    public function get_dispositivo_mesa($code){
        return $this->model->active()->with('mesa')
        ->where('codigo_dispositivo',$code)
        ->first();
    }
    public function all_inactive_p()
    {
        return $this->model->inactive()
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }


    public function allFiltro($filtro)
    {


        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }
    // public function get_user_dispositivo(){
    //     return $this->model->
    //     ->where('codigo_dispositivo',$code)
    //     ->whereNotNull('mesa_id')
    //     ->where('vinculado',1)
    //     ->first();

    // }

    // api
    public function getCount($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id',$mesa_id)
            ->get();
    }


    public function cambiarEstadoDispositivo($dispositivoId, $estado = 'disponible'){
        $dispositivo = $this->model->findOrFail($dispositivoId); 
        return $this->actualizar( $dispositivo,[
            'estado_dispositivo' => $estado
        ]);
    }
    public function obtenerDispositivoPorCodigo($codigo){
         return $this->model->active()
            ->where('codigo_dispositivo', $codigo)
            ->whereNotNull('mesa_id')
            ->where('vinculado', 1)
            ->first();
    }
    public function dispositivoEnEstado($dispositivoId,string $estado){
        return $this->model->active()
            ->where('id',$dispositivoId)
            ->where('estado_dispositivo',$estado)
            ->whereNotNull('mesa_id')
            ->where('vinculado', 1)
            ->exists();
    }






}
