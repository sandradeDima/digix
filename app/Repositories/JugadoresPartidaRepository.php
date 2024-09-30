<?php

namespace App\Repositories;

use App\Models\JugadoresPartida;

class JugadoresPartidaRepository extends BaseRepository
{
    public function __construct(JugadoresPartida $jpartida)
    {
        parent::__construct($jpartida);
    }

    public function allp()
    {
        return $this->model->active()->with('mesa')
            ->orderBy('created_at', 'asc')
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }
    public function get_jugadores_partida($partida_id){
         return $this->model->active()
         ->where('partida_id',$partida_id)
         ->where('user_retirado','no')
         ->where('estado_jugador','activo')
         ->orderBy('posicion_jugador_en_silla','asc')
         ->get();
    }
    public function first_jugador_partida($partida_id,$user_id){
        return $this->model->active()
        ->where('partida_id',$partida_id)
        ->where('user_id',$user_id)
        ->first();
   }
    public function verify_jugador_en_espera_partida($partida_id,$user_id){
        $m_jp= $this->model->active()
        ->where('partida_id',$partida_id)
        ->where('user_id',$user_id)
        ->first();

        return $m_jp ? true: false;
   }
    public function count_jugadores_partida($partida_id){
        return $this->model->active()
        ->where('partida_id',$partida_id)
        ->where('user_retirado','no')
        ->where('estado_jugador','activo')
        ->orderBy('posicion_jugador_en_silla','asc')
        ->count();
   }
    public function find_jugador_partida($partida_id, $silla_orden){
        return $this->model->active()
        ->where('partida_id',$partida_id)
        ->where('posicion_jugador_silla',$silla_orden)
        ->whereNotNull('mesa_id')
        ->where('vinculado',1)
        ->first();
   }
   public function find_jugador_dealer($partida_id){
        return $this->model->active()
        ->where('partida_id',$partida_id)
        ->where('is_dealer',true)   
        ->first();
    }


    // api
    public function getCount($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id',$mesa_id)
            ->get();
    }
    public function get_is_small_blind($partida_id,$user_id){
        return $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_small_blind',true)
            ->where('monto_apuesta',0)
            ->where('user_id',$user_id)
            ->first();
    }
    public function get_is_big_blind($partida_id,$user_id){
        return $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_big_blind',true)
            ->where('monto_apuesta',0)
            ->where('user_id',$user_id)
            ->first();
    }
    public function first_is_small_blind($partida_id){
        return $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_small_blind',true)
            ->first();
    }
    public function first_is_big_blind($partida_id){
        return $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_big_blind',true)
            ->first();
    }
    public function verify_apuesta_small_blind($partida_id){
        $mod_jp=  $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_small_blind',true)
            ->where('monto_apuesta','>',0)
            ->first();
        return $mod_jp? true:false;
    }
    public function verify_apuesta_big_blind($partida_id){
        $mod_jp_sm= $this->first_is_small_blind($partida_id);
        $apuesta= $mod_jp_sm->monto_apuesta * 2;
        $mod_jp=  $this->model->active()
            ->where('partida_id',$partida_id)
            ->where('is_big_blind',true)
            ->where('monto_apuesta','>',0)
            ->where('monto_apuesta','=',$apuesta)
            ->first();
        return $mod_jp? true:false;
    }
    public function verify_jugador_partida($partidaId,$userId){
        $mod_jp=  $this->model->active()
        ->where('partida_id',$partidaId)
        ->where('user_id',$userId)
        ->first();
        return $mod_jp? true:false;
    }
    public function verify_jugador_partida_sala_espera($partidaId,$userId){
        $mod_jp=  $this->model->active()
        ->where('partida_id',$partidaId)
        ->where('user_id',$userId)
        ->where('estado_jugador','sala_espera')
        ->first();
        return $mod_jp? true:false;
    }
    public function first_user_retirada_del_juego($partidaId,$userId){
        return $this->model->active()
            ->where('partida_id',$partidaId)
            ->where('user_id',$userId)
            ->first();
    }

    public function siguienteJugador($partidaId,$posicionJugadorBigBlind){
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('posicion_jugador_en_silla', '>', $posicionJugadorBigBlind)
            ->orderBy('posicion_jugador_en_silla')
            ->first();
    }
    public function getPrimerJugador($partidaId){
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->orderBy('posicion_jugador_en_silla')
            ->first();
    }
    public function jugadorTurnoActual($partidaId){
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('es_turno', true)
            ->first();
    }
    public function actualizarJugadorGanador($partidaId,$userId){
        $modeljp=  $this->first_jugador_partida($partidaId,$userId);
        $modeljp->es_ganador=true;
        $modeljp->update();
    }
    public function verify_ganador($partidaId){
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('es_ganador',true)
            ->first();
    }
  




    



}
