<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ficha extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'nombre',
        'valor',
        'user_id'
    ];
    public function user(){
        return $this->belongsTo(User::class );
    }

}
