<?php
namespace App\Repositories;

use App\Models\Bitacora;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class BaseRepository
{
    protected $model;
    const ACCION_GUARDAR = 'Guardar';
    const ACCION_ELIMINAR = 'Eliminar';
    const ACCION_ACTUALIZAR = 'Actualizar';
    public function __construct(Model $model)
    {
        $this->model = $model;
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
        return $this->model->active()->where('id', $id)->first();
    }
    public function first_slug($slug)
    {
        return $this->model->active()->where('slug', $slug)->first();
    }
    public function get_relation_id($column_id, $id)
    {
        return $this->model->active()->where($column_id, $id)->get();
    }
    public function first_codigo($campo, $code)
    {
        return $this->model->active()->where($campo, $code)->first();
    }

    public function obtenerPorId($id)
    {
        return $this->model->active()->where('id', $id)->first();
    }


    public function eliminar(Model $model)
    {
        $model->estado = 'inactivo';
        $model->update();
        $this->registrarBitacora($model, self::ACCION_ELIMINAR);
        // $this->registrarBitacora($model, Constantes::BITACORA_ACCION_ELIMINAR);
        return $model;
    }

    public function eliminarPorAtributo($campo, $textBusqueda)
    {
        $this2 = $this->model->active()->where($campo, $textBusqueda)->get();
        foreach ($this2 as $model) {
            $this->eliminar($model);
        }
    }

    public function eliminarPorAtributos($condicion)
    {
        $this2 = $this->listarPorAtributos($condicion);
        foreach ($this2 as $model) {
            $this->eliminar($model);
        }
    }

    public function save(Model $model)
    {
        $model->save();
        $this->registrarBitacora($model, self::ACCION_GUARDAR);
        return $model;
    }
    public function guardarTodo(array $data)
    {
        $model = $this->model->create($data);
        $this->registrarBitacora($model, self::ACCION_GUARDAR);
        return $model;
    }
    public function update(Model $model)
    {
        $model->update();
        $this->registrarBitacora($model, self::ACCION_ACTUALIZAR);
        return $model;
    }
    public function crear(array $datos)
    {
        $model = $this->model->create($datos);
        $this->registrarBitacora($model, self::ACCION_GUARDAR);

        return $model;
    }

    public function actualizar(Model $model, array $datos)
    {
        $model->update($datos);
        $model->refresh();
        $this->registrarBitacora($model, self::ACCION_ACTUALIZAR);

        return $model;
    }


    public function eliminarArrayId(array $ids)
    {
        $this->model->whereIn('id', $ids)->update(['estado' => 'inactivo']);
        $this->registrarBitacora($ids, self::ACCION_ELIMINAR);
        return true;
    }



    public function delete(Model $model)
    {
        $model->estado = 'inactivo';
        $model->update();
        $this->registrarBitacora($model, self::ACCION_ELIMINAR);
        return $model;
    }

    public function get_current_date()
    {
        return Carbon::now('America/La_Paz');
    }


    public function registrarBitacora($model, $accion)
    {
        try {
            $bitacora = new Bitacora();
            $bitacora->objeto = class_basename($this->model);
            $bitacora->accion = $accion;
            $bitacora->login = Auth::user()->name;
            $bitacora->datos = json_encode($model);
            $bitacora->save();
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
        }
    }

    public function obtenerPorAtributo($campo, $textBusqueda)
    {
        $this2 = $this->model->active()->where($campo, $textBusqueda)->first();
        return $this2;
    }
    public function obtenerPorAtributos($condicion)
    {
        $this2 = $this->model->active()->where($condicion)->first();
        return $this2;
    }


    public function listarPorAtributo($campo, $textBusqueda)
    {
        $this2 = $this->model->active()->where($campo, $textBusqueda)->get();
        return $this2;
    }

    public function listarPorAtributos($condicion)
    {
        $this2 = $this->model->active()->where($condicion)->get();
        return $this2;
    }

    public function actualizarMultiplesIds(array $ids, array $datos)
    {
        $this->model->whereIn('id', $ids)->update($datos);
        $this->registrarBitacora($ids, self::ACCION_ACTUALIZAR);
        return true;
    }
}

?>