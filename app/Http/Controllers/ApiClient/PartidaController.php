<?php

namespace App\Http\Controllers\ApiClient;

use App\Events\ActualizarJuego;
use App\Events\EsperandoDealer;
use App\Events\GanadorDesignado;
use App\Events\JugadorRetirado;
use App\Events\MostrarCartasComunitarias;
use App\Models\Pot;
use App\Models\User;
use App\Models\Ronda;
use App\Models\Cartas;
use App\Models\Partida;
use App\Models\PartidaCartas;
use App\Http\Controllers\Controller;
use App\Models\ApuestaEnRonda;
use App\Repositories\ApuestaEnRondaRepository;
use App\Repositories\SaldoRepository;
use Illuminate\Http\Request;
use App\Repositories\CartasRepository;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use App\Repositories\RondaRepository;
use App\Models\JugadoresPartida;
use App\Models\UserDispositivo;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;
use App\Repositories\AccionRepository;
use App\Repositories\BaseRepository;
use Illuminate\Support\Facades\DB;
use mysql_xdevapi\Exception;
use function Laravel\Prompts\error;

class PartidaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,$jugadoresPartidaRepository,
    $partidaRepository,$cartasRepository,$accionesRepository,$rondaRepository, $saldoRepository, $apuestaEnRondaRepository;
    public function __construct(MesaRepository $mesaRepository,
                                DispositivoRepository $dispositivoRepository,
                                SillaRepository $sillaRepository,
                                JugadoresPartidaRepository $jugadoresPartidaRepository,
                                PartidaRepository $partidaRepository,
                                CartasRepository $cartasRepository,
                                AccionRepository $accionesRepository,
                                RondaRepository $rondaRepository,
                                SaldoRepository $saldoRepository,
                                ApuestaEnRondaRepository $apuestaEnRondaRepository,
                                )

    {
        $this->middleware('auth:api')->except(['get_partida_mesa_local', 'test_pusher', 'get_winner']);
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->cartasRepository= $cartasRepository;

        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository = $partidaRepository;
        $this->accionesRepository= $accionesRepository;
        $this->rondaRepository = $rondaRepository;

        $this->saldoRepository = $saldoRepository;

        $this->apuestaEnRondaRepository= $apuestaEnRondaRepository;

    }
    public function get_winner(Request $request){
        return "prueba";
    }
    public function test_pusher(Request $Request) {
        $mesaId = $Request->mesaId;
        $partida = $Request->partida;
        $cartas_comunitarias = $Request->cartas_comunitarias;

        MostrarCartasComunitarias::dispatch($mesaId, $partida, $cartas_comunitarias);
        return response()->json([
            'status' => 'success',
            'code'=>200,
            'message' => 'Datos recuperado exitosamente!',
            'partida' => $partida,
            'cartas_comunitarias'=>$cartas_comunitarias,
        ], 200);
    }

    public function get_partida_mesa_local($codigoMesa){
        try {

            $mesa= $this->mesaRepository->first_codigo('codigo',$codigoMesa);
            $partida= $this->partidaRepository->first_partida($mesa->id);

            $user = User::find(2);
            //user nuevo no existe partida , crea la partida
            if(is_null($partida)){
                $partida = $this->crear_partida($mesa->id);
            }

            //user se conecta si ya existe la partida se une a la partida en espera
            if($partida->estado_partida==='en_espera'){
                $this->create_jugadores_partida($partida->id,$mesa->id);
            }
            //si un usuario se conecta y la partida ya esta en curso , no podra unirse
            if($partida->estado_partida==='en_curso'){
            //  $userId = $request->user()->id;
                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id,$user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id,$user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if(!$verify_jugador){
                    $this->create_jugador_partida_sala_espera($partida->id,$mesa->id,$user->id);
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida'=>[]
                    ], 200);
                }
                if($verify_jugador_sala_espera){
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida'=>[]
                    ], 200);
                }
            }


            $users = DB::table('users')
            ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
            ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
            ->join('saldos as s', 'users.id', '=', 's.user_id')
            ->where('partidas.id', $partida->id)
            ->where('jp.user_retirado','no')
            ->where('jp.estado_jugador','=','activo')
           // ->where('partidas.estado_partida', 'en_espera')
            //->orWhere('partidas.estado_partida', 'en_curso')
            ->select('users.id','users.name','users.username','users.email','users.profile_photo_path','s.saldo',
                'jp.id as jp_id','jp.is_dealer','jp.is_small_blind','jp.is_big_blind','jp.es_turno','jp.es_ganador','jp.user_id','jp.partida_id','jp.monto_apuesta','jp.posicion_jugador_en_silla')
            ->get();

          //  return $users;
            $resultado = [];
            //$ronda= Ronda::where('partida_id',$partida->id)->first();
            $ronda_en_curso= $this->rondaRepository->first_ronda_en_curso($partida->id);
            $cartas_cumunitarias=[];
            if($partida->estado_partida != 'en_espera'){
                if(!is_null($ronda_en_curso)){
                    $cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                   // $cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id,4);
                }else{
                    //$cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                }
            }
            //return $users;
        foreach ($users as $jugador) {
            $jugadorId = $jugador->id;

            if (!isset($resultado[$jugadorId])) {
                $resultado[$jugadorId] = [
                    'id' => $jugador->id,
                    'name' => $jugador->name,
                    'username' => $jugador->username,
                    'email'=>$jugador->email,
                    'saldo'=>$jugador->saldo,
                    'profile_photo_path'=>$jugador->profile_photo_path,
                    'detalle' => [] // Subobjeto para jugadores_partida
                ];
            }

            $apuesta=null;
            if(!is_null($ronda_en_curso)){
                $apuesta= ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id,$jugador->id);
            }
            $cartas_user=[];
            if($partida->estado_partida!='en_espera'){
                $cartas_user = $this->get_cartas_preflop_user($partida->id,$jugador->id);

            }

            $resultado[$jugadorId]['detalle'][] =[
                'id' => $jugador->jp_id,
                'partida_id' => $jugador->partida_id,
                'user_id' => $jugador->user_id,
                'is_dealer' => $jugador->is_dealer,
                'is_small_blind'=>$jugador->is_small_blind,
                'is_big_blind'=>$jugador->is_big_blind,
                'es_turno'=>$jugador->es_turno,
                'es_ganador'=>$jugador->es_ganador,
                'monto_apuesta'=>$jugador->monto_apuesta,
                'posicion_jugador_en_silla'=>$jugador->posicion_jugador_en_silla,
                'apuesta'=>$apuesta? $apuesta->monto :0,
                'cartas'=>$cartas_user,

            ];
        }
            $jugadores = collect($resultado)->values();

            ActualizarJuego::dispatch($mesa,$partida,$jugadores,$cartas_cumunitarias, null);


            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Datos recuperado exitosamente!',
                'partida' => $partida,
                'jugadores_partida'=>$jugadores,
                'cartas_comunitarias'=>$cartas_cumunitarias
            ], 200);



        }  catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }

    }

    public function get_partida_mesa(Request $request){
        try {
            error_log("codigo mesa: ".$request);
            $mesa= $this->mesaRepository->first_codigo('codigo',$request->codigo_mesa);
            if(!$mesa){
                error_log("no hay mesa");
            }else{
                error_log("hay mesa");
            }
            $partida= $this->partidaRepository->first_partida($mesa->id);
            error_log("Entra a el log de get_partida_mesa");
            error_log(json_encode($partida ?? "no hay partida"));
            $user = auth("api")->user();
            if(!$user){
                error_log("no hay user");
            }else{
                error_log("hay user");
            }
            error_log("llega despues de auth");
            //user nuevo no existe partida , crea la partida
            if(is_null($partida)){
                $partida = $this->crear_partida($mesa->id);
            }
            error_log("llega despues de partida");
            //user se conecta si ya existe la partida se une a la partida en espera
            if($partida->estado_partida==='en_espera'){
                $this->create_jugadores_partida($partida->id,$mesa->id);
            }
            error_log("llega despues de partida en espera");

            //si un usuario se conecta y la partida ya esta en curso , no podra unirse
            if($partida->estado_partida==='en_curso'){
              //  $userId = $request->user()->id;
                $verify_jugador = $this->jugadoresPartidaRepository->verify_jugador_partida($partida->id,$user->id);
                $verify_jugador_sala_espera = $this->jugadoresPartidaRepository->verify_jugador_partida_sala_espera($partida->id,$user->id);
                //si el jugador no esta en la partida, creará en sala espera
                if(!$verify_jugador){
                    $this->create_jugador_partida_sala_espera($partida->id,$mesa->id,$user->id);
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida'=>[]
                    ], 200);
                }
                if($verify_jugador_sala_espera){
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'El juego está en curso. Podrás unirte una vez que haya finalizado. ¡Gracias por tu paciencia!',
                        'partida' => $partida,
                        'jugadores_partida'=>[]
                    ], 200);
                }
            }

           $partida_ronda= $this->rondaRepository->first_ronda_en_curso($partida->id);

            $users = DB::table('users')
            ->join('jugadores_partida as jp', 'users.id', '=', 'jp.user_id')
            ->join('partidas', 'jp.partida_id', '=', 'partidas.id')
            ->join('saldos as s', 'users.id', '=', 's.user_id')
            ->where('partidas.id','=', $partida->id)
            ->where('jp.user_retirado', '=','no')
            ->where('jp.estado_jugador','=','activo')
           // ->where('partidas.estado_partida', 'en_espera')
            //->orWhere('partidas.estado_partida', 'en_curso')
            ->select('users.id','users.name','users.username','users.email','users.profile_photo_path','s.saldo',
            'jp.id as jp_id','jp.is_dealer','jp.is_small_blind','jp.is_big_blind','jp.es_turno','jp.es_ganador','jp.user_id','jp.partida_id','jp.monto_apuesta','jp.posicion_jugador_en_silla')
            ->get();

          //  return $users;
            $resultado = [];
            //$ronda= Ronda::where('partida_id',$partida->id)->first();
            $ronda_en_curso= $this->rondaRepository->first_ronda_en_curso($partida->id);
            $cartas_cumunitarias=[];

            if($partida->estado_partida != 'en_espera'){
//                error_log("Entra a el log de cartas cumunitarias");
                if(!is_null($ronda_en_curso)){
                    $cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                   // $cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id,4);
                }else{
                    //$cartas_cumunitarias= $this->partidaRepository->get_cartas_comunitarias_ronda_en_curso($partida->id, $ronda_en_curso->nro_ronda);
                }
            }

            foreach ($users as $jugador) {
                $jugadorId = $jugador->id;
                $partidaId = $partida->id;
                $timeBanksRestantes = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($jugadorId, $partidaId);
                if($ronda_en_curso !=null && $ronda_en_curso->id != null){
                    error_log("ronda en curso : $ronda_en_curso");
                $ultimaApuestaJugador = $this->apuestaEnRondaRepository->get_ultima_apuesta($ronda_en_curso->id, $jugadorId);
                error_log("esta es la ronda en curso: $ronda_en_curso->id");
                error_log("este es el jugadorId : $jugadorId");
                error_log("esta es la ultima apuesta : $ultimaApuestaJugador");
                }else{
                    $ultimaApuestaJugador = "";
                }
                if (!isset($resultado[$jugadorId])) {
                    $resultado[$jugadorId] = [
                        'id' => $jugador->id,
                        'name' => $jugador->name,
                        'username' => $jugador->username,
                        'email'=>$jugador->email,
                        'saldo'=>$jugador->saldo,
                        'profile_photo_path'=>$jugador->profile_photo_path,
                        'detalle' => [] // Subobjeto para jugadores_partida
                    ];
                }

                $apuesta=null;
                if(!is_null($ronda_en_curso)){
                    error_log("entra a apuesta");
                    error_log("ronda en curso---------------------: ".$ronda_en_curso->id);
                    error_log("jugador id: ".$jugador->id);
                    $apuesta= ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id,$jugador->id);
                    error_log("apuesta: ".$apuesta);
                }
                $cartas_user=[];
                if($partida->estado_partida!='en_espera'){
                    $cartas_user = $this->get_cartas_preflop_user($partida->id,$jugador->id);

                }

                $resultado[$jugadorId]['detalle'][] =[
                    'id' => $jugador->jp_id,
                    'partida_id' => $jugador->partida_id,
                    'user_id' => $jugador->user_id,
                    'is_dealer' => $jugador->is_dealer,
                    'is_small_blind'=>$jugador->is_small_blind,
                    'is_big_blind'=>$jugador->is_big_blind,
                    'es_turno'=>$jugador->es_turno,
                    'es_ganador'=>$jugador->es_ganador,
                    'monto_apuesta'=>$jugador->monto_apuesta,
                    'posicion_jugador_en_silla'=>$jugador->posicion_jugador_en_silla,
                    'apuesta'=>$apuesta? $apuesta->monto :0,
                    'time_banks_restantes'=>$timeBanksRestantes ?: 0,
                    'ultima_accion'=>$ultimaApuestaJugador ?: null,
                    'cartas'=>$cartas_user,

                ];
            }
            error_log("llega a antes de pots");
            $partidaId = $partida->id;
            error_log("partida id: $partidaId");
                $pots = DB::table('pots as p')
                    ->selectRaw('
                p.id                   AS pot_id,
                p.ronda_id,
                p.amount,
                p.status,
                JSON_ARRAYAGG(
                    JSON_OBJECT(
                        "user_id",            u.id,
                    "name",               u.name,
                    "username",           u.username,
                    "profile_photo_path", u.profile_photo_path,
                    "contributed",        pp.contributed
                        )
                     )                        AS eligible_players
                ')
                    ->join('pot_player as pp', function ($j) {
                        $j->on('pp.pot_id', '=', 'p.id')
                            ->where('pp.eligible', 1);
                    })
                    ->join('users as u', 'u.id', '=', 'pp.user_id')
                    ->where('p.partida_id', $partidaId)
                    ->groupBy('p.id', 'p.ronda_id', 'p.amount', 'p.status')
                    ->orderBy('p.id')
                    ->get()
                    ->map(function ($row) {
                        // 🔑  convert the JSON string to a PHP array
                        $row->eligible_players = json_decode($row->eligible_players, true);
                        return $row;
                    });
                $jugadores = collect($resultado)->values();
//             error_log(json_encode($mesa));
             error_log("partida----------------------".json_encode($partida));
//             error_log(json_encode($jugadores));
//             error_log(json_encode($cartas_cumunitarias));
//             if($ronda_en_curso != null){
//             error_log(json_encode($ronda_en_curso->nro_ronda));
//             }
             error_log("This is a console message llego antes.\n");
            $ids_ronda= Ronda::where('partida_id',$partidaId)->pluck('id');
            $apuesta_maxima = ApuestaEnRonda::find_apuesta_mayor_rondas($ids_ronda)->monto ?? 0;
            error_log("apuesta_maxima--------------".$apuesta_maxima);
            ActualizarJuego::dispatch($mesa,$partida,$jugadores,$cartas_cumunitarias, $ronda_en_curso? $ronda_en_curso->nro_ronda :0, $pots);
            error_log("This is a console message llego despues.\n");

            return response()->json([
            'status' => 'success',
            'code'=>200,
            'message' => 'Datos recuperado exitosamente!',
            'partida' => $partida,
            'nro_ronda'=>$ronda_en_curso? $ronda_en_curso->nro_ronda :0,
            'jugadores_partida'=>$jugadores,
            'cartas_comunitarias'=>$cartas_cumunitarias,
        ], 200);



        }  catch (\Exception $e) {
            error_log("error en get_partida_mesa: ".$e);
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $e->getMessage()
            ], 500);
        }

    }
    public function crear_partida( $mesa_id){

        try{

            $mesa=  $this->mesaRepository->get_mesa_id($mesa_id);
            $partida_en_curso= Partida::active()->where('mesa_id','=',$mesa->id)->where('estado_partida','=','en_espera')->first();
            if(!$partida_en_curso ){
                DB::beginTransaction();
                $dato=  Partida::max('id');
                $newid=     $dato+1;
                $partida= new Partida();
                $partida->codigo= "M".$mesa->id."P".$newid;
                $partida->mesa_id= $mesa->id;
                $partida->estado_partida= 'en_espera';
                $partida->monto_total_bote=0;
                $partida->tipo_poker='Texas Hold em';
                $partida->estado_juego='iniciado';
                $partida->fecha_hora_iniciado= now();
                $partida->save();
                $partida= $this->partidaRepository->first_partida($mesa->id);

                $this->create_jugadores_partida($partida->id,$mesa_id);

                //actualizar mesa
                $m_mesa=  $this->mesaRepository->first_key($mesa_id);
                $m_mesa->estado_mesa= 'ocupado';
                $m_mesa->update();

                $dato=array();
                $dato["partida"]=Partida::where('id','=',$partida->id)->first();
                $dato["mesa"]=$m_mesa;
                $this->accionesRepository->guardar_accion($dato);

                DB::commit();

                return $partida;

            }
        }catch (\Throwable $th){
            DB::rollBack();
            return response()->json([
                'estatus'=>'error',
                'code'=>500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

    }
    public function create_jugadores_partida($partida_id,$mesa_id){
        try {
            $user = auth("api")->user();
            $m_sillas= $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
            foreach ($m_sillas as $key=> $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if(!is_null($m_user)){
                    $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id,$m_user->id);
                    if($user_en_espera){
                        $item_jugador=  JugadoresPartida::active()->jugadorSalaEspera($partida_id,$user->id)->first();
                        if(!is_null($item_jugador)){
                            $item_jugador->estado_jugador = 'activo';
                            $item_jugador->update();
                        }
                        continue;
                    }else{
                        $item= new JugadoresPartida();
                        $item->cantidad_ficha_jugador = 0;
                        $item->posicion_jugador_en_silla = $item_s->orden;
                        $item->is_small_blind = false;
                        $item->is_big_blind = false;
                        $item->monto_apuesta = 0;
                        $item->partida_id = $partida_id;
                        $item->user_id = $m_user->id;
                        $item->estado_jugador = $m_user->id===$user->id?'activo':'sala_espera';
                        $item->save();
                    }
                }
            }

            if(count($m_sillas) >= 2){
                $this->asignar_roles($partida_id,$mesa_id);
            }


        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }

    }

    //posiblemente se implemente
    public function create_jugador_partida_sala_espera($partida_id,$mesa_id,$userId){
        //este es la opcion de crear cada jugador
        $m_sillas= $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);
        foreach ($m_sillas as $key=> $item_s) {
            $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
            if(!is_null($m_user)){
                $user_en_espera = $this->jugadoresPartidaRepository->verify_jugador_en_espera_partida($partida_id,$userId);
                if($user_en_espera){
                    continue;
                }else if($m_user->id === $userId){
                    $item= new JugadoresPartida();
                    $item->cantidad_ficha_jugador = 0;
                    $item->posicion_jugador_en_silla = $item_s->orden;
                    $item->is_small_blind = false;
                    $item->is_big_blind = false;
                    $item->monto_apuesta = 0;
                    $item->partida_id = $partida_id;
                    $item->user_id = $m_user->id;
                    $item->estado_jugador = 'sala_espera';
                    $item->save();
                }
            }
        }
    }
    public function asignar_roles($partida_id,$mesa_id){

        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $totalPartidas= $this->partidaRepository->get_partidas_activo_en_mesa($mesa_id);
        //reset roles
        $this->reset_roles_asignados($partida_id);

        if($totalPartidas>=1 && !empty($jugadores)){
                if(count($jugadores)==2){
                    $partida = $totalPartidas-1;
                    $numJugadores = count($jugadores);
                    $dealerIndex = $partida % $numJugadores;
                    $smallBlindIndex = ($dealerIndex) % $numJugadores;
                    $bigBlindIndex = ($dealerIndex + 1) % $numJugadores;

                    $dealer = $jugadores[$dealerIndex];
                    $smallBlind = $jugadores[$smallBlindIndex];
                    $bigBlind = $jugadores[$bigBlindIndex];

                    $dealer->is_dealer=true;
                    $dealer->update();

                    $smallBlind->is_small_blind=true;
                    $smallBlind->update();

                    $bigBlind->is_big_blind= true;
                    $bigBlind->update();

                }else if(count($jugadores) >= 3){
                    $partida = $totalPartidas-1;
                    $numJugadores = count($jugadores);
                    $dealerIndex = $partida % $numJugadores;
                    $smallBlindIndex = ($dealerIndex + 1) % $numJugadores;
                    $bigBlindIndex = ($dealerIndex + 2) % $numJugadores;

                    $dealer = $jugadores[$dealerIndex];
                    $smallBlind = $jugadores[$smallBlindIndex];
                    $bigBlind = $jugadores[$bigBlindIndex];

                    $dealer->is_dealer=true;
                    $dealer->update();

                    $smallBlind->is_small_blind=true;
                    $smallBlind->update();

                    $bigBlind->is_big_blind= true;
                    $bigBlind->update();
                }
        }

    }
    public function reset_roles_asignados($partida_id){
        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        foreach ($jugadores as $key=> $item_jp) {
                $item_jp->is_dealer=false;
                $item_jp->is_small_blind=false;
                $item_jp->is_big_blind=false;
                $item_jp->update();
        }
    }
    public function iniciar_partida(Request $request)
    {
        try{
            error_log("entra aqui iniciar partida");
            $mesa= $this->mesaRepository->first_codigo('codigo',$request->codigo_mesa);
            $partida=Partida::where('mesa_id','=',$mesa->id)
                ->where(function($query) {
                    $query->where('estado_partida', '=', 'en_espera');
                })->latest()->first();

            if($partida){
                error_log("partida ya existe");
                DB::beginTransaction();

                $partida->estado_partida='en_curso';
                $partida->update();

                //cartas para jugadores
                $partidaId= $partida->id;
                $cant_rondas = Ronda::where('partida_id',$partidaId)->count();

                if($cant_rondas===4){
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'Ya existe rondas para la partida.',
                    ], 200);
                }

                $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
               //return $jugadores;
                $cartas_repartidas= Cartas::repartirCartasAJugadores($count_jugadores);
                print("llega antes de cartas");
                $arr_cartas=  $cartas_repartidas['jugadorManos'];
                $cartas_restantes= $cartas_repartidas['cartasRestantes'];
                $cartas_comunitarias= Cartas::repartirCartasComunitarias($cartas_restantes);

                $cartasFlop= $cartas_comunitarias['flop'];
                $cartasTurn= $cartas_comunitarias['turn'];
                $cartasRiver= $cartas_comunitarias['river'];
                $cartasComunitarias= $cartas_comunitarias['comunitarias'];

                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];
                //se asigna 2  cartas a cada jugador
                error_log("llega antes cartas preflop");
                for($i=0; $i < count($arr_cartas) ; $i++) {
                    $cartas= $arr_cartas[$i];
                    $jugador= $jugadores[$i];
                    foreach ($cartas as $key => $carta) {
                        $partida_carta=new PartidaCartas();
                        $partida_carta->carta_id=   $carta['id'];
                        $partida_carta->user_id=    $jugador->user_id;
                        $partida_carta->partida_id= $jugador->partida_id;
                        $partida_carta->save();
                        array_push($cartas_preflop, (object)['id'=>$carta['id'],'valor'=>$carta['valor'],'palo'=>$carta['palo']]);
                    }
                }

                $cartas_flop = $this->cargarCartas($cartasFlop);
                $cartas_turn = $this->cargarCartas($cartasTurn);
                $cartas_river = $this->cargarCartas($cartasRiver);
                error_log("llega antes de crear rondas");
                $this->crear_rondas($partidaId,'preflop',1,$cartas_preflop);
                $this->crear_rondas($partidaId,'flop',2,$cartas_flop);
                $this->crear_rondas($partidaId,'turn',3,$cartas_turn);
                $this->crear_rondas($partidaId,'river',4,$cartas_river);
                $dato=array();
                $dato["partida"]=Partida::where('id','=',$partida->id)->first();
                $dato["jugadores"]=$jugadores;
                $dato["cartas_comunitarias_pre_flop"]=$cartas_preflop;
                $dato["cartas_usadas"]=$cartasComunitarias;
                $dato["partida_cartas"]=PartidaCartas::where('partida_id','=',$partida->id)->get();
                $dato["rondas"]=Ronda::where('partida_id','=',$partida->id)->get();

                $this->accionesRepository->guardar_accion($dato);
                error_log("llega antes evento");
                DB::commit();
                $resp = $this->partidaRepository->emitir_evento_get_partida_mesa($mesa->codigo);


                if(!$resp){
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'Ups.. ocurrio un error al emitir el evento',
                    ], 200);
                }

                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => '¡Partida iniciada exitosamente!',
                   // 'cartas'=>$cartas_barajadas

                ], 200);
            }
            DB::rollBack();
            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => '¡No se encontró la partida!',

            ], 200);

        }  catch (\Throwable $th){
                DB::rollBack();
                return response()->json([
                    'estatus'=>'error',
                    'code'=>500,
                    'error' => 'Ocurrió un error',
                    'message' => $th->getMessage()
                ], 500);
            }
    }
    public function crear_rondas( $partida_id,$name_ronda,$nro_ronda,$cartas_comunitarias){
        $ronda=new Ronda();
        $ronda->nombre=$name_ronda;
        $ronda->nro_ronda=$nro_ronda;
        if($nro_ronda>1){
            $ronda->estado_ronda='pendiente';
        }
        $ronda->cartas_comunitarias= json_encode($cartas_comunitarias);
        $ronda->partida_id=$partida_id;
        $ronda->save();
    }
    public function cargarCartas($cartas){
        $carta_ronda=[];
        foreach ($cartas as $key => $carta) {
            $id   =   $carta['id'];
            $valor =    $carta['valor'];
            $palo=      $carta['palo'];
            array_push($carta_ronda, (object)['id'=>$id,'valor'=>$valor,'palo'=>$palo]);
        }
        return $carta_ronda;
    }





    public function get_cartas_comunitarias(Request $request){
        try {
            $partidaId= $request->partida_id;
            $nroRonda = $request->nro_ronda;

            if(!$partidaId){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'El id partida es requerido.',
                    'data' => null
                ],200);
            }


            $partida_ronda= $this->partidaRepository->get_partida_ronda_cartas($partidaId,$nroRonda);

            $resultado = null;
            $estadoRonda='';
            $arrar_cartas_r= $partida_ronda->rondas;
            foreach ($arrar_cartas_r as $key => $ronda) {
                $estadoRonda= $this->actualizar_ronda($ronda->id,$ronda->estado_ronda);
                if($nroRonda == $ronda->nro_ronda){
                    // $estado= $nroRonda==4 ? 'en_curso':'pendiente';
                    // $estadoRonda = $this->actualizar_ronda($ronda->id,$estado);
                    $comunitarias=null;
                    if($key==1){
                        $cartas_flop= $arrar_cartas_r[$key]->cartas_comunitarias;
                        $comunitarias = json_decode($cartas_flop);
                    }
                    if($key==2){
                        $cartas_flop= json_decode($arrar_cartas_r[$key-1]->cartas_comunitarias);
                        $cartas_turn= json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value) {
                           array_push($cartas_flop,(object)$value);
                        }
                        $comunitarias = $cartas_flop;
                    }
                    if($key==3){
                        $cartas_flop= json_decode($arrar_cartas_r[$key-2]->cartas_comunitarias);
                        $cartas_turn= json_decode($arrar_cartas_r[$key-1]->cartas_comunitarias);
                        $cartas_river=json_decode($arrar_cartas_r[$key]->cartas_comunitarias);
                        foreach ($cartas_turn as $key => $value_t) {
                            array_push($cartas_flop, (object)$value_t);
                        }
                        foreach ($cartas_river as $key => $value) {
                            array_push($cartas_flop,(object)$value);
                        }
                        $comunitarias = $cartas_flop;
                    }

                    if(!isset($resultado[$key])) {
                        $resultado = (object)[
                            'id' => $ronda->id,
                            'nro_ronda' => $ronda->nro_ronda,
                            'nombre' => $ronda->nombre,
                            //'estado_ronda'=>$ronda->estado_ronda=='pendiente'?'en_curso':'finalizado',
                            'estado_ronda'=>$estadoRonda->estado_ronda,
                            'monto_bote'=>$ronda->monto_bote,
                            'cartas_comunitarias'=>$comunitarias
                        ];
                    }
                }
            }

            //$ronda_cartas_comunitarias = collect($resultado)->values();

            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'El id partida es requerido.',
                'ronda_cartas_comunitarias' => $resultado,
            ],200);




        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);

        }
    }
    public function actualizar_ronda($rondaId,$estado){
        $itemR= Ronda::find($rondaId);
        $itemR->estado_ronda = $estado==='pendiente'? 'en_curso':'finalizado';
        $itemR->update();

        return $itemR;
    }
    public function get_cartas_preflop_user($partidaId, $userId){
        $jugadoresCartas=PartidaCartas::with('carta')->where('partida_id', $partidaId)->where('user_id',$userId)->get();
        $cartas= $jugadoresCartas->map(function ($item, $key){
            return $item['carta'];
        });
        return $cartas;
    }

    public function get_repartir_cartas_preflop(Request $request){
        $partidaId= $request->partida_id;


        if(!$partidaId){
            return response()->json([
                'status' => 'error',
                'code'=>200,
                'message' => 'El id partida es requerido.',
                'data' => null
            ],200);
        }
        $jugadoresCartas = PartidaCartas::where('partida_id',$partidaId)
        ->select('user_id', 'partida_id', DB::raw('json_arrayagg(carta_id) as cartas'))
        ->groupBy('user_id', 'partida_id')
        ->get();

        $resultado=[];
        foreach ($jugadoresCartas as $key => $jugador_carta) {
            $resultado[$jugador_carta->user_id] = [
                'user_id' => $jugador_carta->user_id,
                'partida_id' => $jugador_carta->partida_id
            ];
            $carts= json_decode($jugador_carta->cartas);
            $cartas_jpu=[];
            foreach ($carts as $key => $value) {
                $item_c = Cartas::find($value);
                array_push($cartas_jpu, $item_c);
            }
            $resultado[$jugador_carta->user_id]['cartas']= $cartas_jpu;
        }
        $jugadoresConDetallesCartas = collect($resultado)->values();
        return response()->json([
            'status' => 'success',
            'code'=>200,
            'message' => 'Dato recuperado exitosamente.!',
            'jugador_cartas'=>$jugadoresConDetallesCartas,
        ], 200);
    }

    public function get_rondas_partida(Request $request){
        try {
            $partidaId= $request->partida_id;
            if(!$partidaId){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'El id partida es requerido.',
                    'data' => null
                ],200);
            }
            $partida_ronda= $this->partidaRepository->get_partida_ronda($partidaId);

            if(is_null($partida_ronda)){
                return response()->json([
                    'status' => 'error',
                    'code'=>200,
                    'message' => 'No existe rondas para esta partida ',
                    'data' => null
                ],200);
            }

            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'Dato recuperado exitosamente.!',
                'rondas'=>$partida_ronda->rondas? $partida_ronda->rondas:[],
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }
    }



    public function apostar_ficha_en_partida_obligatoria(Request $request){

        try {
            $user= auth('api')->user();
            $user_id= $user->id;
            $user_saldo= User::get_saldo_user($user_id);
            $saldo=$user_saldo->saldo_sum_saldo;
            $monto_apuesta= $request->valor_ficha;
            if($monto_apuesta % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',403,'La apuesta debe ser un múltiplo de 5.',null);
            }
            if($saldo < $monto_apuesta){
                return $this->messageErrorOrSuccess('errors',403,'Saldo insuficiente, debe cargar saldo a su cuenta.',null);
            }

            $partida_id= $request->partida_id;
            $role_sm_blind_user= $this->jugadoresPartidaRepository->get_is_small_blind($partida_id,$user_id);
            $role_big_blind_user= $this->jugadoresPartidaRepository->get_is_big_blind($partida_id,$user_id);

            if(!is_null($role_sm_blind_user)){
                $role_sm_blind_user->monto_apuesta= $monto_apuesta;
                $role_sm_blind_user->update();
                $this->rebuildPots($partida_id);
                return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_sm_blind_user);
            }else if(!is_null($role_big_blind_user)){
                $small= $this->jugadoresPartidaRepository->first_is_small_blind($partida_id);
                $verify= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
                if(!is_null($small) && $verify){
                    $monto_sm= $small->monto_apuesta*2;
                    if($monto_apuesta == $monto_sm){
                        $role_big_blind_user->monto_apuesta= $monto_apuesta;
                        $role_big_blind_user->update();
                        $this->rebuildPots($partida_id);
                        return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_big_blind_user);
                    }else{
                        return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo',null);
                    }
                }else{
                    return $this->messageErrorOrSuccess('errors',403,'El jugador con rol de small blind debe realizar inicialmente la apuesta.',null);
                }
            }else{
                return $this->messageErrorOrSuccess('errors',403,'Permiso denegado para realizar apuestas, debe cumplir las reglas del juego',null);
            }



        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }

    }


    public function apostar_ficha_en_partida(Request $request){
        try {

            $user= auth('api')->user();
            $user_id= $user->id;
            $user_saldo= User::get_saldo_user($user_id);
            $saldo=$user_saldo->saldo_sum_saldo;
            $monto_apuesta= $request->valor_ficha;
            error_log($request);
            //return $monto_apuesta;
            if($monto_apuesta % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',403,'La apuesta debe ser un múltiplo de 5.',null);
            }
            if($saldo < $monto_apuesta){
                return $this->messageErrorOrSuccess('errors',403,'Saldo insuficiente, debe cargar saldo a su cuenta.',null);
            }

            $partida_id= $request->partida_id;
            $accion_j= $request->accion_jugador;
            $ronda_id= $request->ronda_id;

            //verificar que ya apostaron smmal y big
            $role_sm_blind= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
            $role_big_blind= $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partida_id);

            if($role_sm_blind && $role_big_blind){
                error_log('entro small y big blind');
                $big= $this->jugadoresPartidaRepository->first_is_big_blind($partida_id);
                //$apuesta_mayor = ApuestaEnRonda::find_apuesta_mayor($ronda_id);
                $item_max_apuesta = Ronda::find_apuesta_mayor_ronda($partida_id);
                $apuesta_mayor= $item_max_apuesta->apuestas_en_rondas_max_monto;

                $apuesta_mayor_en_curso=0;
                if(!$apuesta_mayor){
                    if($big->monto_apuesta > $apuesta_mayor){
                        $apuesta_mayor_en_curso= $big->monto_apuesta;
                    }else if($apuesta_mayor > $big->monto_apuesta){
                        $apuesta_mayor_en_curso= $apuesta_mayor;
                    }
                }else{
                    $apuesta_mayor_en_curso= $big->monto_apuesta;
                }

                if(!is_null($big)){
                    error_log("entro big");
                    error_log($accion_j);
                    if($accion_j=='igualar'){
                        if($monto_apuesta == $apuesta_mayor_en_curso){
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= $monto_apuesta;
                            $model_r->accion_jugador= $request->accion_jugador;
                            $model_r->ronda_id= $ronda_id;
                            $model_r->user_id= $user_id;
                            $model_r->save();
                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                        }else{
                            return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo de apuesta',null);
                        }
                    }else if($accion_j== 'pasar'){
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto= 0;
                        $model_r->accion_jugador= 'pasar';
                        $model_r->ronda_id= $ronda_id;
                        $model_r->user_id= $user_id;
                        $model_r->save();
                        return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                    }else if($accion_j == 'subir'){
                        error_log('subir');
                        if($monto_apuesta > $apuesta_mayor_en_curso){
                            error_log('entra a if');
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= $monto_apuesta;
                            $model_r->accion_jugador= $request->accion_jugador;
                            $model_r->ronda_id= $ronda_id;
                            $model_r->user_id= $user_id;
                            $model_r->save();

                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                        }else{
                            return $this->messageErrorOrSuccess('errors',403,'El monto apostado no corresponde al mínimo de apuesta',null);
                        }
                    }else if($accion_j== 'retirarse'){
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto= 0;
                        $model_r->accion_jugador= 'retirado';
                        $model_r->ronda_id= $ronda_id;
                        $model_r->user_id= $user_id;
                        $model_r->save();
                        return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                    }
                }
            }else{
                return $this->messageErrorOrSuccess('error',403,'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego',null);
            }


        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }

    }
    public function utilizar_time_bank_jugador(Request $Request)
    {
        error_log("time_bank");
        try{
            $user = auth('api')->user();
            $user_id = $user->id;
            $partida_id = $Request->partida_id;
            $time_banks_restantes_jugador = $this->jugadoresPartidaRepository->obtener_time_banks_restantes($user_id,$partida_id);
            if($time_banks_restantes_jugador<=0){
                return $this->messageErrorOrSuccess('error', '250', 'No tienes time banks disponibles', null );
            }
            $this->jugadoresPartidaRepository->usar_time_bank_jugador($user_id,$partida_id);
            error_log("llega aqui time bank");
            return $this->messageErrorOrSuccess('success', '200', 'Time Bank utilizado correctamente', null);
        }catch  (\Throwable $th){
            error_log($th);
            return $this->messageErrorOrSuccess('error','500', 'Error inesperado al utilizar el time bank jugador', null);
        }
    }

    public function rebuildPots(int $partidaId): void
    {
        try {

        error_log("Entra en rebuildPots");
        // 1. Gather committed chips per active player so far in this hand
        $committed = ApuestaEnRonda::whereIn(
            'ronda_id',
            Ronda::where('partida_id',$partidaId)->pluck('id')
        )
            ->selectRaw('user_id, SUM(monto) as stack')
            ->groupBy('user_id')
            ->get()
            ->pluck('stack','user_id')
            ->toArray();//  [userId => totalChipsCommitted]
        error_log("rebuildPots");
        //log each commited
        error_log(json_encode($committed));
        // 2. Remove players who already folded from consideration
        $folded = JugadoresPartida::where('partida_id',$partidaId)
            ->where('user_retirado','si')
            ->pluck('user_id')
            ->toArray();
//        error_log(json_encode($folded));
//        foreach ($folded as $uid) unset($committed[$uid]);

        // 3. Sort ascending – the secret sauce for side-pot splitting
        asort($committed);                    // smallest stack first
        $uniqueLevels = array_unique($committed);

        // 4. Wipe any previous pots for this hand – simpler & 100 % safe
        Pot::where('partida_id',$partidaId)->delete();

        // 5. Build pots iteratively
        $prev = 0;
        foreach ($uniqueLevels as $level) {
            $playersInPot = array_keys(array_filter($committed, fn($amt) => $amt >= $level));
            $chipsFromEach = $level - $prev;
            $potAmount     = $chipsFromEach * count($playersInPot);

            $pot = Pot::create([
                'partida_id' => $partidaId,
                'amount'     => $potAmount,
            ]);

            foreach ($playersInPot as $uid) {
                $pot->players()->attach($uid, [
                    'contributed' => $chipsFromEach,
                    'eligible'    => !in_array($uid,$folded), // folded players are not eligible
                ]);
            }
            $prev = $level;
        }
        } catch (\Throwable $th) {
            error_log($th);
        }

    }


    public function guardar_apuestas_jugador(Request $request){
        try {
            error_log("guardar_apuestas_jugador");
            $user= auth('api')->user();
            $user_id= $user->id;
            $user_saldo= User::get_saldo_user($user_id);
            $saldo=$user_saldo->saldo_sum_saldo;
            $monto_apuesta= $request->valor_ficha;


            if($monto_apuesta % 5 !== 0) {
                return $this->messageErrorOrSuccess('errors',200,'La apuesta debe ser un múltiplo de 5.',null);
            }
            if($saldo < $monto_apuesta){
                return $this->messageErrorOrSuccess('errors',200,'Saldo insuficiente, debe cargar saldo a su cuenta.',null);
            }



            $partida_id= $request->partida_id;
            $accion_j= $request->accion_jugador;
           // $ronda_id= $request->ronda_id;

            //para small y big
            $role_sm_blind_user= $this->jugadoresPartidaRepository->get_is_small_blind($partida_id,$user_id);
            $role_big_blind_user= $this->jugadoresPartidaRepository->get_is_big_blind($partida_id,$user_id);

            if($accion_j=='small_blind' || $accion_j=='big_blind'){
                $ronda= Ronda::where('partida_id',$partida_id)->first();
                if(!is_null($role_sm_blind_user)){
                    $role_sm_blind_user->monto_apuesta= $monto_apuesta;
                    $role_sm_blind_user->update();

                    $model_r = new ApuestaEnRonda();
                    $model_r->monto= $monto_apuesta;
                    $model_r->accion_jugador= $request->accion_jugador;
                    $model_r->ronda_id= $ronda->id;
                    $model_r->user_id= $user_id;
                    $model_r->save();

                    $ronda = $this->rondaRepository->first_ronda_partida($partida_id);
                    $ronda->estado_ronda= 'en_curso';
                    $ronda->update();

                    $this->apuestaEnRondaRepository->registrarBitacora($ronda,BaseRepository::ACCION_GUARDAR);  //bitacora

                    $this->rondaRepository->actualizarApuestasRonda($partida_id);
                    $this->partidaRepository->actualizarBotePartida($partida_id,$monto_apuesta);
                    $this->rebuildPots($partida_id);

                    return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_sm_blind_user);
                }else if(!is_null($role_big_blind_user)){
                    $small= $this->jugadoresPartidaRepository->first_is_small_blind($partida_id);
                    $verify= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
                    if(!is_null($small) && $verify){
                        $monto_sm= $small->monto_apuesta*2;
                        if($monto_apuesta == $monto_sm){
                            $role_big_blind_user->monto_apuesta= $monto_apuesta;
                            $role_big_blind_user->update();

                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= $monto_apuesta;
                            $model_r->accion_jugador= $request->accion_jugador;
                            $model_r->ronda_id= $ronda->id;
                            $model_r->user_id= $user_id;
                            $model_r->save();
                            $this->rondaRepository->actualizarApuestasRonda($partida_id);
                            $this->partidaRepository->actualizarBotePartida($partida_id,$monto_apuesta);

                           $this->apuestaEnRondaRepository->registrarBitacora($model_r,BaseRepository::ACCION_GUARDAR);  //bitacora

                            $this->rebuildPots($partida_id);

                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$role_big_blind_user);
                        }
                    }
                }
            }



                //end


            //verificar que ya apostaron smmal y big
            $role_sm_blind= $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida_id);
            $role_big_blind= $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partida_id);

            if($role_sm_blind && $role_big_blind){

                $ronda_en_curso= $this->rondaRepository->first_ronda_en_curso($partida_id);
                // $ids_ronda= Ronda::where('partida_id',$partida_id)->pluck('id');
                error_log("entra a ids ronda");
                error_log($partida_id);
                $ids_ronda = $this->rondaRepository->first_ronda_en_curso($partida_id)?->id;
                error_log("ids ronda: ".$ids_ronda);
                
                //if($ronda_en_curso->nro_ronda===1){}
                    $big= $this->jugadoresPartidaRepository->first_is_big_blind($partida_id);
                    $item_max_apuesta = ApuestaEnRonda::find_apuesta_mayor_en_ronda($ids_ronda);
                    error_log("item max apuesta: ".$item_max_apuesta);
                    //$item_max_apuesta= ApuestaEnRonda::find_apuesta_mayor_rondas($ids_ronda);
                    //return $item_max_apuesta;
                    $apuesta_mayor_en_curso= $item_max_apuesta->monto ?? 0;
                    error_log("apuesta mayor en curso: ".$apuesta_mayor_en_curso);

                    $big_blind_bet = $this->jugadoresPartidaRepository->first_is_big_blind($partida_id)->monto_apuesta ??0;
                    // if($apuesta_mayor_en_curso < $big_blind_bet){
                    //     $apuesta_mayor_en_curso = $big_blind_bet;
                    // }
                    /*
                    if(!$apuesta_mayor){
                        if($big->monto_apuesta > $apuesta_mayor){
                            $apuesta_mayor_en_curso= $big->monto_apuesta;
                        }else if($apuesta_mayor > $big->monto_apuesta){
                            $apuesta_mayor_en_curso= $apuesta_mayor;
                        }
                    }else{
                        $apuesta_mayor_en_curso= $big->monto_apuesta;
                    }
                */



                //apuestas en la ronda en curso

                if(!is_null($big)){
                    if($accion_j=='igualar'){
                        error_log("entra a igualar");
                        error_log("ids ronda: ".$ids_ronda);
                        error_log("user id: ".$user_id);
                        try{
                            $apuesta_user= ApuestaEnRonda::first_apuesta_ronda_user($ids_ronda,$user_id) ?? 0;
                        }catch(\Throwable $th){
                            error_log("error en apuesta user");
                            error_log($th);
                        }


                        // $monto_result= $monto_apuesta + $apuesta_user->monto;
                        //$apuesta_user= $this->rondaRepository->find_apuestas_ronda_user($partida_id,$user_id);
                        //return $apuesta_user;
                        error_log("apuesta user");
                        error_log($apuesta_user);
                        error_log("monto apuesta");
                        error_log($monto_apuesta);
                        if($apuesta_user){
                            $monto_result= $monto_apuesta + $apuesta_user->monto;
                        }else{
                            $monto_result= $monto_apuesta;
                        }
                        error_log("apuestasssss");
                        error_log($monto_result);
                        error_log($apuesta_mayor_en_curso);
                        
                        if($monto_result == $apuesta_mayor_en_curso){
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= $monto_apuesta;
                            $model_r->accion_jugador= $request->accion_jugador;
                            $model_r->ronda_id= $ronda_en_curso->id;
                            $model_r->user_id= $user_id;
                            $model_r->save();

                            $this->rondaRepository->actualizarApuestasRonda($partida_id);
                            $this->partidaRepository->actualizarBotePartida($partida_id,$monto_apuesta);
                            $this->saldoRepository->descontarSaldoApuesta($user_id,$monto_apuesta);
                            $this->rebuildPots($partida_id);
                            $this->avanzarTurno($partida_id);

                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                        }else{
                            return $this->messageErrorOrSuccess('errors',200,'El monto apostado no corresponde para igualar la apuesta',null);
                        }
                    }else if($accion_j== 'pasar'){
                        try{
                            $apuesta_user = ApuestaEnRonda::first_apuesta_ronda_user($ids_ronda,$user_id);
                            $monto_ya_apostado = $apuesta_user ? $apuesta_user->monto : 0;

                            if($monto_ya_apostado >= $apuesta_mayor_en_curso){

                                $model_r = new ApuestaEnRonda();
                                $model_r->monto= 0;
                                $model_r->accion_jugador= 'pasar';
                                $model_r->ronda_id= $ronda_en_curso->id;
                                $model_r->user_id= $user_id;
                                $model_r->save();
                                $this->rebuildPots($partida_id);
                                $this->avanzarTurno($partida_id);
                                $todosHanPasado = $this->determinarSiPasar( $partida_id, $ronda_en_curso->id);
                                if($todosHanPasado){
                                    error_log($todosHanPasado);
                                    error_log("llega al if");
                                    $codigoMesa = $this->partidaRepository->getCodigo($partida_id);

                                    list($mesaId) = sscanf($codigoMesa, "M%d");
                                    EsperandoDealer::dispatch($mesaId, $partida_id, true);
                                    // Now $mesaId contains the number (e.g., 7 from 'M7P6' or 12 from 'M12P6')
                                    //emitir evento para pausar partida en dispositivo
                                }
                                return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                            } else{
                                return $this->messageErrorOrSuccess('error', 200, 'No puede pasar, debe igualar la apuesta de '. $apuesta_mayor_en_curso, null);
                            }
                        } catch (\Throwable $th){
                            error_log($th);
                        }

                    }else if($accion_j == 'subir'){
                        error_log("llega al accion subir");
                        //$apuesta_user= ApuestaEnRonda::first_apuesta_ronda_user($ronda_en_curso->id,$user_id);
                        $apuesta_user= ApuestaEnRonda::first_apuesta_ronda_user($ids_ronda,$user_id);
                        error_log("ids ronda: ".$ids_ronda);
                        error_log("user id: ".$user_id);
                        error_log("la apuesta en ronda es: ".$apuesta_user);
                        //$apuesta_user= $this->rondaRepository->find_apuestas_ronda_user($partida_id,$user_id);
                        $monto_result= $monto_apuesta + $apuesta_user->monto;

                        error_log("el monto result es: ".$monto_result);
                        error_log("la apuesta mayor en curso es ".$apuesta_mayor_en_curso);
                       // return $monto_result;
                        if($monto_result >= $apuesta_mayor_en_curso * 2){
                            $model_r = new ApuestaEnRonda();
                            $model_r->monto= $monto_apuesta;
                            $model_r->accion_jugador= $request->accion_jugador;
                            $model_r->ronda_id= $ronda_en_curso->id;
                            $model_r->user_id= $user_id;
                            $model_r->save();
                            $this->rondaRepository->actualizarApuestasRonda($partida_id);
                            $this->partidaRepository->actualizarBotePartida($partida_id,$monto_apuesta);
                            $this->saldoRepository->descontarSaldoApuesta($user_id,$monto_apuesta);
                            error_log("Finaliza accion subir");
                            $this->rebuildPots($partida_id);
                            $this->avanzarTurno($partida_id);
                            return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                        }
                        else{
                            error_log("llega al else");
                            return $this->messageErrorOrSuccess('errors',200,'El monto apostado no corresponde al mínimo de apuesta, el monto minimo es '.$apuesta_mayor_en_curso*2,null);
                        }
                    }else if($accion_j=='all_in'){
                        $monto_all_in = $saldo;
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto=$monto_all_in;
                        $model_r->accion_jugador= 'all_in';
                        $model_r->ronda_id = $ronda_en_curso->id;
                        $model_r->user_id = $user_id;
                        $model_r->save();

                        $this->rondaRepository->actualizarApuestasRonda($partida_id);
                        $this->partidaRepository->actualizarBotePartida($partida_id,$monto_all_in);
                        $this->saldoRepository->descontarSaldoApuesta($user_id, $monto_all_in);
                        $this->rebuildPots($partida_id);
                        $this->avanzarTurno($partida_id);
                        return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);
                    } else if($accion_j== 'retirarse'){
                        $model_r = new ApuestaEnRonda();
                        $model_r->monto= 0;
                        $model_r->accion_jugador= 'retirado';
                        $model_r->ronda_id= $ronda_en_curso->id;
                        $model_r->user_id= $user_id;
                        $model_r->save();

                        $user_partida = $this->jugadoresPartidaRepository->first_user_retirada_del_juego($partida_id,$user_id);
                        $user_partida->user_retirado= 'si';
                        $user_partida->update();
                        $this->rebuildPots($partida_id);
                        $this->avanzarTurno($partida_id);
                        //emitir evento de jugador retirado
                        $codigoMesa = $this->partidaRepository->getCodigo($partida_id);
                        // Parse the string to get the integer after 'M'
                        list($mesaId) = sscanf($codigoMesa, "M%d");
                        JugadorRetirado::dispatch($mesaId, $partida_id, $user_id);
                        //check if all but one users have retirado
//                        $usuarios_partida = $this->jugadoresPartidaRepository->count_jugadores_partida($partida_id);
                        $usersNoRetirados = $this->jugadoresPartidaRepository->obtenerJugadoresNoRetirado($partida_id);
                        error_log("users retirados");
                        error_log(json_encode($usersNoRetirados));
                        if (count($usersNoRetirados) == 1) {
                            $ganadorId = $usersNoRetirados[0];
                            GanadorDesignado::dispatch($mesaId, $ganadorId);
                        }
                        return $this->messageErrorOrSuccess('success',200,'El registro se realizó correctamente',$model_r);

                    }

                }
            }else{
                return $this->messageErrorOrSuccess('error',200,'El small blind y big blind deben realizar apuestas inicialmente como indica la regla del juego',null);
            }


        } catch (\Throwable $th) {
            return response()->json([
                'status' => 'error',
                'code'=>500,
                'message' => 'An error occurred',
                'errors' => $th->getMessage()
            ], 500);
        }



    }
//    public function avanzarTurno($partidaId){
//        $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);
//
//        if ($jugadorActual) {
//            $jugadorActual->es_turno = false;
//            $jugadorActual->update();
//
//            // Encontrar al siguiente jugador en el orden
//            $siguienteJugador = $this->jugadoresPartidaRepository->siguienteJugador($partidaId,$jugadorActual->posicion_jugador_en_silla);
//            if (!$siguienteJugador) {
//                $siguienteJugador = $this->jugadoresPartidaRepository->getPrimerJugador($partidaId);
//            }
//
//            // Asignar el turno al siguiente jugador
//            if ($siguienteJugador) {
//                $siguienteJugador->es_turno = true;
//                $siguienteJugador->update();
//            }
//        }
//    }

    public function avanzarTurno($partidaId)
    {
        $jugadorActual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaId);

        if (!$jugadorActual) {
            // Cannot advance turn if no one currently has it.
            return;
        }

        // Deactivate the current player's turn
        $jugadorActual->es_turno = false;
        $jugadorActual->update();

        // 1. Get all players who are still in the hand (haven't folded), in seat order.
        $jugadoresEnJuego = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);

        if ($jugadoresEnJuego->count() < 2) {
            // Not enough players left to advance the turn to.
            return;
        }

        // 2. Find the starting index for our search (the player after the current one).
        $indiceActual = $jugadoresEnJuego->search(fn($jugador) => $jugador->user_id === $jugadorActual->user_id);

        // If the current player wasn't found in the active list (should not happen), start from the beginning.
        if ($indiceActual === false) {
            $indiceActual = -1;
        }

        // 3. Loop through players to find the next one who can act.
        // We check each player at most once to prevent an infinite loop if all remaining players are all-in.
        $numJugadores = $jugadoresEnJuego->count();
        for ($i = 1; $i <= $numJugadores; $i++) {
            $siguienteIndice = ($indiceActual + $i) % $numJugadores;
            $siguienteJugador = $jugadoresEnJuego[$siguienteIndice];

            // 4. Check if this player is all-in. A player is all-in if their balance is zero or less.
            $saldo = $this->saldoRepository->getSaldoActual($siguienteJugador->user_id);
            $esAllIn = ($saldo <= 0);

            // 5. If the player is NOT all-in, they are the next to act.
            if (!$esAllIn) {
                $siguienteJugador->es_turno = true;
                $siguienteJugador->update();
                return; // We found the next valid player, so we're done.
            }
            // Otherwise, the loop continues to the next player.
        }

        // If the loop completes, it means all remaining active players are all-in.
        // In this case, no one gets the turn, and the game should proceed to the next stage (e.g., reveal next community card or showdown).
    }
//
//    public function determinarSiPasar($partidaID, $rondaId){
//        error_log($partidaID);
//        error_log($rondaId);
//        $primera_apuesta_ronda = $this->apuestaEnRondaRepository->get_primera_apuesta_ronda($rondaId);
//        $turno_actual = $this->jugadoresPartidaRepository->jugadorTurnoActual($partidaID);
//        error_log($primera_apuesta_ronda);
//        error_log($turno_actual);
//        if($turno_actual->user_id == $primera_apuesta_ronda->user_id){
//            //obtain number of users from jugadoresPartidaRepository
//            $numero_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaID);
//            $ultimas_acciones = $this->apuestaEnRondaRepository->get_ultimas_apuestas_en_ronda($numero_jugadores, $rondaId);
//            //check if all of them have accion_jugador = pasar
//            $all_pasar = true;
//            foreach ($ultimas_acciones as $key => $value) {
//                if ($value->accion_jugador != 'pasar') {
//                    error_log("no ha pasado");
//                    error_log($value);
//                    $all_pasar = false;
//                    break;
//                }
//            }
//            error_log("all pasar");
//            error_log($all_pasar);
//            return $all_pasar;
//        }else{
//            return false;
//        }
//    }

    public function determinarSiPasar($partidaID, $rondaId): bool
    {
        // 1. Get all players who are still in the hand (have not folded).
        $jugadoresActivos = $this->jugadoresPartidaRepository->obtenerJugadoresNoRetirado($partidaID);

        // If only one (or zero) players are left, the betting is over.
        if (count($jugadoresActivos) <= 1) {
            return true;
        }

        // 2. Get all actions (bets, calls, etc.) for the current round.
        $accionesEnRonda = $this->apuestaEnRondaRepository->getAccionesDeLaRonda($rondaId);

        // If no one has acted yet, the round can't be over.
        if ($accionesEnRonda->isEmpty()) {
            return false;
        }

        // 3. Check if every active player has had a turn to act in this round.
        $jugadoresQueActuaronIds = $accionesEnRonda->pluck('user_id')->unique()->all();
        $todosHanActuado = empty(array_diff($jugadoresActivos, $jugadoresQueActuaronIds));
        if (!$todosHanActuado) {
            return false; // The round continues until everyone has acted.
        }

        // 4. Calculate the total amount bet by each player IN THIS ROUND.
        $totalApostadoPorJugador = $accionesEnRonda
            ->groupBy('user_id')
            ->map(fn($apuestas) => $apuestas->sum('monto'));

        // 5. Find the highest total bet made by any single player in this round.
        $apuestaMasAlta = $totalApostadoPorJugador->max();

        // 6. Finally, check if all active players have matched this highest bet OR are all-in.
        foreach ($jugadoresActivos as $jugadorId) {
            $apuestaDelJugador = $totalApostadoPorJugador->get($jugadorId, 0);

            // A player is considered all-in if their current balance is zero.
            $saldoActual = $this->saldoRepository->getSaldoActual($jugadorId);
            $esAllIn = ($saldoActual <= 0);

            // The player's action is complete if they have matched the bet,
            // OR if they are all-in (since they cannot bet more).
            if ($apuestaDelJugador < $apuestaMasAlta && !$esAllIn) {
                // This player has NOT matched the high bet AND they are NOT all-in.
                // Therefore, the action is not complete. The round continues.
                return false;
            }
        }

        // If we get here, every active player has acted and either matched the bet or is all-in. The round is over.
        error_log("Round $rondaId for Partida $partidaID should end.");
        return true;
    }
    public function finalizar_partida(Request $request){
        error_log($request->partida);
        error_log($request->ronda);
        $this->rondaRepository->finalizar_ultima_ronda($request->partida, $request->ronda);
        return $request;
    }





    public function messageErrorOrSuccess($status,$cod_error,$message,$data){
        return response()->json([
            'status' => $status,
            'code'=>$cod_error,
            'message' => $message,
            'data' => $data,
        ], $cod_error);
    }



}
