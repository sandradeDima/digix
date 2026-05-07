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



    // api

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
        $mod_jp = $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_small_blind', true)
            ->where('monto_apuesta', '>', 0)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_apuesta_big_blind($partida_id)
    {
        $mod_jp_sm = $this->first_is_small_blind($partida_id);
        if (!$mod_jp_sm) {
            return false;
        }
        $montoSmallBlind = (float) ($mod_jp_sm->monto_apuesta ?? 0);
        if ($montoSmallBlind <= 0) {
            return false;
        }
        $apuesta = $montoSmallBlind * 2;
        $mod_jp = $this->model->active()
            ->where('partida_id', $partida_id)
            ->where('is_big_blind', true)
            ->where('monto_apuesta', '>', 0)
            ->where('monto_apuesta', '=', $apuesta)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_jugador_partida($partidaId, $userId)
    {
        $mod_jp = $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('user_id', $userId)
            ->first();
        return $mod_jp ? true : false;
    }
    public function verify_jugador_partida_sala_espera($partidaId, $userId)
    {
        $mod_jp = $this->model->active()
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
    public function siguienteJugador($partidaId, $posicionActual)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->where('posicion_jugador_en_silla', '>', $posicionActual)
            ->orderBy('posicion_jugador_en_silla')
            ->first();
    }
    public function jugadorAnterior($partidaId, $posicionActual)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->where('posicion_jugador_en_silla', '<', $posicionActual)
            ->orderBy('posicion_jugador_en_silla', 'desc')
            ->first();
    }
    public function getUltimoJugadorDeLaMesa($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'desc')
            ->first();
    }
    public function getPrimerJugador($partidaId)
    {
        return $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('estado_jugador', Estado::ACTIVO->value)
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
    public function verificar_si_jugador_tiene_cronometro_activo($partidaId, $user_id)
    {
        $mod_jp = $this->model->active()
            ->where('partida_id', $partidaId)
            ->where('user_id', $user_id)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->where('cronometro_activo', true)
            ->first();
        return $mod_jp ? true : false;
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
        $modeljp = $this->first_jugador_partida($partidaId, $user_id);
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
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->pluck('user_id')
            ->toArray();
    }


    public function retirarJugadorDePartida($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'estado_jugador' => Estado::RETIRADO->value,
            'estado' => Estado::INACTIVO->value
        ]);
    }


    public function actualizarTurnoJugador($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'es_turno' => true,
        ]);
    }
    public function quitarTurnoJugador($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'es_turno' => false,
        ]);
    }



    public function finalizarJugadorPartida($jugadorPartida)
    {
        return $this->actualizar($jugadorPartida, [
            'estado_jugador' => Estado::FINALIZADO->value,
        ]);
    }

    public function obtenerJugadoresEnPartidas($userId)
    {

        return $this->model->active()
            ->where('user_d', $userId)
            //  ->where('user_retirado',Estado::NO->value)
            ->where('estado_jugador', Estado::ACTIVO->value)
            ->orderBy('posicion_jugador_en_silla', 'asc')
            ->first();
    }
    public function asignarOQuitarGanador($partida_id, $jugador_id, $accion)
    {
        $jugador = $this->first_jugador_partida($partida_id, $jugador_id);

        $jugador = $this->actualizar($jugador, [
            'es_ganador' => $accion == 'asignar' ? true : false,
        ]);
        return $jugador;

    }


}
