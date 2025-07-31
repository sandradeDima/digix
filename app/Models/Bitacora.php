<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bitacora extends Model
{
    use HasFactory;

    protected $table = "bitacora";
    protected $hidden = [
        'updated_at'
    ];
    protected $fillable = [
        'objeto',
        'accion',
        'login',
        'datos',
        'estado',
    ];

    public function scopeActive($query){
        return $query->where('estado','activo');
    }

       public function user(){
        return $this->belongsTo(User::class,'login', 'username' ) ;
          
    }

   

}
