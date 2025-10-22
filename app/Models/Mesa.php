<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Mesa extends Model
{
    use HasFactory;
    protected $fillable = [
        'id',
        'codigo',
        'estado',
        'descripcion',
        'modalidad',
        'max_jugadores',
        'min_jugadores',
        'min_apuesta',
        'estado_mesa',
        'modalidad',

        'straddle',
        'small_blind',
        'big_blind',
        'time_bank',
        'max_time_bank',
        'tiempo_turno',



        // 'dealer',
        // 'small_blind',
        // 'big_blind',
        // 'jugadores_listos',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];
    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->slug = Str::slug($model->descripcion . '-' . Mesa::max('id') + 1, '-');
        });
    }

    public function agregar_jugador() {}
    public function eliminar_jugador() {}
    public function actualiza_bote() {}
    public function finalizar_ronda() {}


    public function sillas()
    {
        return $this->hasMany(Silla::class,'mesa_id','id');
    }


    public function partidas()
    {
        return $this->hasMany(Partida::class, 'mesa_id','id');
    }

    public function dispositivos()
    {
        return $this->HasMany(Dispositivo::class, 'mesa_id', 'id');
    }
}
