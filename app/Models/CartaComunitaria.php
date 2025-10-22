<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartaComunitaria extends Model
{
    use HasFactory;
    protected $table = "carta_comunitaria";
    protected $fillable = [
        'id',
        'carta_id',
        'ronda_id',
        'estado',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function carta(){
        return $this->belongsTo(Cartas::class);
    }
    public function ronda(){
        return $this->belongsTo(Ronda::class ,'ronda_id','id');
    }

   


}
