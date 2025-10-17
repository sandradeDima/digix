<?php

namespace App\Models;

use App\Models\Dispositivo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class UserDispositivo extends Model
{
    use HasFactory;
    protected $table="user_dispositivo";
    protected $fillable = [
        'id',
        'user_id',
        'dispositivo_id',
        'fecha_hr_conectado',
        'fecha_hr_desconectado',
        'estado_conectado',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }

    public static function conectedUserDispositivo($userId,$dispositivoId)
    {
        $date = Carbon::now('America/La_Paz');

        $existe = self::where('user_id', $userId)
            ->where('dispositivo_id', $dispositivoId)
            ->whereNull('fecha_hr_desconectado')
            ->first();

        if ($existe) {
            return $existe;
        }

        $datoUD= self::create([
            'fecha_hr_conectado' => $date,
            'user_id'=>$userId,
            'dispositivo_id' => $dispositivoId,
        ]);

        $device= Dispositivo::find($dispositivoId);
        $device->estado_dispositivo= 'ocupado';
        $device->update();
        return $datoUD;
    }
    public static function disconectedUserDispositivo($id){
        $date = Carbon::now('America/La_Paz');
        $model= UserDispositivo::find($id);
        $model->fecha_hr_desconectado=$date;
        $model->estado_conectado= false;
        $model->update();

        $device= Dispositivo::find($model->dispositivo_id);
        $device->estado_dispositivo= 'disponible';
        $device->update();
        return $model;
    }

    public static function isConectedUser($userId,$dispositivoId)
    {
        $datoUD = self::where('user_id', $userId)
            ->where('dispositivo_id',$dispositivoId)
            ->whereNull('fecha_hr_desconectado')
            ->where('estado_conectado',true)
            ->first();
        return $datoUD;
    }
    public static function getConectedDeviceUser($dispositivoId)
    {
        $datoUD = self::where('dispositivo_id',$dispositivoId)
            ->whereNull('fecha_hr_desconectado')
            ->where('estado_conectado',true)
            ->first();
        $user= User::find($datoUD->user_id);
        return $user;
    }
    public static function getConexionActivoUser($userId){
        $datoUD = self::where('user_id',$userId)
            ->whereNull('fecha_hr_desconectado')
            ->where('estado_conectado',true)
            ->first();
        return $datoUD;
    }



    public function user(){
        return $this->belongsTo(User::class );
    }
    public function usuario(){
        return $this->belongsTo(User::class );
    }
    public function dispositivo(){
        return $this->belongsTo(Dispositivo::class );
    }
}
