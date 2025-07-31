<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Saldo extends Model
{
    use HasFactory;
    protected $table="saldos";
    protected $fillable = [
        'id',
        'saldo',
        'fecha_actualizacion',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function user(){
        return $this->belongsTo(User::class );
    }

     public function jugador(){
        return $this->belongsTo(User::class )->where('tipo', 'jugador');
    }

    public function transacciones(){
        return $this->hasMany(Transaccion::class);
    }
  

 
}
