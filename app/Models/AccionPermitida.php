<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccionPermitida extends Model
{
    use HasFactory;
    protected $table="accion_permitida";
    protected $fillable=[
        'id',
        'ronda_id',
        'user_id',
        'accion_jugador'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }
    public function ronda(){
        return $this->belongsTo(Ronda::class ,'ronda_id','id');
    }
    public function user(){
        return $this->belongsTo(User::class);
    }
}
