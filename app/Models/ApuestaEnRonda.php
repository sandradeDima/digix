<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class ApuestaEnRonda extends Model
{
    use HasFactory;
    protected $table="apuestas_en_ronda";
    protected $fillable = [
        'id',
        'monto',
        'accion_jugador',
        'ronda_id',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function user(){
        return $this->belongsTo(User::class );
    }
    public static function find_apuesta_mayor($ronda_id)
    {        
        $model_ra = self::where('ronda_id', $ronda_id)
        ->orderBy('monto','desc')
        ->first();
        return $model_ra;
    }
    public static function find_apuesta_mayor_en_ronda($ronda_id){
        //return the max apuesta in ronda, keep in mind that a user can have more than one apuesta, sum all the apuestas of the user and return the max, only return {monto:int}
        $model_ra = self::where('ronda_id', $ronda_id)
        ->select(DB::raw('SUM(monto) as monto'))
        ->orderBy('monto','desc')
        ->groupBy('user_id')
        ->first();
        return $model_ra;
    }
    public static function first_apuesta_ronda_user($rondaId,$userId){        
        $result = self::where('ronda_id',$rondaId)
                ->where('user_id',$userId)
                ->select(DB::raw('SUM(monto) as monto'))
                ->first();
        
        if ($result) {
            $result->monto = $result->monto ?? 0;
        }
        
        return $result;
    }
    public static function find_apuesta_mayor_rondas($idsRonda)
    {
        $model_ra = self::whereIn('ronda_id', $idsRonda)
        ->select(DB::raw('SUM(monto) as monto'))
        ->orderBy('monto','desc')
        ->groupBy('user_id')
        ->first();
        return $model_ra;
    }
    public static function find_apuestas_user($idsRonda,$userId)
    {
        return  self::whereIn('ronda_id', $idsRonda)
        ->where('user_id',$userId)
        ->select(DB::raw('SUM(monto) as monto'))
        ->orderBy('monto','desc')
        ->groupBy('user_id')
        ->first();
        
    }
    public function ronda(){
        return $this->belongsTo(Ronda::class);
    }



    public function reducirTiempo($segundos)
    {
        $this->tiempo_restante -= $segundos;
        if ($this->tiempo_restante < 0) {
            if ($this->time_bank > 0) {
                $this->time_bank += $this->tiempo_restante; // Usa el banco de tiempo si es necesario
                $this->tiempo_restante = 0;
            } else {
                $this->tiempo_restante = 0;
            }
        }
        $this->save();
    }
    public function reiniciarTiempo($tiempoInicial = 30)
    {
        $this->tiempo_restante = $tiempoInicial;
        $this->save();
    }

    public function tiempoAgotado()
    {
        return $this->tiempo_restante <= 0 && $this->time_bank <= 0;
    }

    public function actualizarUltimaAccion()
    {
        $this->ultima_accion = Carbon::now();
        $this->save();
    }

    public function reducirTiempo2($segundos)
    {
        $this->tiempo_restante -= $segundos;
        if ($this->tiempo_restante < 0) {
            $this->tiempo_restante = 0;
        }
        $this->save();
    }

    // public function reiniciarTiempo($segundos = 60)
    // {
    //     $this->tiempo_restante = $segundos;
    //     $this->save();
    // }

    // public function tiempoAgotado()
    // {
    //     return $this->tiempo_restante <= 0;
    // }



}
