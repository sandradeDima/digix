<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;


class LinkCode extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'expires_at','code_device','code_table','status'];

    public static function generateCode($expiryMinutes = 60,$code_device,$code_table)
    {
        //$code = Str::random(6);
        $code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $date = Carbon::now('America/La_Paz');
        self::create([
            'code' => $code,
            'expires_at' => $date->addMinutes($expiryMinutes),
            'code_device' => $code_device,
            'code_table'=>$code_table,
            'status'=>'Generado'
        ]);

        return $code;
    }

    public static function isValidCode($code)
    {
        $date = Carbon::now('America/La_Paz');
        $linkCode = self::where('code', $code)
            ->where('expires_at', '>', $date)
            ->first();

        return $linkCode ? true : false;
    }
    public static function getLinkCode($code)
    {
        $date = Carbon::now('America/La_Paz');
        $linkCode = self::where('code', $code)
            ->where('expires_at', '>', $date)
            ->first();
        return $linkCode;
    }

    public static function haSidoUsado($code)
    {
        $linkCode = self::where('code', $code)
            ->where('status','Utilizado')
            ->first();
        return $linkCode ? true : false;
    }

    // public static function isValidCode($code,$code_device,$code_table)
    // {
    //     $date = Carbon::now('America/La_Paz');
    //     $linkCode = self::where('code', $code)
    //         ->where('expires_at', '>', $date)
    //         ->where('code_device',$code_device)
    //         ->where('code_table',$code_table)
    //         ->first();

    //     return $linkCode ? true : false;
    // }

}
