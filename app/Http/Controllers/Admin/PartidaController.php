<?php

namespace App\Http\Controllers\Admin;
use App\Events\ActualizarJuego;
use App\Models\Cartas;
use App\Models\Dispositivo;
use App\Models\Mesa;
use App\Models\Partida;
use App\Models\PartidaCartas;
use App\Models\Ronda;
use App\Models\Silla;
use App\Repositories\AccionRepository;
use App\Repositories\CartasRepository;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;

use App\Models\JugadoresPartida;
use App\Http\Controllers\Controller;
use App\Models\UserDispositivo;
use App\Repositories\JugadoresPartidaRepository;
use App\Repositories\PartidaRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartidaController extends Controller
{

    private $mesaRepository, $dispositivoRepository,$sillaRepository,$jugadoresPartidaRepository,$partidaRepository,$cartasRepository,$accionesRepository;
    public function __construct(MesaRepository $mesaRepository,
                                DispositivoRepository $dispositivoRepository,
                                SillaRepository $sillaRepository,
                                JugadoresPartidaRepository $jugadoresPartidaRepository,
                                PartidaRepository $partidaRepository,
                                CartasRepository $cartasRepository,
                                AccionRepository $accionesRepository

                                )

    {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->cartasRepository= $cartasRepository;

        $this->jugadoresPartidaRepository= $jugadoresPartidaRepository;
        $this->partidaRepository = $partidaRepository;
        $this->accionesRepository = $accionesRepository;

    }

    //

    public function test()
    {
        $cartas_preflop=  array();
        $cartas_barajadas=Cartas::barajar();
        $contador=0;
        while ($contador<4 ){

            array_push( $cartas_preflop,$cartas_barajadas[$contador] );
            $contador++;
        }
        $cartas_usadas= array();
        $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$cartas_preflop);
        $flop=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,3);
        $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$flop);
        $turn=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
        $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$turn);
        $river=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
        $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$river);

        $cartas_comunitarias=array_merge_recursive($flop,$turn,$river);

        return response()->json([
            'cartas_preflop' => $cartas_preflop,
            'flop' => $flop,
            'turn' => $turn,
            'river' => $river,
            'cartas_usadas'=>$cartas_usadas,
            'cartas'=>$cartas_barajadas,
            'cartas_comunitarias'=>$cartas_comunitarias

        ], 200);

    }
    public function crear_rondas( $partida_id,$name_ronda,$nro_ronda,$cartas_comunitarias){

            $ronda=new Ronda();
            $ronda->nombre=$name_ronda;
            $ronda->nro_ronda=$nro_ronda;
            if($nro_ronda>1){
                $ronda->estado_ronda='pendiente';
            }

            $ronda->cartas_comunitarias=json_encode($cartas_comunitarias);
            $ronda->partida_id=$partida_id;
            $ronda->save();


    }

    public function actualizar_cartas_usadas($cartas_ini_usuadas,$cartas){
        $aux=$cartas_ini_usuadas;
            foreach($cartas as $carta){
                array_push($aux,$carta);
            }
           return $aux;
    }
    public  function get_next_cartas($cartas_iniciales, $cartas_usadas, $nro_cartas){
        $cartas=array();

        $cartas_usadas_aux=$cartas_usadas;
         for($i=0; $i< ($nro_cartas); $i++){
             $ultima_carta= $this->cartasRepository->obtenerUltimoItemExcluyendo2($cartas_iniciales, $cartas_usadas_aux);
             array_push($cartas,$ultima_carta);
             array_push($cartas_usadas_aux,$ultima_carta);
         }
         return $cartas;

    }
    public function iniciar_partida(Request $request)
    {

        try{
            $mesa= $this->mesaRepository->first_key($request->mesa_id);
            $partida=Partida::where('mesa_id','=',$mesa->id)
                ->where(function($query) {
                    $query->where('estado_partida', '=', 'en_espera');
                })
                ->latest()->first();
            
            if($partida){
                /*
                $m_jp_sm = $this->jugadoresPartidaRepository->verify_apuesta_small_blind($partida->id);
                $m_jp_big = $this->jugadoresPartidaRepository->verify_apuesta_big_blind($partida->id);
                if(!$m_jp_sm || !$m_jp_big){
                    return response()->json([
                        'status' => 'success',
                        'code'=>200,
                        'message' => 'La apuesta de small blind y big blind aún no se ha completado, primero debe realizarse para continuar.',
                    ], 200);
                }
*/
                DB::beginTransaction();
                $partida->estado_partida='en_curso';
                $partida->update();



                //cartas para jugadores
                $partidaId= $partida->id;
                $count_jugadores = $this->jugadoresPartidaRepository->count_jugadores_partida($partidaId);
                $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partidaId);
               // return $jugadores;
                $cartas_repartidas= Cartas::repartirCartasAJugadores($count_jugadores);
                
                $arr_cartas=  $cartas_repartidas['jugadorManos'];
                $cartas_restantes= $cartas_repartidas['cartasRestantes'];
                $cartas_comunitarias= Cartas::repartirCartasComunitarias($cartas_restantes);
               // return $cartas_comunitarias->flop;
                $cartasFlop= $cartas_comunitarias['flop'];
                $cartasTurn= $cartas_comunitarias['turn'];
                $cartasRiver= $cartas_comunitarias['river'];
                $cartasComunitarias= $cartas_comunitarias['comunitarias'];
                
                $cartas_preflop = [];
                $cartas_flop = [];
                $cartas_turn = [];
                $cartas_river = [];
                //se asigna 2  cartas a cada jugador
                for ($i=0; $i < count($arr_cartas) ; $i++) {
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
        

                $this->crear_rondas($partidaId,'preflop',1,$cartas_preflop);
                $this->crear_rondas($partidaId,'flop',2,$cartas_flop);
                $this->crear_rondas($partidaId,'turn',3,$cartas_turn);
                $this->crear_rondas($partidaId,'river',4,$cartas_river);
            
            /*                
                $this->crear_rondas($partidaId,'flop',1,$cartas_flop);
                $this->crear_rondas($partidaId,'turn',2,$cartas_turn);
                $this->crear_rondas($partidaId,'river',3,$cartas_river);    
            */

            /*
                $cartas_por_jugador=2;
                    $index=0;
                    $cartas_preflop=[];
                    
                foreach ($jugadores as $jugador ){
                $contador=0;
                    while ($contador<$cartas_por_jugador ){
                        $partida_carta=new PartidaCartas();
                        $partida_carta->carta_id=$cartas_barajadas[$index]->id;
                        $partida_carta->user_id=$jugador->user_id;
                        $partida_carta->partida_id=$jugador->partida_id;
                        $partida_carta->save();
                        $contador++;
                        array_push( $cartas_preflop,$cartas_barajadas[$index] );
                        $index++;
                    }
                }


                $cartas_usadas= array();
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$cartas_preflop);
                $this->crear_rondas($partida->id, 'preflop',1,$cartas_preflop);

                $flop=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,3);
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$flop);
                $this->crear_rondas($partida->id, 'flop',2,$flop);

                $turn=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
                $this->crear_rondas($partida->id, 'turn',3,$turn );
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$turn);

                $river=$this->get_next_cartas( $cartas_barajadas, $cartas_usadas,1);
                $cartas_usadas=$this->actualizar_cartas_usadas($cartas_usadas,$river);
                $this->crear_rondas($partida->id, 'river',4,$river );

*/


                $dato=array();
                $dato["partida"]=Partida::where('id','=',$partida->id)->first();
                $dato["jugadores"]=$jugadores;
                $dato["cartas_comunitarias_pre_flop"]=$cartas_preflop;
                $dato["cartas_usadas"]=$cartasComunitarias;
                $dato["partida_cartas"]=PartidaCartas::where('partida_id','=',$partida->id)->get();
                $dato["rondas"]=Ronda::where('partida_id','=',$partida->id)->get();

                $this->accionesRepository->guardar_accion($dato);



                DB::commit();

                //$resp = $this->emitir_evento_get_partida_mesa($partida->mesa_id);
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


    public function pausar_partida(Request $request)
    {
         $partida=Partida::where('mesa_id','=',$request->mesa_id)
             ->where(function($query) {
                 $query->where('estado_partida', '=', 'en_curso');
             })
             ->latest()->first();
          if($partida){

              $partida->estado_partida='en_pausa';
             $partida->save();
              return response()->json([
                  'status' => 'success',
                  'code'=>200,
                  'message' => '¡Partida actualizada exitosamente!',

              ], 200);
          }


        return response()->json([
            'status' => 'success',
            'code'=>200,
            'message' => '¡No se encontró la partida!',

        ], 200);


    }
    public function continuar_partida(Request $request)
    {
         $partida=Partida::where('mesa_id','=',$request->mesa_id)
             ->where(function($query) {
                 $query->where('estado_partida', '=', 'en_pausa');
             })
             ->latest()->first();
          if($partida){

              $partida->estado_partida='en_curso';
             $partida->save();
              return response()->json([
                  'status' => 'success',
                  'code'=>200,
                  'message' => '¡Partida actualizada exitosamente!',

              ], 200);
          }


        return response()->json([
            'status' => 'success',
            'code'=>200,
            'message' => '¡No se encontró la partida!',

        ], 200);


    }
    public function crear_partida(Request $request){

        try{




            $mesa=  $this->mesaRepository->get_mesa_id($request->mesa_id);
             if($mesa->total_user_dispositivos< $mesa->min_jugadores){
                 return response()->json([
                     'status' => 'error',
                     'code'=>200,
                     'message' => 'La cantidad mínima de jugadores conectados es '.$mesa->min_jugadores,
                     'data' => '',
                 ], 200);
             }
            $partida_en_curso= Partida::active()->where('mesa_id','=',$mesa->id)->where('estado_partida','=','en_espera')->first();



            if(!$partida_en_curso ){


                DB::beginTransaction();
                $dato=  Partida::max('id');
                $newid=     $dato+1;
                $partida= new Partida();
                $partida->codigo= "M".$mesa->id."P".$newid;
                $partida->mesa_id= $mesa->id;
                $partida->fecha_hora_iniciado= now();


                $partida->save();




                $this->create_jugadores_partida($partida->id,$request->mesa_id);

                //actualizar mesa
                $m_mesa=  $this->mesaRepository->first_key($request->mesa_id);
                $m_mesa->estado_mesa= 'ocupado';
                $m_mesa->update();


                $dato=array();
                $dato["partida"]=Partida::where('id','=',$partida->id)->first();
                $dato["mesa"]=$m_mesa;
                $this->accionesRepository->guardar_accion($dato);

                DB::commit();


                return response()->json([
                    'status' => 'success',
                    'code'=>200,
                    'message' => '¡Partida creada exitosamente!',
                    'data' => $partida,
                ], 200);
            }else{
                DB::rollBack();
                return response()->json([
                    'estatus'=>'error',
                    'code'=>200,
                    'error' => 'Ocurrió un error',
                    'message' => 'La Mesa tiene una partida en proceso'
                ], 200);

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

            $m_sillas= $this->sillaRepository->get_sillas_para_ubicar_user_mesa($mesa_id);

            foreach ($m_sillas as $key=> $item_s) {
                $m_user = UserDispositivo::getConectedDeviceUser($item_s->dispositivo_id);
                if($m_user){
                    $item= new JugadoresPartida();
                    $item->cantidad_ficha_jugador = 0;
                    $item->posicion_jugador_en_silla = $item_s->orden;
                    $item->is_small_blind = false;
                    $item->is_big_blind = false;
                    $item->monto_apuesta = 0;
                    $item->partida_id = $partida_id;
                    $item->user_id = $m_user->id;
                    $item->save();
                }
            }

            $this->asignar_roles($partida_id,$mesa_id);
    }
    public function asignar_roles($partida_id,$mesa_id){

        $jugadores = $this->jugadoresPartidaRepository->get_jugadores_partida($partida_id);
        $totalPartidas= $this->partidaRepository->get_partidas_activo_en_mesa($mesa_id);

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


            /*
            for ($partida = 0; $partida < $totalPartidas; $partida++) {
                if($partida == ($totalPartidas-1)){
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
                */

        }

    }
    public function limpiar_roles_asignados($partida_id,$mesa_id){
        $sillas= $this->sillaRepository->get_sillas_para_asignar_rol_mesa($mesa_id);
        foreach ($sillas as $key=> $item_s) {
                $item_s->es_asignado_rol='no';
                $item_s->update();
        }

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

            $resultado = [];
            $estadoRonda='';
            $arrar_cartas_r= $partida_ronda->rondas;
            foreach ($arrar_cartas_r as $key => $ronda) {
               // $estadoRonda= $this->actualizar_ronda($ronda->id,$ronda->estado_ronda);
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
                        $resultado[$key] = [
                            'id' => $ronda->id,
                            'nro_ronda' => $ronda->nro_ronda,
                            'nombre' => $ronda->nombre,
                           // 'estado_ronda'=>$estadoRonda->estado_ronda,
                            'monto_bote'=>$ronda->monto_bote,
                            'cartas_comunitarias'=>$comunitarias
                        ];
                    }
                }
            }
            
            $ronda_cartas_comunitarias = collect($resultado)->values();

            return response()->json([
                'status' => 'success',
                'code'=>200,
                'message' => 'El id partida es requerido.',
                'ronda' => $ronda_cartas_comunitarias,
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


    public function messageError($cod_error,$message){
        return response()->json([
            'status' => 'errors',
            'code'=>$cod_error,
            'message' => $message,
            'data' => null,
        ], $cod_error);
    }
}
