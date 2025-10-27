<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Dispositivo extends Model
{
    use HasFactory;
    protected $table = "dispositivos";
    protected $fillable = [
        'id',
        'codigo_dispositivo',
        'nombre',
        'estado_dispositivo',
        'vinculado',
        'estado',
        'mesa_id'
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    public function scopeActive($query)
    {
        return $query->where('estado', 'activo');
    }
    public function scopeInactive($query)
    {
        return $query->where('estado', 'inactivo');
    }
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $model->slug = Str::slug($model->nombre . '-' . $model->codigo_dispositivo . '-' . Dispositivo::max('id') + 1, '-');
        });
    }
    public static function existDevice($code)
    {
        $device = self::active()->where('codigo_dispositivo', $code)
            ->first();
        return $device ? true : false;
    }
    public static function isVinculado($code)
    {
        $device = self::active()->where('codigo_dispositivo', $code)
            ->where('mesa_id', '!=', Null)
            ->where('vinculado',  true)
            ->first();
        return $device ? true : false;
    }
    public static function findDevice($code)
    {
        $device = self::active()
            ->where('codigo_dispositivo', $code)
            ->whereNotNull('mesa_id')
            ->where('vinculado', 1)
            ->first();
        return $device;
    }
    public static function findDeviceId($id)
    {
        $device = self::active()->where('id', $id)
            ->whereNotNull('mesa_id')
            ->where('vinculado', 1)
            ->first();
        return $device;
    }
    public static function isInactive($code)
    {
        $device = self::where('codigo_dispositivo', $code)
            ->where('estado', 'inactivo')
            ->first();
        return $device ? true : false;
    }

    public function mesa()
    {
        return $this->belongsTo(Mesa::class);
    }
    public function silla()
    {
        return $this->hasOne(Silla::class, 'dispositivo_id', 'id');
    }
    public function user_dispositivo()
    {
        return $this->HasMany(UserDispositivo::class, 'dispositivo_id', 'id');
    }
}
