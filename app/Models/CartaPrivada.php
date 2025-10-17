<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartaPrivada extends Model
{
    use HasFactory;
    protected $table="carta_privada";
    protected $fillable=[
        'id',
        'carta_id',
        'partida_id',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function user(){
        return $this->belongsTo(User::class ,'user_id','id');
    }
    public function carta(){
        return $this->belongsTo(Cartas::class,'carta_id','id');
        // 'carta_id','id'
    }
        public function partida(){
        return $this->belongsTo(Partida::class ,'partida_id','id');
    }

}
