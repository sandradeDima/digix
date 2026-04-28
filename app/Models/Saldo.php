<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Saldo extends Model
{
    use HasFactory;
    protected $table = "saldos";
    protected $fillable = [
        'id',
        'saldo',
        'fecha_actualizacion',
        'user_id',
        'estado_cuenta',
        'estado',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function transacciones()
    {
        return $this->hasMany(Transaccion::class, 'saldo_id', 'id');
    }

    public function motivos()
    {
        return $this->belongsToMany(Motivo::class, 'detalle_motivo', 'saldo_id', 'motivo_id');
    }
}
