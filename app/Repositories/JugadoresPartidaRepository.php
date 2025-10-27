<?php

namespace App\Repositories;

use App\Models\JugadoresPartida;
use App\Enums\Estado;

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
    public function get_jugadores_partida($partida_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            //  ->where('user_retirado',Estado::NO->value)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'asc')
            ->get();
    }
    public function first_jugador_partida($partida_id, $user_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('user_id', $user_id)
            ->first();
    }
    public function verify_jugador_en_espera_partida($partida_id, $user_id)
    {
        $m_jp = $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('user_id', $user_id)
            // ->where('user_retirado',Estado::NO->value)
            ->where('estado_jugador', '!=', Estado::RETIRADO->value)
            ->first();

        return $m_jp ? true : false;
    }
    public function count_jugadores_partida($partida_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            // ->where('user_retirado',Estado::NO->value)
            // ->where('estado_jugador','!=',Estado::RETIRADO->value)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'asc')
            ->count();
    }
    public function find_jugador_partida($partida_id, $silla_orden)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('posicion_jugador_silla', $silla_orden)
            ->whereNotNull('mesa_id')
            ->where('vinculado', 1)
            ->first();
    }
    public function find_jugador_dealer($partida_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_dealer', true)
            ->first();
    }


    // api
    public function getCount($mesa_id)
    {
        return $this->model->active()
            ->where('mesa_id', $mesa_id)
            ->get();
    }
    public function get_is_small_blind($partida_id, $user_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_small_blind', true)
            ->where('monto_apuesta', 0)
            ->where('user_id', $user_id)
            ->first();
    }
    public function get_is_big_blind($partida_id, $user_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_big_blind', true)
            ->where('monto_apuesta', 0)
            ->where('user_id', $user_id)
            ->first();
    }
    public function first_is_small_blind($partida_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_small_blind', true)
            ->first();
    }
    public function first_is_big_blind($partida_id)
    {
        return $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_big_blind', true)
            ->first();
    }
    public function verify_apuesta_small_blind($partida_id)
    {
        $mod_jp =  $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_small_blind', true)
            ->where('monto_apuesta', '>', 0)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_apuesta_big_blind($partida_id)
    {
        $mod_jp_sm = $this->first_is_small_blind($partida_id);
        $apuesta = $mod_jp_sm->monto_apuesta * 2;
        $mod_jp =  $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_big_blind', true)
            ->where('monto_apuesta', '>', 0)
            ->where('monto_apuesta', '=', $apuesta)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_jugador_partida($partidaId, $userId)
    {
        $mod_jp =  $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('user_id', $userId)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_jugador_partida_sala_espera($partidaId, $userId)
    {
        $mod_jp =  $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('user_id', $userId)
            ->where('estado_jugador', Estado::SALA_ESPERA->value)
            ->first();
        return $mod_jp ? true : false;
    }
    public function first_user_retirada_del_juego($partidaId, $userId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('user_id', $userId)
            ->first();
    }

    public function siguienteJugador($partidaId, $posicionJugadorBigBlind)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('posicion_jugador_en_silla', '>', $posicionJugadorBigBlind)
            ->orderBy('posicion_jugador_en_silla')
            ->first();
    }
    public function getPrimerJugador($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->orderBy('posicion_jugador_en_silla')
            ->first();
    }
    public function jugadorTurnoActual($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('es_turno', true)
            ->first();
    }
    public function actualizarJugadorGanador($partidaId, $userId)
    {
        $modeljp =  $this->first_jugador_partida($partidaId, $userId);
        $modeljp->es_ganador = true;
        $modeljp->update();
    }
    public function verify_ganador($partidaId)
    {
        error_log("$partidaId");
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('es_ganador', true)
            ->first();
    }

    public function obtener_time_banks_restantes($user_id, $partidaId)
    {
        return (int) $this->model->active()
            ->where('user_id', $user_id)
            ->where('partida_id', $partidaId)
            ->value('time_banks_restantes_jugador') ?? 0;
    }

    public function usar_time_bank_jugador($user_id, $partidaId)
    {
        //disminuir timebank del jugador
        error_log("llega antes de todo");
        $modeljp =  $this->first_jugador_partida($partidaId, $user_id);
        $time_banks_restantes = $this->obtener_time_banks_restantes($user_id, $partidaId);
        error_log("llega despues de time banks restantes");
        $modeljp->time_banks_restantes_jugador = $time_banks_restantes - 1;
        error_log("llega despues de time banks restantes update");

        $modeljp->update();
        $modeljp->save();
    }
    public function inicializar_time_banks_partida($partidaId, $nro_time_banks)
    {
        // Verify input values
        error_log("[DEBUG] Partida ID: " . print_r($partidaId, true));
        error_log("[DEBUG] Nro Time Banks: " . print_r($nro_time_banks, true));

        // Build query step-by-step
        $query = $this->model->active();
        error_log("[DEBUG] After active scope: " . $query->toSql());

        $query = $query->where('partida_id', $partidaId);
        error_log("[DEBUG] After partida_id where: " . $query->toSql());

        // Check matching records
        $count = $query->count();
        error_log("[DEBUG] Matching records count: " . $count);

        // Execute update and verify
        $affected = $query->update([
            'time_banks_restantes_jugador' => $nro_time_banks
        ]);
        error_log("[DEBUG] Affected rows: " . $affected);
    }
    public function obtenerJugadoresNoRetirado($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->pluck('user_id')
            ->toArray();
    }

    public function obtenerCantidadJugadores($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->count();
    }
    public function retirarJugadorDePartida($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'estado_jugador'=>Estado::RETIRADO->value
        ]);
    }

    public function actualizarTurnoJugador($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'es_turno' => Estado::SI->value,
        ]);
    }

    public function obtenerJugadoresEnPartidas($userId){
        
        return $this->model->active()
            ->where('user_d', $userId)
            //  ->where('user_retirado',Estado::NO->value)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'asc')
            ->first();
    }
}
