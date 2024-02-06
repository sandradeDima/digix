<?php
namespace App\Repositories;
use Illuminate\Database\Eloquent\Model;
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
    public function first_key($id)
    {
        return $this->model->active()->where('id',$id)->first();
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
}

?>
