<?php

namespace App\Services;

use App\Utils\RespuestaHelper;
use App\Models\Cartas;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use App\Repositories\juegoRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\SaldoRepository;
use App\Repositories\TransaccionRepository;

class JuegoService extends juegoRepository
{
    public function __construct(
        protected  Cartas $cartas,
        protected TransaccionRepository $transaccionRepository,
        protected SaldoRepository $saldoRepository,
        protected PartidaRepository $partidaRepository
    ) {
        parent::__construct($cartas);
    }

    public function obtenerGanador2($partidaId)
    {
        try {
            $jugadores = PartidaCartas::with('carta')->where('partida_id', $partidaId)->get();

            $agrupadoPorUsuario = collect($jugadores)->groupBy('user_id')->map(function ($items, $key) {
                return [

                    'user_id' => $key,
                    'cartas' => $items->map(function ($item) {
                        return $item['carta'];
                    })->toArray()
                ];
            })->values()->toArray();

            //  return $agrupadoPorUsuario;


            $rondas = Ronda::where('nro_ronda', '>', 1)
            ->where('partida_id', '=', $partidaId)
            ->pluck('cartas_comunitarias');

            $resp = $rondas->map(function ($cartas) {
                return  json_decode($cartas, true);
            });

            $cartas = array();

            foreach ($resp as $items) {
                foreach ($items as $carta) {
                    array_push($cartas, $carta);
                }
            }



            /*  $lista=array();
            foreach ($agrupadoPorUsuario  as  $item){
                 array_push($lista,$item["cartas"]);
             }*/


            $dato = array();

            foreach ($agrupadoPorUsuario  as  $item) {
                $dato[$item["user_id"]] = $item["cartas"];
            }
            $dato["mesa"] = $cartas;
            // $dato["jugadores"]=$lista;

            return RespuestaHelper::message('success', 200, '', ['ganador' => $this->get_ganador($dato)]);
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
    public function obtenerGanador($jugadores)
    {
        try {
            $ganador = $this->get_ganador($jugadores);
            return RespuestaHelper::message('success', 200, '', ['ganador' => $ganador]);
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }
}
