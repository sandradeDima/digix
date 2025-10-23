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


    public function get_modalidades(){
     return  Mesa::active()->pluck('modalidad')->unique();
    }
    /*
    public function obtenerTodos()
    {
        return  DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->join('sillas as s', 'mesas.id', '=', 's.mesa_id')
            ->where('mesas.estado', '=', 'activo')
            ->select(
                'mesas.id',
                'mesas.descripcion',
                'mesas.modalidad',
                'mesas.slug',
                'mesas.min_jugadores',
                'mesas.max_jugadores',
                'mesas.min_apuesta',
                'mesas.estado_mesa',
                DB::raw('COUNT(DISTINCT dispositivos.id ) as total_user_dispositivos'),
                // DB::raw("COUNT(DISTINCT user_dispositivo.dispositivo_id ) as total_user_dispositivos_conectados"),

                DB::raw("COUNT(DISTINCT CASE WHEN user_dispositivo.estado_conectado != 0 THEN user_dispositivo.dispositivo_id END) as total_user_dispositivos_conectados"),
              //  DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = Estado::CERRADO->value) as partidas_cerrada"),

              DB::raw("
                    (SELECT COUNT(*)
                    FROM partidas
                    WHERE partidas.mesa_id = mesas.id
                    AND partidas.estado_partida = '" . Estado::FINALIZADA->value . "'
                    ) as partidas_finalizada
                "),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '". Estado::ESPERANDO_INICIO->value ."') as partidas_esperando_inicio"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '". Estado::ACTIVA->value ."') as partidas_activa"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '". Estado::PAUSADA->value ."') as partidas_pausada"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = '". Estado::CERRADA->value ."') as partidas_cerrada"),
                DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_juego = '". Estado::INICIADO->value ."') as estado_juego_participados"),
                DB::raw("(SELECT COUNT(*) FROM sillas WHERE sillas.mesa_id = mesas.id AND sillas.estado_silla = '". Estado::OCUPADO->value ."') as cant_silla_ocupado")


                // Mesa::withCount([
                // 'partidas as partidas_cerrada' => function ($q) {
                //     $q->where('estado_partida', Estado::CERRADO->value);
                // }
                // ])->get();


                // DB::raw("COUNT(DISTINCT CASE WHEN user_dispositivo.estado_conectado != 0 THEN user_dispositivo.dispositivo_id END) as total_user_dispositivos_conectados"),
                // DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'cerrada') as partidas_cerrada"),
                // DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_espera') as partidas_en_espera"),
                // DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_curso') as partidas_en_curso"),
                // DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_pausa') as partidas_en_pausa"),
                // DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_juego = 'iniciado') as estado_juego_participados"),
                // DB::raw("(SELECT COUNT(*) FROM sillas WHERE sillas.mesa_id = mesas.id AND sillas.estado_silla = 'ocupado') as cant_silla_ocupado")

            )
            ->groupBy('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa');
    }
    */

    public function first_codigo($campo, $code)
    {
        return $this->model->active()->with([
                'partidas' => function ($q) {
                    $q->activas()
                    ->with(['rondas' => function ($r) {
                        $r->where('estado_ronda', 'en_curso');
                    }])
                    ->limit(1);
                }
            ])
        ->where($campo, $code)
        ->first();
    }

    // public function first_codigo($campo,$code)
    // {
    //     return $this->model->active()->with(['partidas.rondas'=> function($q){
    //             $q->where('estado_ronda','en_curso');
    //         }])
    //         ->where($campo,$code)
    //         // ->select('id','codigo as mesa_id','estado','modalidad')
    //         ->first();
    // }

    public function allp()
    {



        /* return $this->model->active()
             //->with(['dispositivos.user_dispositivo'])
          ->withCount(['dispositivos as usuarios_dispositivos_count' => function ($query) {
              $query->withCount('user_dispositivo');
          }])
              ->orderBy('created_at', 'asc')
              ->paginate(10);

          */




        //   return $this->model->active()
        //       ->orderBy('created_at', 'desc')
        //       ->paginate(10);


        return  DB::table('mesas')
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
            // ->get();
            ->paginate(10);

        /*
       return  DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
          // ->leftJoin('partidas', 'mesas.id', '=', 'partidas.mesa_id')
            ->select('mesas.id', 'mesas.descripcion','mesas.slug','mesas.min_jugadores', 'mesas.max_jugadores','mesas.min_apuesta','mesas.estado_mesa' ,
                DB::raw('COUNT(DISTINCT dispositivos.id ) as total_user_dispositivos'),
                DB::raw('COUNT(DISTINCT user_dispositivo.id ) as total_user_dispositivos_conectados'),
              DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_espera') as partidas_en_espera"),
              DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_curso') as partidas_en_curso"),
              DB::raw("(SELECT COUNT(*) FROM partidas WHERE partidas.mesa_id = mesas.id AND partidas.estado_partida = 'en_pausa') as partidas_en_pausa")

            )
            ->groupBy('mesas.id', 'mesas.descripcion','mesas.slug','mesas.min_jugadores', 'mesas.max_jugadores','mesas.min_apuesta','mesas.estado_mesa')
            ->paginate(10);

*/

        /*
      return  DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->select('mesas.id', 'mesas.descripcion','mesas.slug','mesas.min_jugadores', 'mesas.max_jugadores','mesas.min_apuesta','mesas.estado_mesa' , DB::raw('COUNT(user_dispositivo.id) as total_user_dispositivos'))
            ->groupBy('mesas.id', 'mesas.descripcion','mesas.slug','mesas.min_jugadores', 'mesas.max_jugadores','mesas.min_apuesta','mesas.estado_mesa')
            ->paginate(10);


    */
        /*
       return $this->model->active()->withCount('dispositivos as count_dispositivos')

            ->orderBy('created_at', 'asc')
            ->paginate(10);
       */
    }
    public function get_max_time_bank($mesa_id)
    {
        return DB::table('mesas')
            ->select('mesas.max_time_bank')
            ->where('mesas.id', '=', $mesa_id);
    }
    public function get_mesa_id($mesa_id)
    {

        return  DB::table('mesas')
            ->leftJoin('dispositivos', 'mesas.id', '=', 'dispositivos.mesa_id')
            ->leftJoin('user_dispositivo', 'dispositivos.id', '=', 'user_dispositivo.dispositivo_id')
            ->select('mesas.id', 'mesas.descripcion', 'mesas.slug', 'mesas.min_jugadores', 'mesas.modalidad','mesas.max_jugadores', 'mesas.min_apuesta', 'mesas.estado_mesa', DB::raw('COUNT(user_dispositivo.id) as total_user_dispositivos'))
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

    public function cambiarEstadoMesa($mesaId, string $estado){
        $mesa= $this->first_key($mesaId);
        return $this->actualizar($mesa,[
            'estado_mesa' => $estado,
        ]);

    }
}
