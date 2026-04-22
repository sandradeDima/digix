<?php

namespace App\Repositories;

use App\Models\Mesa;
use Illuminate\Support\Facades\DB;
use App\Enums\Estado;
class MesaRepository extends BaseRepository
{
    public function __construct(Mesa $mesa)
    {
        parent::__construct($mesa);
    }


    public function get_modalidades()
    {
        return Mesa::active()->pluck('modalidad')->unique()->values()->toArray();
        ;
    }


    public function first_codigo($campo, $code)
    {
        return $this->model->active()->with([
            'partidas' => function ($q) {
                $q->activas()
                    ->with([
                        'rondas' => function ($r) {
                            $r->where('estado_ronda', 'en_curso');
                        }
                    ])
                    ->limit(1);
            }
        ])
            ->withCount([
                'sillas as cantidad_sillas' => function ($q) {
                    $q->where('estado', 'activo');
                }
            ])
            ->where($campo, $code)
            ->first();
    }


    public function allp()
    {




        return DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->join('sillas as s', 'mesas.id', '=', 's.mesa_id')
            ->where('mesas.estado', '=', 'activo')
            ->select(
                'mesas.id',
                'mesas.descripcion',
                'mesas.slug',
                'mesas.min_jugadores',
                'mesas.max_jugadores',
                'mesas.min_apuesta',
                'mesas.estado_mesa',
                DB::raw('COUNT(DISTINCT dispositivos.id ) as total_user_dispositivos'),
                // DB::raw("COUNT(DISTINCT user_dispositivo.dispositivo_id ) as total_user_dispositivos_conectados"),
                DB::raw("COUNT(DISTINCT CASE WHEN user_dispositivo.estado_conectado != 0 THEN user_dispositivo.dispositivo_id END) as total_user_dispositivos_conectados"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_espera') as partidas_en_espera"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_curso') as partidas_en_curso"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_pausa') as partidas_en_pausa"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_juego = 'iniciado') as estado_juego_participados"),
                DB::raw("(SELECT COUNT(*) FROM sillas WHERE sillas.mesa_id = mesas.id AND sillas.estado_silla = 'ocupado') as cant_silla_ocupado")

            )
            ->groupBy('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa')

            ->paginate(10);



    }
    public function get_max_time_bank($mesa_id)
    {
        return DB::table('mesas')
            ->select('mesas.max_time_bank')
            ->where('mesas.id', '=', $mesa_id);
    }
    public function get_mesa_id($mesa_id)
    {

        return DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->select('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.modalidad', 'mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa', DB::raw('COUNT(user_dispositivo.id) as total_user_dispositivos'))
            ->where('mesas.id', $mesa_id)
            ->groupBy('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa')
            ->first();
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }


    public function allFiltro($filtro)
    {


        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function cambiarEstadoMesa($mesaId, string $estado)
    {
        $mesa = $this->first_key($mesaId);
        return $this->actualizar($mesa, [
            'estado_mesa' => $estado,
        ]);

    }
     

}
