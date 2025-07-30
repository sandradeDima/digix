<?php
namespace App\Repositories;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
class BaseRepository
{
    protected $model;
    public function __construct(Model $model)
    {
        $this->model =  $model;
    }

    public function all()
    {
        return $this->model->active()->get();
    }

    public function get()
    {
        return $this->model->active()->get();
    }

    public function active()
    {
        return $this->model->active();
    }
    public function first_key($id)
    {
        return $this->model->active()->where('id',$id)->first();
    }
    public function first_slug($slug)
    {
        return $this->model->active()->where('slug',$slug)->first();
    }
    public function get_relation_id($column_id,$id)
    {
        return $this->model->active()->where($column_id,$id)->get();
    }
    public function first_codigo($campo,$code)
    {
        return $this->model->active()->where($campo,$code)->first();
    }

    public function obtenerPorId($id)
    {
        return $this->model->active()->where('id',$id)->first();
    }

    
    public function eliminar(Model $model)
    {
        $model->estado = 'inactivo';
        $model->update();
       // $this->registrarBitacora($model, Constantes::BITACORA_ACCION_ELIMINAR);
        return $model;
    }

    public function save(Model $model)
    {
        $model->save();
        return $model;
    }

    
    public function delete(Model $model)
    {
        $model->estado='inactivo';
        $model->update();
        return $model;
    }

    public function get_current_date(){
        return  Carbon::now('America/La_Paz');
    }
}

?>
