<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class MonedasPredefinidas extends Model
{
    use HasFactory;
        protected $table="monedas_predefinidas";
    protected $fillable = [
        'id',
        'tipo',
        'monto',
        'estado',
        'slug',
        'color',
       
       
    ];
    public function scopeActive($query){
        return $query->where('estado','activo');
    }
    
     public function scopeRetiro($query){
        return $query->where('tipo','retiro');
    }
     public function scopeIngreso($query){
        return $query->where('tipo','ingreso');
    }
        protected static function booted()
    {
        // Slug temporal antes de crear
        static::creating(function ($moneda) {
            $moneda->slug = uniqid('monto-');
        });

        // Slug definitivo con ID
        static::created(function ($moneda) {
            $moneda->slug = Str::slug($moneda->monto) . '-' . $moneda->id;
            $moneda->saveQuietly();
        });

        // Actualización del slug al editar descripción
        static::updating(function ($moneda) {
            if ($moneda->isDirty('monto')) {
                $moneda->slug = Str::slug($moneda->monto) . '-' . $moneda->id;
            }
        });
    }


}
