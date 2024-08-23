<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartidaCartas extends Model
{

    use HasFactory;
    protected $table="partida_cartas";
    protected $fillable = [
        'id',
        'partida_id',
        'carta_id',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function user(){
        return $this->belongsTo(User::class ,'id','user_id');
    }
    public function carta(){
        return $this->belongsTo(Cartas::class ,'id','carta_id');
    }
        public function partida(){
        return $this->belongsTo(Partida::class ,'id','partida_id');
    }


}
