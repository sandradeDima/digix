<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
class MotivoRetiro extends Model
{
    use HasFactory;

    protected $table="motivo_retiro";
    protected $fillable = [
        'id',
        'descripcion',
        'estado',
        'slug'
    ];

   public function scopeActive($query){
        return $query->where('estado','activo');
    }
    protected static function booted()
    {
        // Slug temporal antes de crear
        static::creating(function ($motivo) {
            $motivo->slug = uniqid('motivo-');
        });

        // Slug definitivo con ID
        static::created(function ($motivo) {
            $motivo->slug = Str::slug($motivo->descripcion) . '-' . $motivo->id;
            $motivo->saveQuietly();
        });

        // Actualización del slug al editar descripción
        static::updating(function ($motivo) {
            if ($motivo->isDirty('descripcion')) {
                $motivo->slug = Str::slug($motivo->descripcion) . '-' . $motivo->id;
            }
        });
    }
}
