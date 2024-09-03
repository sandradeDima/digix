<?php
namespace App\Repositories;


use App\Models\Cartas;

class juegoRepository extends BaseRepository
{
    public function __construct(Cartas $cartas)
    {
        parent::__construct($cartas);
    }



    public function  get_ganador_juego2($jugadores){
        $jugador_mayor_nivel = $jugadores[0];
        $ganador=0;

        for ($i = 2; $i <= count($jugadores); $i++) {

            if (${"jugador" . $i}["nivel"] < $jugador_mayor_nivel["nivel"]) {
                $jugador_mayor_nivel = ${"jugador" . $i};
                $ganador=$i;
            }
        }
        for($j=0; $j<count($jugadores); $j++){
              if($jugadores[$j]["nivel"]==$jugador_mayor_nivel["nivel"]){
                      return "jugador :".$j." es el ganador";
              }
        }
      /*  if($jugador1["nivel"]==$jugador_mayor_nivel["nivel"]){
            return "jugador 1 es el ganador";
        }

        if($jugador2["nivel"]==$jugador_mayor_nivel["nivel"]){
            return "jugador 2 es el ganador";
        }
        if($jugador3["nivel"]==$jugador_mayor_nivel["nivel"]){
            return "jugador 3 es el ganador";
        }

        if($jugador4["nivel"]==$jugador_mayor_nivel["nivel"]){
            return "jugador 4 es el ganador";
        }
        if($jugador5["nivel"]==$jugador_mayor_nivel["nivel"]){
            return "jugador 5 es el ganador";
        }
        */

    }
public function  setear_array_con_name_jugadores($jugador1,$jugador2,$jugador3,$jugador4,$jugador5){
        $lista=array();
          if(!is_null($jugador1)){
              $item=$jugador1;
              $item["jugador"]=1;
              array_push($lista,$item);
          }

    if(!is_null($jugador2)){
        $item2=$jugador2;
        $item2["jugador"]=2;
        array_push($lista,$item2);
    }


    if(!is_null($jugador3)){

        $item3=$jugador3;
        $item3["jugador"]=3;
        array_push($lista,$item3);
    }

    if(!is_null($jugador4)){

        $item4=$jugador4;
        $item4["jugador"]=4;
        array_push($lista,$item4);
    }

    if(!is_null($jugador5)){
        $item5=$jugador5;
        $item5["jugador"]=5;
        array_push($lista,$item5);
    }


  return $lista;
}
public function  setear_array_con_name_jugadores2($jugadores){
        $lista=array();
         for($i=0; $i<count($jugadores);   $i++ ){
             $item=$jugadores[$i];
             $item["jugador"]=($i+1);
             array_push($lista,$item);
        }



  return $lista;
}

    public function hay_empate2($jugadores){

        $lista_jugadas=$this->setear_array_con_name_jugadores2($jugadores);



        usort($lista_jugadas, function ($a, $b) {
            return $a['nivel'] - $b['nivel'];
        });
        $nivel_ganador=0;
        $ganadores=array();
        if( count($lista_jugadas)>0){
            $nivel_ganador=$lista_jugadas[0]["nivel"];
            foreach($lista_jugadas as $item){
                if($item["nivel"]==$nivel_ganador){
                    array_push($ganadores,$item);
                }
            }

        }
        if(count($ganadores)>1){
            return $ganadores;
        }
        return null;

    }
public function get_nivel_mas_alto($jugadas){
        $nivel=11; // hay menos de 11 niveles
        foreach ($jugadas as $item){
              if($item["resultado"]==true &&  $item["nivel"]<$nivel){
                  $nivel=$item["nivel"];
              }
        }
        return $nivel;
}
public function get_carta_mas_alta_lista($cartas){
  $dato=array();

         $dato["valor"]=$cartas["cartas"][0]["valor"];
         $dato["jugador"]=$cartas["jugador"] ;
         return $dato;
}

public function get_ganador_del_empate_nivel2($jugadores){

        $jugador_ganador=0;
        $mayor=0;
        $carta_alta=null;
            foreach ($jugadores as $jugador){
                  $carta_mas_alta=$this->get_carta_mas_alta_lista($jugador );


                  $valor=$this->get_valor_simbolo($carta_mas_alta["valor"]);

                   if($valor>$mayor){
                       $mayor=$valor;
                       $carta_alta=$carta_mas_alta["valor"];
                       $jugador_ganador=$carta_mas_alta["jugador"];
                   }

            }

            return $jugador_ganador;
}

public function get_jugadores_nivel($jugadores,$nivel){
        $aux=array();
            foreach ($jugadores as $item){
                 if($item["nivel"]==$nivel){
                     array_push($aux,$item);
                 }
            }

        return $aux;
}

public  function  get_ganador_del_empate_nivel3($jugadores){
    $jugador_ganador=0;
    $mayor=0;
    $carta_alta=null;
    foreach ($jugadores as $jugador){
        $carta_mas_alta=$this->get_carta_mas_alta_lista($jugador );
     //   return $carta_mas_alta;

        $valor=$this->get_valor_simbolo($carta_mas_alta["valor"]);

        if($valor>$mayor){
            $mayor=$valor;
            $carta_alta=$carta_mas_alta["valor"];
            $jugador_ganador=$carta_mas_alta["jugador"];
        }

    }

    return $jugador_ganador;
}
public  function  get_ganador_del_empate_nivel4($jugadores){
    $jugador_ganador=0;
    $mayor=0;
    $carta_alta=null;
    foreach ($jugadores as $jugador){
        $carta_mas_alta=$this->get_carta_mas_alta_lista($jugador );
     //   return $carta_mas_alta;

        $valor=$this->get_valor_simbolo($carta_mas_alta["valor"]);

        if($valor>$mayor){
            $mayor=$valor;
            $carta_alta=$carta_mas_alta["valor"];
            $jugador_ganador=$carta_mas_alta["jugador"];
        }

    }

    return $jugador_ganador;
}
public function get_cartas_jugador($cartas){

        $aux=array();
                foreach($cartas[0] as $carta){

                    array_push($aux,$carta["valor"]);
                }
         array_push($aux,$cartas[1]["valor"]);
        return $aux;
}
    public function get_cartas_jugador2($cartas){

        $aux=array();
        array_push($aux,$cartas[0]["valor"]);
        foreach($cartas[1] as $carta){

            array_push($aux,$carta["valor"]);
        }



        return $aux;
    }
public  function get_nuevo_formato($lista){


        $aux=array();
            foreach($lista as $item){
                $dato=array();
                $dato["jugador"]=$item["jugador"];
                $dato["cartas"]=$this->get_cartas_jugador($item["cartas"]);
                array_push($aux,$dato);
            }
        return $aux;
}
    public  function get_nuevo_formato2($lista){
        $aux=array();
        foreach($lista as $item){
            $dato=array();
            $dato["jugador"]=$item["jugador"];
            $dato["cartas"]=$this->get_cartas_jugador2($item["cartas"]);
            array_push($aux,$dato);
        }
        return $aux;
    }
function get_ganador_nivel8($lista){
        $mayor=0;
        $cantidad_mayor=0;
        //obtenemos el mayor del primer par
        $jugador_ganador=null;
        foreach($lista as $item){
            $valor=$this->get_valor_simbolo($item["cartas"][0]);
            if($valor>$mayor){
                         $mayor=$valor;
                $jugador_ganador=$item["jugador"];
                     }

        }
        $index=0;

    foreach($lista as $item){
        $valor=$this->get_valor_simbolo($item["cartas"][0]);
        if($valor==$mayor){
            $cantidad_mayor++;

        }

    }


    if($cantidad_mayor>1){
        //analizamos la 2da carta
        $index++;// hay empate en la 1era carta o par
         $jugador_ganador=null;
        $mayor2=0;
        foreach($lista as $item){
            $valor=$this->get_valor_simbolo($item["cartas"][$index]);

            if($valor>$mayor2 && $valor!=$mayor){
                $mayor2=$valor;
                $jugador_ganador=$item["jugador"];

            }
        }


        $cantidad_mayor2=0;

        foreach($lista as $item){
            $valor=$this->get_valor_simbolo($item["cartas"][$index]);

            if($valor==$mayor2  && $valor!=$mayor){
                $cantidad_mayor2++;

            }

        }


        if($cantidad_mayor2>1){
            $index++;// hay empate en la 1era carta o par

            $mayor3=0;
            $jugador_ganador="";
            foreach($lista as $item){
                $valor=$this->get_valor_simbolo($item["cartas"][$index]);

                if($valor>$mayor3 && $valor!=$mayor2 && $valor!=$mayor){
                    $mayor3=$valor;

                }
            }


            $cantidad_mayor4=0;

            foreach($lista as $item){
                $valor=$this->get_valor_simbolo($item["cartas"][$index]);

                if($valor==$mayor3 && $valor!=$mayor2 && $valor!=$mayor){
                    $cantidad_mayor4++;             }

            }
             if($cantidad_mayor4>1){
                 return null;
             }else{
                 return $jugador_ganador;
             }
        }else{
            return $jugador_ganador;
        }


    }else{
        return $jugador_ganador;
    }




}
public  function  get_ganador_del_empate_nivel8($jugadores){



        $lista=$this->get_nuevo_formato($jugadores);
        $ganador=$this->get_ganador_nivel8($lista);

      if($ganador==null){
          return "empate";
      }
return $ganador;


}


public function get_ganador_del_empate_nivel9($listado){

    $lista=$this->get_nuevo_formato2($listado);

    $ganador=$this->get_ganador_nivel8($lista);

    if($ganador==null){
        return "empate";
    }

    return $ganador;

}
public function get_ganador_nivel10($jugadas){
        $mayor=0;
        $jugador_ganador=null;
        $encontro=false;
        $index=0;
        //para verificar si no hay cartas del mismo valor otros jugadores
        for($i=0; ($i<5 && $encontro==false); $i++){
            $cantidad_mayor=0;
            for($j=0; $j<count($jugadas); $j++){
//return $jugadas[$j]["cartas"][$i]["valor"];
                $valor=$this->get_valor_simbolo($jugadas[$j]["cartas"][$i]["valor"]);

                if($valor>$mayor){
                    $mayor=$valor;
                    $jugador_ganador=$jugadas[$j]["jugador"];

                }
            }


            for($k=0; $k<count($jugadas); $k++){
                $valor=$this->get_valor_simbolo($jugadas[$k]["cartas"][$i]["valor"]);
                if($valor==$mayor){
                    $cantidad_mayor++;
                }
            }
            if($cantidad_mayor==1){
                $encontro=true;
                return $jugador_ganador;
            }

        }
  return null;
}
public function get_ganador_del_empate_nivel10($listado){

    $ganador=$this->get_ganador_nivel10($listado);

      if(!is_null($ganador)){
          return "jugador ".$ganador;
      }else{
          return "empate";
      }







}
    public function get_ganador_empate($jugadores){
        $nivel_alto=$this->get_nivel_mas_alto($jugadores);

        $ganador="";
        $listado=$this->get_jugadores_nivel($jugadores,$nivel_alto);

          if($nivel_alto==2){
              $ganador =$this->get_ganador_del_empate_nivel2($listado);
          }
        if($nivel_alto==3){
         $ganador =$this->get_ganador_del_empate_nivel3($listado);
        }
        if($nivel_alto==4||$nivel_alto==5||$nivel_alto==6||$nivel_alto==7){
            $ganador =$this->get_ganador_del_empate_nivel4($listado);
        }
        if($nivel_alto==8){
            $ganador =$this->get_ganador_del_empate_nivel8($listado);
        }
        if($nivel_alto==9){
            $ganador =$this->get_ganador_del_empate_nivel9($listado);
        }
        if($nivel_alto==10){
            $ganador =$this->get_ganador_del_empate_nivel10($listado);
        }

          return  $ganador;


    }
    function obtenerGanadorDoblePareja($jugadas) {
        // Asignar valores numéricos a las cartas J, Q, K, A para facilitar la comparación
        $valores = [
            '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6,
            '7' => 7, '8' => 8, '9' => 9, '10' => 10,
            'J' => 11, 'Q' => 12, 'K' => 13, 'A' => 14
        ];

        // Procesar cada jugada
        foreach ($jugadas as &$jugada) {
            $cartas = $jugada['cartas'];

            // Ordena las cartas por valor descendente
            usort($cartas, function($a, $b) use ($valores) {
                return $valores[$b['valor']] <=> $valores[$a['valor']];
            });

            // Agrupa las cartas por valor
            $grupos = [];
            foreach ($cartas as $carta) {
                $valor = $valores[$carta['valor']];
                if (!isset($grupos[$valor])) {
                    $grupos[$valor] = [];
                }
                $grupos[$valor][] = $carta;
            }

            // Extrae las dos parejas y el kicker
            $parejas = [];
            $kicker = null;
            foreach ($grupos as $valor => $cartasGrupo) {
                if (count($cartasGrupo) >= 2) {
                    $parejas[] = $valor;
                } else {
                    $kicker = $valor;
                }
            }

            // Ordena las parejas de mayor a menor
            rsort($parejas);

            // Guardar los valores clave para el desempate en la jugada
            $jugada['parejaAlta'] = $parejas[0];
            $jugada['parejaBaja'] = $parejas[1];
            $jugada['kicker'] = $kicker;
        }

        // Ordenar las jugadas para determinar la ganadora
        usort($jugadas, function($a, $b) {
            // Compara la pareja más alta
            if ($a['parejaAlta'] !== $b['parejaAlta']) {
                return $b['parejaAlta'] <=> $a['parejaAlta'];
            }
            // Compara la segunda pareja
            if ($a['parejaBaja'] !== $b['parejaBaja']) {
                return $b['parejaBaja'] <=> $a['parejaBaja'];
            }
            // Compara el kicker
            return $b['kicker'] <=> $a['kicker'];
        });

        // Retorna solo la jugada ganadora
        return $jugadas[0];
    }
    public function get_ganador($request)
    {

        $jugadores=$this->cargar_jugadores($request);
         // return $jugadores;
       $listado_jugadas=  $this->listaNivelMasBajo($jugadores);
       if(count($listado_jugadas)==1){
           return $listado_jugadas[0];
       }


        if($listado_jugadas[0]["nivel"]==8){
            return $this->obtenerGanadorDoblePareja($listado_jugadas);
        }

        return $listado_jugadas;
        return "buscar des empate";

/*
         $hay_empate_ganador=$this->hay_empate2($jugadores);

         return $hay_empate_ganador;


           if(!is_null( $hay_empate_ganador)){
             $ganador=$this->get_ganador_empate($hay_empate_ganador);
             return $ganador;
           }



       return $this->get_ganador_juego2($jugadores );

*/


    }
    public function  cargar_jugadores($request){
        $jugadores=array();

        foreach ($request as $clave => $grupoDeCartas) {
              if($clave!="mesa"){
                  $jugador=$this->get_mejor_mano($request[$clave],$request["mesa"],intval($clave));
                  array_push($jugadores,$jugador);
              }

        }

       return $jugadores;
    }
    function obtenerNivelMasBajo($datos) {
        $nivelMasBajo = min(array_column($datos, 'nivel'));
        foreach ($datos as $item) {
            if ($item['nivel'] === $nivelMasBajo) {
                return $item;
            }
        }
        return null;
    }
 function listaNivelMasBajo($datos) {
       $lista= array();
        $nivelMasBajo = min(array_column($datos, 'nivel'));
        foreach ($datos as $item) {
            if ($item['nivel'] === $nivelMasBajo) {
                array_push($lista, $item);
             //   return $item;
            }
        }
        return $lista;
    }

    function obtenerObjetosConNivelMasBajo($array) {
        // Encuentra el nivel más bajo
        $nivelMasBajo = min(array_column($array, 'nivel'));

        // Filtra todos los objetos que tienen el nivel más bajo
        $objetosNivelMasBajo = array_filter($array, function($objeto) use ($nivelMasBajo) {
            return $objeto['nivel'] == $nivelMasBajo;
        });

        return $objetosNivelMasBajo;
    }
    public function get_mejor_mano($cartas,$mesas,$user_id){
           if(!isset($cartas)){
               return null;
           }
         $es_escalera_real=$this->es_escalera_real($cartas,$mesas,$user_id);


          if($es_escalera_real["resultado"]){
              return $es_escalera_real;
          }else{
              $es_escalera_color=$this->es_escalera_color($cartas,$mesas,$user_id);
                if($es_escalera_color["resultado"]){
                    return $es_escalera_color;
                }else{
                    $es_poker=$this->es_poker($cartas,$mesas,$user_id);
                      if($es_poker["resultado"]){
                          return $es_poker;
                      }else{
                          $es_full_house=$this->es_full_house($cartas,$mesas,$user_id);
                           if($es_full_house["resultado"]){
                               return  $es_full_house;
                           }else{
                               $es_color=$this->es_color($cartas,$mesas,$user_id);
                                 if($es_color["resultado"]){
                                     return $es_color;
                                 }else{
                                     $es_escalera=$this->es_escalera($cartas,$mesas,$user_id);
                                      if($es_escalera["resultado"]){
                                          return $es_escalera;
                                      }else{
                                          $es_trio=$this->es_trio($cartas,$mesas,$user_id);
                                           if($es_trio["resultado"]){
                                               return $es_trio;
                                           }else{
                                               $es_doble_pareja=$this->es_doble_pareja($cartas,$mesas,$user_id);
                                                if($es_doble_pareja["resultado"]){
                                                        return $es_doble_pareja;
                                                }else{
                                                    $es_pareja=$this->es_pareja($cartas,$mesas,$user_id);
                                                     if($es_pareja["resultado"]){
                                                         return $es_pareja;
                                                     }else{
                                                         return $this->es_carta_mas_alta($cartas,$mesas,$user_id);
                                                     }
                                                }
                                           }
                                      }
                                 }
                           }
                      }
                }
          }
    }







    public function es_escalera_real($cartas,$mesa,$user_id){

        $listado_completo=$this->unir_cartas($cartas,$mesa);
        $respuesta= $this->esEscaleraReal($listado_completo);
        $dato=array();

         if(!is_null($respuesta)){
             $dato["resultado"]=true ;
         }else{
             $dato["resultado"]=false;
         }

        $dato["nivel"]=1;
        $dato["cartas"]=$respuesta;
        $dato["user_id"]=$user_id;
        $dato["mano"]="Escalera Real";
        return $dato;





    }
    public function unir_cartas($cartas,$mesas){
                $lista=$cartas;
                    foreach($mesas as $mesa){
                        array_push($lista,$mesa);
                  }
                return $lista;
    }

    public function get_valor_simbolo($valor){
        $objetos = array();

        $objetos[] = (object) array("valor" => 2, "texto" => "2");
        $objetos[] = (object) array("valor" => 3, "texto" => "3");
        $objetos[] = (object) array("valor" => 4, "texto" => "4");
        $objetos[] = (object) array("valor" => 5, "texto" => "5");
        $objetos[] = (object) array("valor" => 6, "texto" => "6");
        $objetos[] = (object) array("valor" => 7, "texto" => "7");
        $objetos[] = (object) array("valor" => 8, "texto" => "8");
        $objetos[] = (object) array("valor" => 9, "texto" => "9");
        $objetos[] = (object) array("valor" => 10, "texto" => "10");
        $objetos[] = (object) array("valor" => 11, "texto" => "J");
        $objetos[] = (object) array("valor" => 12, "texto" => "Q");
        $objetos[] = (object) array("valor" => 13, "texto" => "K");
        $objetos[] = (object) array("valor" => 14, "texto" => "A");


      foreach($objetos as $item){
            if($valor==$item->texto){
                return "".$item->valor;
            }
      }
            return null;
    }

    public function get_carta($valor){
        $objetos = array();

        $objetos[] = (object) array("valor" => 2, "texto" => "2");
        $objetos[] = (object) array("valor" => 3, "texto" => "3");
        $objetos[] = (object) array("valor" => 4, "texto" => "4");
        $objetos[] = (object) array("valor" => 5, "texto" => "5");
        $objetos[] = (object) array("valor" => 6, "texto" => "6");
        $objetos[] = (object) array("valor" => 7, "texto" => "7");
        $objetos[] = (object) array("valor" => 8, "texto" => "8");
        $objetos[] = (object) array("valor" => 9, "texto" => "9");
        $objetos[] = (object) array("valor" => 10, "texto" => "10");
        $objetos[] = (object) array("valor" => 11, "texto" => "J");
        $objetos[] = (object) array("valor" => 12, "texto" => "Q");
        $objetos[] = (object) array("valor" => 13, "texto" => "K");
        $objetos[] = (object) array("valor" => 14, "texto" => "A");


        foreach($objetos as $item){
            if($valor==$item->valor){

                return "".$item->texto;
            }
        }
        return null;
    }




    public function es_escalera_color($cartas,$mesa,$user_id){
        $listado=$this->unir_cartas($cartas,$mesa);
        $respuest=$this->esEscaleraDeColor($listado);
        $resp=$this->tieneElementoEnArray($respuest,$cartas);

        $dato=array();
        if(!is_null($respuest) &&  $resp){
                 $dato["resultado"]=true;
                 $dato["cartas"]=$respuest;
        }else{
            $dato["resultado"]=false;
            $dato["cartas"]=null;
        }
        $dato["nivel"]=2;
        $dato["user_id"]=$user_id;
        $dato["mano"]="Escalera color";
        return $dato;






    }




    public function es_poker($cartas,$mesa,$user_id){
        $listado=$this->unir_cartas($cartas,$mesa);
        $res=$this->esPoker($listado);
        $dato=array();
          if(!is_null( $res)){
              $dato["resultado"]=  true;
          }else{
              $dato["resultado"]=  false;
          }


        $dato["nivel"]=3;
        $dato["user_id"]=$user_id;
        $dato["cartas"]=$res;
        $dato["mano"]="Poker";
        return $dato;


}





    public function es_full_house($cartas,$mesas,$user_id){
        $listado=$this->unir_cartas($cartas,$mesas);
        $resp= $this->esFullHouse($listado);

        $dato=array();
           if( !is_null($resp) ){

               $dato["resultado"]= true;
           }else{
               $dato["resultado"]= false;
           }

        $dato["nivel"]=4;
        $dato["user_id"]=$user_id;
        $dato["cartas"]=$resp;
        $dato["mano"]="Full House";
        return $dato;


    }


    public function es_color($cartas,$mesas,$user_id){
        $listado=$this->unir_cartas($cartas,$mesas);
        $respuesta=$this->esColor($listado);  // y del mismo simbolo
        $dato=array();
        if(!is_null($respuesta)){
            $dato["resultado"]=  true;
        }else{
            $dato["resultado"]=  false;
        }
        $dato["nivel"]=5;
        $dato["user_id"]=$user_id;
        $dato["cartas"]=$respuesta;
        $dato["mano"]="Color";

return $dato;

    }



    public function es_escalera($cartas,$mesas,$user_id){
            $cartas=$this->unir_cartas($cartas,$mesas);

           $respuesta= $this->esEscalera2($cartas);

        $dato=array();
        if(!is_null($respuesta)){
            $dato["resultado"]=  true;
        }else{
            $dato["resultado"]=  false;
        }
        $dato["nivel"]=6;
        $dato["user_id"]=$user_id;
        $dato["cartas"]=$respuesta;
        $dato["mano"]="Escalera";
        return $dato;

    }


    public function es_trio($cartas,$mesas,$user_id){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res=$this->esTrio($listado);  // carta mas alta
        $dato=array();
         if( !is_null($res) ){
             $dato["resultado"]=  true;
         }else{
             $dato["resultado"]=  false;
         }


             $dato["nivel"]=7;
             $dato["user_id"]=$user_id;
             $dato["cartas"]=$res;
             $dato["mano"]="Trio";
             return $dato;


    }

    public function es_doble_pareja($cartas,$mesas,$user_id){
        $listado=$this->unir_cartas($cartas,$mesas);
        $listado2=$this->esDoblePareja($listado);

        $dato=array();
         if(!is_null($listado2 )){
             $dato["resultado"]=  true;
         }else{
             $dato["resultado"]=  false;
         }

        $dato["nivel"]=8;
        $dato["cartas"]=$listado2;
        $dato["user_id"]=$user_id;
        $dato["mano"]="Doble Pareja";
        return $dato;

    }

    public function es_pareja($cartas,$mesas,$user_id){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res=$this->validarPareja($listado);
        $dato=array();
        if(!is_null($res)){
            $dato["resultado"]=  true;
        }else{
            $dato["resultado"]=  false;
        }


        $dato["nivel"]=9;
        $dato["user_id"]=$user_id;
        $dato["cartas"]=$res;
        $dato["mano"]="Pareja";
        return $dato;




    }



    public function es_carta_mas_alta($cartas,$mesas,$user_id){
        $new_listado=$this->encontrarCartaMasAlta($cartas,$mesas);  //obtener los 5 altos}

        $dato=array();

        if( !is_null($new_listado)){
              $dato["resultado"]=true;
          }else{
              $dato["resultado"]=false;
          }

         $dato["nivel"]=10;
         $dato["user_id"]=$user_id;
         $dato["cartas"]=$new_listado;
         $dato["mano"]="Carta Más Alta";
         return $dato;


    }

    /*funciones*/

    function tieneElementoEnArray($cartas_ganadoras, $jugador) {
          if(! is_null( $cartas_ganadoras) ){
              foreach ($jugador as $cartaJugador) {
                  foreach ($cartas_ganadoras as $cartaM) {
                      if ($cartaJugador['palo'] === $cartaM['palo'] && $cartaJugador['valor'] === $cartaM['valor']) {
                          return true; // Al menos un elemento coincide
                      }
                  }
              }
          }

        return false; // Ningún elemento coincide
    }

    function valorToNumero($valor) {
        $orden = ['2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6, '7' => 7, '8' => 8, '9' => 9, '10' => 10,
            'J' => 11, 'Q' => 12, 'K' => 13, 'A' => 14];
        return $orden[$valor];
    }
    function encontrarCartaMasAlta($cartasJugador, $cartasMesa) {
        $cartas = array_merge($cartasJugador, $cartasMesa);
        // contamos la frecuencia de cada valor de carta
        $valores = array();
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($valores[$valor])) {
                $valores[$valor] = array();
            }
            $valores[$valor][] = $carta;
        }

        //    posibles manos
        $pares = [];
        $trios = [];
        $fullHouse = null;
        $kickers = [];

        foreach ($valores as $grupoCartas) {
            if (count($grupoCartas) == 4) {

                if ($fullHouse === null && !empty($trios)) {
                    $fullHouse = array_merge(array_slice($trios[0], 0, 3), array_slice($grupoCartas, 0, 2));
                } else {
                    $kickers = array_merge($kickers, $grupoCartas);
                }
            } elseif (count($grupoCartas) == 3) {
                $trios[] = $grupoCartas; // Trio
            } elseif (count($grupoCartas) == 2) {
                $pares[] = $grupoCartas; // Pareja
            } else {
                $kickers = array_merge($kickers, $grupoCartas); // cartas individuales
            }
        }

        // combinar las mejores cartas
        $manoFinal = [];

        if ($fullHouse !== null) {
            $manoFinal = $fullHouse;
        } elseif (!empty($trios)) {
            $manoFinal = array_merge(array_slice($trios[0], 0, 3), array_slice($kickers, 0, 2));
        } elseif (count($pares) >= 2) {
            $manoFinal = array_merge(array_slice($pares[0], 0, 2), array_slice($pares[1], 0, 2), array_slice($kickers, 0, 1));
        } elseif (count($pares) == 1) {
            $manoFinal = array_merge(array_slice($pares[0], 0, 2), array_slice($kickers, 0, 3));
        } else {
            $manoFinal = array_slice($kickers, 0, 5);
        }

        // nos asegurarse de que al menos una carta del jugador esté en la mano final
        $contieneCartaJugador = false;
        foreach ($cartasJugador as $cartaJugador) {
            if (in_array($cartaJugador, $manoFinal)) {
                $contieneCartaJugador = true;
                break;
            }
        }

        if (!$contieneCartaJugador) {

            $manoFinal[4] = $cartasJugador[0];
        }

        return $manoFinal;

    }
    function validarPareja($cartas) {

        $valores = array();
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($valores[$valor])) {
                $valores[$valor] = array();
            }
            $valores[$valor][] = $carta;
        }

        //  las parejas y las cartas restantes
        $pareja = null;
        $cartasRestantes = [];
        foreach ($valores as $valor => $cartas) {
            if (count($cartas) >= 2) {
                $pareja = array_slice($cartas, 0, 2);
            } else {
                $cartasRestantes = array_merge($cartasRestantes, $cartas);
            }
        }


        if ($pareja !== null && count($cartasRestantes) >= 3) {
            // Selecciona las tres cartas restantes
            $cartasRestantes = array_slice($cartasRestantes, 0, 3);


            $resultado = array_merge($pareja, $cartasRestantes);

            return   $resultado;
        }


        return null;
    }
    function esDoblePareja($cartas) {

        $valores = array();
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($valores[$valor])) {
                $valores[$valor] = array();
            }
            $valores[$valor][] = $carta;
        }


        $pares = [];
        $kickers = [];
        foreach ($valores as $valor => $cartas) {
            if (count($cartas) >= 2) {
                $pares[] = array_slice($cartas, 0, 2); // Tomar solo dos cartas para cada par
            } elseif (count($cartas) == 1) {
                $kickers[] = $cartas[0];
            }
        }


        if (count($pares) >= 2 && !empty($kickers)) {

            $primerPar = array_shift($pares);
            $segundoPar = array_shift($pares);


            $kicker = array_shift($kickers);


            $resultado = array_merge($primerPar, $segundoPar, [$kicker]);

            return $resultado ;
        }


        return null;
    }
    function esTrio($cartas) {

        $contadorValores = [];
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($contadorValores[$valor])) {
                $contadorValores[$valor] = [];
            }
            $contadorValores[$valor][] = $carta;
        }


        $trio = null;
        foreach ($contadorValores as $valor => $cartasDelMismoValor) {
            if (count($cartasDelMismoValor) === 3) {
                if ($trio === null || $valor > array_keys($trio)[0]) {
                    $trio = [$valor => $cartasDelMismoValor];
                }
            }
        }

        if ($trio !== null) {
            //   las dos cartas más altas que no forman parte del trio
            $otrasCartas = [];
            foreach ($cartas as $carta) {
                if (!isset($trio[$carta['valor']])) {
                    $otrasCartas[] = $carta;
                }
            }

            usort($otrasCartas, function($a, $b) {
                return $b['valor'] <=> $a['valor'];
            });

            // retorna el trio más las dos cartas adicionales
            return array_merge($trio[array_keys($trio)[0]], array_slice($otrasCartas, 0, 2));
        }

        return null;
    }
    function esEscalera($cartas) {
        try{

            $valoresMapa = [
                'A' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5,
                '6' => 6, '7' => 7, '8' => 8, '9' => 9, '10' => 10,
                'J' => 11, 'Q' => 12, 'K' => 13
            ];


            $valores = [];
            foreach ($cartas as $carta) {
                $valores[] = $valoresMapa[$carta['valor']];
            }
            sort($valores);

            // Eliminar duplicados
            $valores = array_unique($valores);



            for ($i = 0; $i <= count($valores) - 5; $i++) {
                $esEscalera = true;
                for ($j = 0; $j < 4; $j++) {
                    if ($valores[$i + $j] + 1 !== $valores[$i + $j + 1]) {
                        $esEscalera = false;
                        break;
                    }
                }
                if ($esEscalera) {

                    return array_slice($cartas, $i, 5);
                }
            }


            if (in_array(1, $valores) && in_array(10, $valores) && in_array(11, $valores) && in_array(12, $valores) && in_array(13, $valores)) {
                return array_filter($cartas, function($carta) use ($valoresMapa) {
                    return in_array($valoresMapa[$carta['valor']], [1, 10, 11, 12, 13]);
                });
            }

            return null;
        }catch (\Exception $e ){
            return $e->getMessage();
        }

    }
    function esEscalera2($cartas) {

        $valoresMap = [
            'A' => 14, 'K' => 13, 'Q' => 12, 'J' => 11,
            '10' => 10, '9' => 9, '8' => 8, '7' => 7,
            '6' => 6, '5' => 5, '4' => 4, '3' => 3,
            '2' => 2, '1' => 14 // A se puede considerar como 1 o 14
        ];


        $valores = array_map(function($carta) use ($valoresMap) {
            return $valoresMap[$carta['valor']];
        }, $cartas);


        $valores = array_unique($valores);
        sort($valores);


        if (in_array(14, $valores)) {
            $valores[] = 1;
        }


        for ($i = 0; $i <= count($valores) - 5; $i++) {
            if ($valores[$i] + 1 == $valores[$i + 1] &&
                $valores[$i] + 2 == $valores[$i + 2] &&
                $valores[$i] + 3 == $valores[$i + 3] &&
                $valores[$i] + 4 == $valores[$i + 4]) {


                return [
                    ['valor' => $valores[$i], 'palo' => null],
                    ['valor' => $valores[$i + 1], 'palo' => null],
                    ['valor' => $valores[$i + 2], 'palo' => null],
                    ['valor' => $valores[$i + 3], 'palo' => null],
                    ['valor' => $valores[$i + 4], 'palo' => null]
                ];
            }
        }


        return null;
    }
    function esColor($cartas) {

        $contadorPalos = [];
        foreach ($cartas as $carta) {
            $palo = $carta['palo'];
            if (!isset($contadorPalos[$palo])) {
                $contadorPalos[$palo] = [];
            }
            $contadorPalos[$palo][] = $carta;
        }


        foreach ($contadorPalos as $palo => $cartasDelMismoPalo) {
            if (count($cartasDelMismoPalo) >= 5) {

                return array_slice($cartasDelMismoPalo, 0, 5);
            }
        }

        return null;
    }
    function esFullHouse($cartas) {

        $contadorValores = [];
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($contadorValores[$valor])) {
                $contadorValores[$valor] = [];
            }
            $contadorValores[$valor][] = $carta;
        }

        $trio = null;
        $par = null;


        foreach ($contadorValores as $valor => $cartasConMismoValor) {
            if (count($cartasConMismoValor) === 3) {
                $trio = $cartasConMismoValor;
            } elseif (count($cartasConMismoValor) === 2) {
                $par = $cartasConMismoValor;
            }
        }


        if ($trio && $par) {
            return array_merge($trio, $par);
        }

        return null;
    }
    function esPoker($cartas) {

        $contadorValores = [];
        foreach ($cartas as $carta) {
            $valor = $carta['valor'];
            if (!isset($contadorValores[$valor])) {
                $contadorValores[$valor] = [];
            }
            $contadorValores[$valor][] = $carta;
        }


        foreach ($contadorValores as $valor => $cartasConMismoValor) {
            if (count($cartasConMismoValor) === 4) {

                foreach ($cartas as $carta) {
                    if ($carta['valor'] !== $valor) {

                        return array_merge($cartasConMismoValor, [$carta]);
                    }
                }
            }
        }

        return null;
    }
    function esEscaleraReal($cartas) {

        $escaleraReal = ['10', 'J', 'Q', 'K', 'A'];


        $palos = [];
        foreach ($cartas as $carta) {
            $palos[$carta['palo']][] = $carta['valor'];
        }


        foreach ($palos as $cartasPalo) {

            usort($cartasPalo, function($a, $b) use ($escaleraReal) {
                return array_search($a, $escaleraReal) - array_search($b, $escaleraReal);
            });


            if (array_slice($cartasPalo, 0, 5) == $escaleraReal) {

                return array_map(function($valor) use ($cartas) {
                    foreach ($cartas as $carta) {
                        if ($carta['valor'] == $valor) {
                            return $carta;
                        }
                    }
                }, $escaleraReal);
            }
        }

        return null;
    }
    function esEscaleraDeColor($cartas) {
        $cartasPorPalo = [];
        foreach ($cartas as $carta) {
            $cartasPorPalo[$carta['palo']][] = $carta;
        }

        $valoresNumericos = [
            'A' => 14, 'K' => 13, 'Q' => 12, 'J' => 11,
            '10' => 10, '9' => 9, '8' => 8, '7' => 7,
            '6' => 6, '5' => 5, '4' => 4, '3' => 3, '2' => 2
        ];


        $mayorEscalera = null;

        foreach ($cartasPorPalo as $palo => $cartasDelMismoPalo) {
            if (count($cartasDelMismoPalo) < 5) {
                continue;
            }


            usort($cartasDelMismoPalo, function($a, $b) use ($valoresNumericos) {
                return $valoresNumericos[$b['valor']] - $valoresNumericos[$a['valor']];
            });


            for ($i = 0; $i <= count($cartasDelMismoPalo) - 5; $i++) {
                $esEscalera = true;
                for ($j = 0; $j < 4; $j++) {
                    if ($valoresNumericos[$cartasDelMismoPalo[$i + $j]['valor']] - 1 !== $valoresNumericos[$cartasDelMismoPalo[$i + $j + 1]['valor']]) {
                        $esEscalera = false;
                        break;
                    }
                }
                if ($esEscalera) {
                    $escaleraActual = array_slice($cartasDelMismoPalo, $i, 5);
                    // Si no es una escalera real, actualizar la mayor escalera
                    if (!$mayorEscalera || $valoresNumericos[$escaleraActual[0]['valor']] > $valoresNumericos[$mayorEscalera[0]['valor']]) {
                        $mayorEscalera = $escaleraActual;
                    }
                }
            }
        }

        return $mayorEscalera;
    }


}

?>
