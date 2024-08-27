<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Acciones extends Model
{
    use HasFactory;
    protected $table="acciones";
    protected $fillable = [
        'id',
        'accion'

    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];


}
