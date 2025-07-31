<?php

namespace App\Repositories;

 use App\Repositories\BaseRepository;
use App\Models\LinkCode;
use Carbon\Carbon;

class LinkCodeRepository  extends BaseRepository
{
    public function __construct(LinkCode $linkCode)
    {
        parent::__construct($linkCode);
    }

    public function allp()
    {
        return $this->model
            ->orderBy('created_at', 'asc') 
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc');
    }


 public function listar()
    {
        return $this->model->active() 
            ->orderBy('created_at', 'desc')->get();
    }

 public   function generateCode($expiryMinutes = 60,$code_device,$code_table)
    {
        //$code = Str::random(6);
        $code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $date = Carbon::now('America/La_Paz');
        $linkCode = $this->model->create([
            'code' => $code,
            'expires_at' => $date->addMinutes($expiryMinutes),
            'code_device' => $code_device,
            'code_table'=>$code_table,
            'status'=>'Generado'
        ]);
      $this->registrarBitacora($linkCode, self::ACCION_GUARDAR);
        return $code;
    }






}
