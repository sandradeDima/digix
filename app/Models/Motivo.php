<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class Motivo extends Model
{
    use HasFactory;

    protected $table="motivo";
    protected $fillable = [
        'id',
        'descripcion',
        'tipo',
        'estado',
        'slug'
    ];

   public function scopeActive($query){
        return $query->where('estado','activo');
    }
    protected static function booted()
    {
   
        static::creating(function ($motivo) {
            $motivo->slug = uniqid('motivo-');
        });

 
        static::created(function ($motivo) {
            $motivo->slug = Str::slug($motivo->descripcion) . '-' . $motivo->id;
            $motivo->saveQuietly();
        });

 
        static::updating(function ($motivo) {
            if ($motivo->isDirty('descripcion')) {
                $motivo->slug = Str::slug($motivo->descripcion) . '-' . $motivo->id;
            }
        });
    }
    // public function detalle_motivos(){
    //     return $this->hasMany(DetalleMotivo::class, 'motivo_id','id');
    // }

    public function saldos()
    {
        return $this->belongsToMany(Saldo::class, 'detalle_motivo', 'motivo_id', 'saldo_id');
    }
    public function transacciones()
    {
        return $this->hasMany(Transaccion::class);
    }

}
