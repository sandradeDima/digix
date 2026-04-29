<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    use HasFactory;

    protected $table = "transacciones";

    protected $fillable = [
        'id',
        'monto',
        'tipo_transaccion',
        'fecha_transaccion',
        'user_id',
        'registrado_por_id',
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

    public function saldo()
    {
        return $this->belongsTo(Saldo::class);
    }
    public function motivo()
    {
        return $this->hasOneThrough(
            Motivo::class,
            DetalleMotivo::class,
            'transaccion_id',
            'id',
            'id',
            'motivo_id'
        );
    }
    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por_id', 'id');
    }




}
