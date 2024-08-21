<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Silla extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'nro_silla',
        'codigo',
        'orden',
        'estado_silla',
        'ganador',
        'es_asignado_rol',
        'estado',
        'dispositivo_id',
        'mesa_id'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];
    public function scopeActive($query){
        return $query->where('estado','activo');
    }
    public static function ocuparSilla($id_dispositivo){
        $model = self::active()->where('dispositivo_id', $id_dispositivo)->first();
        if($model){
            $model->estado_silla='ocupado';
            $model->update();
        }
        return $model ? true : false;
    }
    public static function desocuparSilla($id_dispositivo){
        $model = self::active()->where('dispositivo_id', $id_dispositivo)->first();
        if($model){
            $model->estado_silla='disponible';
            $model->update();
        }
        return $model ? true : false;
    }

    
    public function mesa(){
        return $this->belongsTo(Mesa::class);
    }

    public function dispositivo(){
        return $this->belongsTo(Dispositivo::class);
    }
    public function user_silla(){
        return $this->HasMany(UserSilla::class,'silla_id','id');
    }
}
