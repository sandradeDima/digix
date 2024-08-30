<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    use HasFactory;

    protected $table="transacciones";

    protected $fillable = [
        'id',
        'monto',
        'tipo_transaccion',
        'fecha_transaccion',
        'user_id',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];
    public function user(){
        return $this->belongsTo(User::class );
    }

    public function saldo(){
        return $this->belongsTo(Saldo::class );
    }
    


}
