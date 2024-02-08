<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Silla extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'codigo',
        'estado',
        'posicion',
        'dealer',
        'small_blind',
        'big_blind',
        'ganador',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function sala(){
        return $this->belongsTo(Sala::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}
