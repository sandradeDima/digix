<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PozoJugador extends Model
{
    use HasFactory;

    protected $table="pozo_ganador";
    protected $fillable=[
        'id',
        'pozo_id',
        'user_id',
        'monto_contribuido',
        'elegible'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

    public function user(){
        return $this->belongsTo(User::class);
    }


}
