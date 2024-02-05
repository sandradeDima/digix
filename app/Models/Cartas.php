<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cartas extends Model
{
    use HasFactory;

    protected  $fillable = [
        'valor',
        'palo',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
        'id'
    ];


}
