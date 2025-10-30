<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class DetalleMotivo extends Model
{
    use HasFactory;

     protected $table="detalle_motivo";
    protected $fillable = [
        'saldo_id',
        'motivo_id',
        'transaccion_id',
        'estado',
        'slug'
    ];

   public function scopeActive($query){
        return $query->where('estado','activo');
    }

    protected static function booted()
    {
   
        static::creating(function ($detalle) {
            $detalle->slug = uniqid('detalle-motivo-');
        });

 
        static::created(function ($detalle) {
            $detalle->slug = Str::slug('detalle-motivo') . '-' . $detalle->id;
            $detalle->saveQuietly();
        });


        static::updating(function ($detalle) {
            if ($detalle->isDirty('motivo_id') || $detalle->isDirty('saldo_id')) {
                $detalle->slug = Str::slug('detalle-motivo') . '-' . $detalle->id;
            }
        });
    }
    
    public function saldo(){
        return $this->belongsTo(DetalleMotivo::class , 'saldo_id','id');
    }

    public function motivo(){
        return $this->belongsTo(Motivo::class , 'motivo_id','id');
    }
    public function transaccion()
    {
        return $this->belongsTo(Transaccion::class);
    }

}
