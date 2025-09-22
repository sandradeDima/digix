<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialPartida extends Model
{
    use HasFactory;
 
     protected $table = 'historial_partida';
 

 
    protected $fillable = [
        'datos',
        'partida_id',
    ];

 
    protected $casts = [
        'datos' => 'array',
    ];

   
    public function partida()
    {
        return $this->belongsTo(Partida::class, 'partida_id');
    }



    


}
