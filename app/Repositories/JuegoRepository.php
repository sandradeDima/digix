<?php
namespace App\Repositories;


use App\Models\Cartas;

class juegoRepository extends BaseRepository
{
    public function __construct(Cartas $cartas)
    {
        parent::__construct($cartas);
    }

public function  get_ganador_juego($jugador1,$jugador2,$jugador3,$jugador4,$jugador5){
    $jugador_mayor_nivel = $jugador1;
  $ganador=0;

    for ($i = 2; $i <= 5; $i++) {

        if (${"jugador" . $i}["nivel"] < $jugador_mayor_nivel["nivel"]) {
            $jugador_mayor_nivel = ${"jugador" . $i};
            $ganador=$i;
        }
    }
 if($jugador1["nivel"]==$jugador_mayor_nivel["nivel"]){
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
public function hay_empate($jugador1,$jugador2,$jugador3,$jugador4,$jugador5){

            $lista_jugadas=$this->setear_array_con_name_jugadores($jugador1,$jugador2,$jugador3,$jugador4,$jugador5);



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
public function get_carta_mas_alta_lista_empate8($cartas){
  $dato=array();

         $dato["valor"]=$cartas["cartas"][0][0]["valor"];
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
    public function get_ganador($request)
    {

      //   return  $this->es_pareja($request["cartas_jugador3"],$request["mesa"]);


        /*
        $jugador1=$this->get_mejor_mano($request["cartas_jugador1"],$request["mesa"]);
       $jugador2=$this->get_mejor_mano($request["cartas_jugador2"],$request["mesa"]);
      $jugador3=$this->get_mejor_mano($request["cartas_jugador3"],$request["mesa"]);
       $jugador4=$this->get_mejor_mano($request["cartas_jugador4"],$request["mesa"]);
       $jugador5=$this->get_mejor_mano($request["cartas_jugador5"],$request["mesa"]);

       */
    /*   $jugador6=$this->get_mejor_mano($request["cartas_jugador6"],$request["mesa"]);
       $jugador7=$this->get_mejor_mano($request["cartas_jugador7"],$request["mesa"]);
       $jugador8=$this->get_mejor_mano($request["cartas_jugador8"],$request["mesa"]);
       $jugador9=$this->get_mejor_mano($request["cartas_jugador9"],$request["mesa"]);
       */
        $jugadores=$this->cargar_jugadores($request);



         $hay_empate_ganador=$this->hay_empate2($jugadores);



           if(!is_null( $hay_empate_ganador)){
             $ganador=$this->get_ganador_empate($hay_empate_ganador);
             return $ganador;
           }



       return $this->get_ganador_juego2($jugadores );




    }
    public function  cargar_jugadores($request){
        $jugadores=array();
         for($i=1; $i<=9; $i++){
             if(isset($request["cartas_jugador".$i])){
                 $jugador=$this->get_mejor_mano($request["cartas_jugador".$i],$request["mesa"]);
                 array_push($jugadores,$jugador);
             }
         }
       return $jugadores;
    }

    public function get_mejor_mano($cartas,$mesas){
           if(!isset($cartas)){
               return null;
           }
         $es_escalera_real=$this->es_escalera_real($cartas,$mesas);

          if($es_escalera_real["resultado"]){
              return $es_escalera_real;
          }else{
              $es_escalera_color=$this->es_escalera_color($cartas,$mesas);
                if($es_escalera_color["resultado"]){
                    return $es_escalera_color;
                }else{
                    $es_poker=$this->es_poker($cartas,$mesas);
                      if($es_poker["resultado"]){
                          return $es_poker;
                      }else{
                          $es_full_house=$this->es_full_house($cartas,$mesas);
                           if($es_full_house["resultado"]){
                               return  $es_full_house;
                           }else{
                               $es_color=$this->es_color($cartas,$mesas);
                                 if($es_color["resultado"]){
                                     return $es_color;
                                 }else{
                                     $es_escalera=$this->es_escalera($cartas,$mesas);
                                      if($es_escalera["resultado"]){
                                          return $es_escalera;
                                      }else{
                                          $es_trio=$this->es_trio($cartas,$mesas);
                                           if($es_trio["resultado"]){
                                               return $es_trio;
                                           }else{
                                               $es_doble_pareja=$this->es_doble_pareja($cartas,$mesas);
                                                if($es_doble_pareja["resultado"]){
                                                        return $es_doble_pareja;
                                                }else{
                                                    $es_pareja=$this->es_pareja($cartas,$mesas);
                                                     if($es_pareja["resultado"]){
                                                         return $es_pareja;
                                                     }else{
                                                         return $this->es_carta_mas_alta($cartas,$mesas);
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


    public function simbolo_mas_repetido_en_lista($lista){
        $simbolo_repetido="";
        $rombos=0;
        $corazon=0;
        $trebol=0;
        $espada=0;
        $mayor=0;
        foreach($lista as $item){
            if($item["simbolo"]=="rombo"){
                $rombos++;
                if($rombos>$mayor){
                    $mayor=$rombos;
                    $simbolo_repetido="rombo";
                }
            }
            if($item["simbolo"]=="corazon"){ $corazon++;

                if($corazon>$mayor){
                    $mayor=$corazon;
                    $simbolo_repetido="corazon";
                }
            }
            if($item["simbolo"]=="trebol"){ $trebol++;
                if($trebol>$mayor){
                    $mayor=$trebol;
                    $simbolo_repetido="trebol";
                }
            }
            if($item["simbolo"]=="espada"){ $espada++;
                if($espada>$mayor){
                    $mayor=$espada;
                    $simbolo_repetido="espada";
                }
            }
        }
        return $simbolo_repetido;
    }

    public function hay_tres_del_mismo_simbolo($objetos){
        $simbolo_repetido="";
        $rombos=0;
        $corazon=0;
        $trebol=0;
        $espada=0;
        $mayor=0;
        foreach($objetos as $item){
                     if($item["simbolo"]=="rombo"){
                         $rombos++;
                       if($rombos>$mayor){
                           $mayor=$rombos;
                           $simbolo_repetido="rombo";
                       }
                     }
                     if($item["simbolo"]=="corazon"){ $corazon++;

                         if($corazon>$mayor){
                             $mayor=$corazon;
                             $simbolo_repetido="corazon";
                         }
                     }
                     if($item["simbolo"]=="trebol"){ $trebol++;
                         if($trebol>$mayor){
                             $mayor=$trebol;
                             $simbolo_repetido="trebol";
                         }
                     }
                     if($item["simbolo"]=="espada"){ $espada++;
                         if($espada>$mayor){
                             $mayor=$espada;
                             $simbolo_repetido="espada";
                         }
                     }
        }
     $aux=array();
        foreach ($objetos as $item2){
             if($item2["simbolo"]==$simbolo_repetido){
                    array_push($aux,$item2);
             }
        }


        return $aux;
    }
    public function son_del_mismo_simbolo($lista){
        $simbolo="";
          if(count($lista)>0){
              $simbolo=$lista[0]["simbolo"];
          }
                 foreach ($lista as $item){
                       if($simbolo!=$item["simbolo"]){
                            return false;
                       }
                 }
    return true;
    }
    public function son_distintos_reyes($lista){
        $rey="";

        foreach ($lista as $item){
              if($rey==""){
                  $rey=$item["valor"];
              }else{
                  if($rey==$item["valor"]){
                      return false;
                  }
              }

        }
        return true;
    }
     public function existe_valor($lista,$caracter){
        foreach($lista as $item){
            if($item==$caracter){
                return $item;
            }
        }
        return null;
    }
    public function existe_valor_true_false($lista,$caracter){
        foreach($lista as $item){
            if($item==$caracter){
                return true;
            }
        }
        return false;
    }

    public function get_objeto($lista,$caracter){
              foreach($lista as $item){
                         if($item->valor==$caracter){
                             return $item;
                         }
              }
              return null;
    }
    public function  get_reyes($cartas,$mesas){
        $reyes=array('J','K','Q');
        $lista_reyes=  array();

        $simbolo_reyes="";
        foreach($cartas as $carta){
            $cartax=$this->existe_valor($reyes,$carta["valor"]);
            if(!is_null($cartax)) {
                array_push($lista_reyes, $carta);
            }
        }
        foreach($mesas as $mesa){
            $mesax=$this->existe_valor($reyes,$mesa["valor"]);
            if(!is_null($mesax)) {
                array_push($lista_reyes, $mesa);
            }
        }

       return $lista_reyes;


    }
    public function tiene_carta_a_diez($carta_reyes,$todas_cartas){
               $simbolo=$carta_reyes[0]["simbolo"];

               $encontroA=false;
               $encontro10=false;

            foreach($todas_cartas as $carta){
                 if($carta["valor"]=="A" && $carta["simbolo"]==$simbolo && !$encontroA){
                            $encontroA=true;
                 }

                if($carta["valor"]=="10" && $carta["simbolo"]==$simbolo && !$encontro10){
                    $encontro10=true;
                }
            }

            return $encontroA && $encontro10;

    }
    public function es_escalera_real($cartas,$mesa){

        $listado_completo=$this->unir_cartas($cartas,$mesa);
        $listado= $this->get_reyes( $cartas,$mesa);

         $res= $this->hay_tres_del_mismo_simbolo($listado);

         if(count($res)<3){
            $dato=array();
            $dato["resultado"]=false;
            $dato["nivel"]=1;
            return $dato;

        }

        $resultado=$this->tiene_carta_a_diez($res,$listado_completo);  // buscar si hay carta [A,10]



        $dato=array();
        $dato["resultado"]=$resultado ;
        $dato["nivel"]=1;
        $dato["cartas"]=$res;
        return $dato;


    }

    public function unir_cartas($cartas,$mesas){
                $lista=$cartas;
                    foreach($mesas as $mesa){
                        array_push($lista,$mesa);
                  }
                return $lista;
    }
    public function es_secuencial($cartas,$mesa ){



        $listado=$this->unir_cartas($cartas,$mesa);
        $res= $this->son_del_mismo_simbolo($listado);

          if(!$res){
              $dato=array();
              $dato["resultado"]=$res;
              $dato["nivel"]=2;
              return $dato;
          }
        $listado2=$this->ordenar_listado($listado);

        $valorMinimo = $listado2[0]['valor_numerico'];
        //$valorMaximo = $listado2[count($listado2) - 1]['valor_numerico'];
        $contador=0;
        $cantidad=0;
        foreach($listado2 as $item){
            if( intval($item["valor_numerico"]) == ($contador+intval($valorMinimo)) ){
                $cantidad++;

            }else{
                $valorMinimo=intval($item["valor_numerico"]);
                $cantidad=1;
                $contador=0;

            }
            $contador++;

        }
        if($cantidad>=5){
            $dato=array();
            $dato["resultado"]=true;
            $dato["nivel"]=2;
            return $dato;
        }else{
            $dato=array();
            $dato["resultado"]=false;
            $dato["nivel"]=2;
            return $dato;
        }
      //  return $listado2;


    }

    public function es_secuencial_sin_importar_el_palo($cartas,$mesa ){



        $listado=$this->unir_cartas($cartas,$mesa);

        $listado2=$this->ordenar_listado_descendente($listado);



        $cartas=array();
        for($i=0; $i<count($listado2)-1; $i++){


            if( intval($listado2[$i]["valor_numerico"])-1 == intval($listado2[$i+1]["valor_numerico"]) ){


                array_push($cartas,$listado2[$i]);

            }else{
                $cartas=  array();
            }

            if($i==count($listado2)-2){


                if( intval($listado2[$i]["valor_numerico"])+1 == intval($listado2[$i-1]["valor_numerico"])   ){

                    array_push($cartas,$listado2[$i+1]);

                }
            }



        }
      $listado1=$this->listado_top($cartas,5);



      //


          if(count($listado1)==5){
              $dato=array();
              $dato["resultado"]=true;
              $dato["nivel"]=6;
              $dato["cartas"]=$listado1;
              return $dato;
          }else{
              $dato=array();
              $dato["resultado"]=false;
              $dato["nivel"]=6;
              $dato["cartas"]=null;
              return $dato;
          }

        //  return $listado2;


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


    public function ordenar_listado($listado){
        $list=array();
          foreach ($listado as $item){
              $dato=array();
              $dato["valor"]=$item["valor"];
              $dato["simbolo"]=$item["simbolo"];
             $dato["valor_numerico"]=  $this->get_valor_simbolo($item["valor"]);

              array_push($list,$dato);
          }

        usort($list, function ($a, $b) {
            return $a['valor_numerico'] - $b['valor_numerico'];
        });


          return $list;
    }

    public function ordenar_listado_descendente($listado){
        $list=array();
        foreach ($listado as $item){
            $dato=array();
            $dato["valor"]=$item["valor"];
            $dato["simbolo"]=$item["simbolo"];
            $dato["valor_numerico"]=  $this->get_valor_simbolo($item["valor"]);

            array_push($list,$dato);
        }

        usort($list, function ($a, $b) {
            return $b['valor_numerico'] - $a['valor_numerico'];
        });


        return $list;
    }
    public function get_cartas_escalera_color($listado){
        return null;
    }
    public function eliminarObjetoPorValorNumerico($array, $valorNumerico)
    {
        $indiceEncontrado = array_search($valorNumerico, array_column($array, 'valor_numerico'));

        if ($indiceEncontrado !== false) {
            unset($array[$indiceEncontrado]);
            return array_values($array);
        } else {
            return $array;
        }
    }
    public function get_cinco_cartas_mismo_simbolo($listado){
        $listado2=$this->ordenar_listado_descendente($listado);
        $simbolo= $this->simbolo_mas_repetido_en_lista($listado2); // simbolo que mas se repite




        $cartas=array();
        for($i=0; $i<count($listado2)-1; $i++){

            if(($listado2[$i]["simbolo"]==$simbolo  && $listado2[$i+1]["simbolo"]==$simbolo )){


                if( intval($listado2[$i]["valor_numerico"])-1 == intval($listado2[$i+1]["valor_numerico"])   ){


                    array_push($cartas,$listado2[$i]);

                }
               else{
                   $cartas=array();
                }



                if($i==count($listado2)-2){


                    if( intval($listado2[$i]["valor_numerico"])+1 == intval($listado2[$i-1]["valor_numerico"])    ){

                        array_push($cartas,$listado2[$i+1]);

                    }
                }



            }




        }

        return $cartas;


    }
    public function es_escalera_color($cartas,$mesa){
        $listado=$this->unir_cartas($cartas,$mesa);
        $cartas_mismo_simbolo=$this->get_cinco_cartas_mismo_simbolo($listado);  // buscamos las cartas del mismo simbolo

         if(count($cartas_mismo_simbolo)<5){
             $dato=array();
             $dato["resultado"]=false;
             $dato["nivel"]=2;
             $dato["cartas"]=null;
             return $dato;
         }
       /* $mismo_simb=$this->son_del_mismo_simbolo($listado);
        $res=$this->es_secuencial($cartas,$mesa);
        $cartas_aux=$this->get_cartas_escalera_color($listado);
        */
        $dato=array();
        $dato["resultado"]=true;
        $dato["nivel"]=2;
        $dato["cartas"]=$cartas_mismo_simbolo;
        return $dato;
    }

    public function es_letra_j_k_q($valor){
         return (strtoupper($valor)=='K'||strtoupper($valor)=='Q'||strtoupper($valor)=='J');
    }
    public function tiene_cuatro_cartas_iguales($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $repeticiones = array();

// Contamos las repeticiones de cada valor en la clave "simbolo"
        foreach ($listado as $elemento) {

                $simbolo = $elemento["valor"];
                if (isset($repeticiones[$simbolo]) ) {
                    $repeticiones[$simbolo]++;
                } else {
                    $repeticiones[$simbolo] = 1;
                }


        }

        $carta_alta_mas_repetida=null;
$mano=array();
// Verificamos si alguna repetición es mayor o igual a 4
        foreach ($repeticiones as $valor => $cantidad) {
            if ($cantidad >= 4) {
                $dato=array();
                $dato["valor"]=$valor;
                $dato["cantidad"]=$cantidad;
                $carta_alta_mas_repetida= $dato;
                array_push($mano,$dato);
            }
        }
        if(!is_null($carta_alta_mas_repetida)){
            $carta_mas_alta=$this->carta_mas_alta_excluyento_otra_carta($listado,$carta_alta_mas_repetida["valor"]);

            $dato2=array();
            $dato2["valor"]=$carta_mas_alta;
            $dato2["cantidad"]=1;

            array_push($mano,$dato2);
            return $mano;
        }


        return null;
    }
  public function carta_mas_alta_excluyento_otra_carta($lista,$carta_escluyente){

        $carta_mayor=0;
        foreach ($lista as $item){
                 if($item["valor"]!=$carta_escluyente){
                      if( $this->get_valor_simbolo($item["valor"])>$carta_mayor){
                          $carta_mayor=$this->get_valor_simbolo($item["valor"]);
                      }
                 }
        }
        return  $this->get_carta($carta_mayor) ;

    }

    public function es_poker($cartas,$mesa){
        $res=$this->tiene_cuatro_cartas_iguales($cartas,$mesa);


          if(!is_null( $res)){

            $dato=array();
            $dato["resultado"]=  true;
            $dato["nivel"]=3;
            $dato["cartas"]=$res;
            return $dato;
        }

        $dato=array();
        $dato["resultado"]=  false;
        $dato["nivel"]=3;
        $dato["cartas"]=null;
        return $dato;
}

    public function tiene_tres_iguales($listado){




      $carta_mas_alta=$this->tiene_tres_iguales_full_house($listado);  //tambien funcoio   // tenemos varias cartas pero obtenemos las carta mas alta que sean 3

        return $carta_mas_alta;


    }
    public function tiene_tres_iguales_full_house($listado){  //funcionoa para fullhouse  trio
        $repeticiones = array();

// Contamos las repeticiones de cada valor en la clave "simbolo"
        foreach ($listado as $elemento) {
            $simbolo = $elemento["valor"];
            if (isset($repeticiones[$simbolo])) {
                $repeticiones[$simbolo]++;
            } else {
                $repeticiones[$simbolo] = 1;
            }
        }


        $carta_mas_alta=$this->carta_mas_alta_para_full_house($repeticiones);     // tenemos varias cartas pero obtenemos las carta mas alta que sean 3

        return $carta_mas_alta;


    }
    public function carta_mas_alta_para_full_house($cartas){

        /*  formato de $cartas input
          {
              "J": 4,
              "Q": 3
          }
         * */


        $mayor=0;
        $carta="";
        $cantidad_mayor=0;
        $lista= $cartas ;
        foreach ($lista as $clave => $valor) {

            $valor1=$this->get_valor_simbolo($clave);

            if($valor1>$mayor &&$valor>=3 ){
                $mayor=$valor;
                $carta=$clave;
                $cantidad_mayor=$cartas[$clave];
            }
        }
        $dato=array();
        $dato["valor"]  =$carta;
        $dato["cantidad"]  =$cantidad_mayor;

        return $dato;  // retorna 2,3.....JKQ


    }
    public function carta_mas_alta_para_poker($cartas){

  /*  formato de $cartas input
    {
        "J": 4,
        "Q": 3
    }
   * */
        $mayor=0;
        $carta="";
        $cantidad_mayor=0;
        $lista= $cartas ;
        foreach ($lista as $clave => $valor) {
            $valor=$this->get_valor_simbolo($clave);
               if($valor>$mayor){
                   $mayor=$valor;
                   $carta=$clave;
                   $cantidad_mayor=$cartas[$clave];
               }
        }
         $dato=array();
          $dato["valor"]  =$carta;
          $dato["cantidad"]  =$cantidad_mayor;

        return $dato;  // retorna 2,3.....JKQ


    }

    public function tiene_dos_iguales($listado,$valor_repetido){
        $repeticiones = array();


        foreach ($listado as $elemento) {
            if($elemento["valor"]!=$valor_repetido["valor"]){
                if(!is_null($valor_repetido)   ){
                    $simbolo = $elemento["valor"];
                    if (isset($repeticiones[$simbolo])) {
                        $repeticiones[$simbolo]++;
                    } else {
                        $repeticiones[$simbolo] = 1;
                    }
                }
            }


        }


        foreach ($repeticiones as $valor => $cantidad) {
            if ($cantidad >= 2 ) {
                $dato= array();
                $dato["valor"]=$valor;
                $dato["cantidad"]=2;
                return $dato;

            }
        }
        return null;
    }
    public function es_full_house($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res1=$this->tiene_tres_iguales_full_house($listado);

   if($res1["valor"]=="" ){
       $dato=array();
       $dato["resultado"]=  false;
       $dato["nivel"]=4;
       $dato["cartas"]=null;
       return $dato;
   }



        $res2=$this->tiene_dos_iguales($listado,$res1);


        $data=array();
        array_push($data,$res1);
        array_push($data,$res2);

         if(!is_null($res1) && !is_null($res2)){
             if($res1!=$res2){
                 $dato=array();
                 $dato["resultado"]=  true;
                 $dato["nivel"]=4;
                 $dato["cartas"]=$data;
                 return $dato;
             }
         }
        $dato=array();
        $dato["resultado"]=  false;
        $dato["nivel"]=4;
        $dato["cartas"]=null;
        return $dato;
    }
    public function get_lista_top_del_mismo_simbolo($lista,$top,$simbolo){
         $aux=array();
         $contador=0;
          foreach($lista as $item){
                if($contador<$top && $simbolo==$item["simbolo"]){
                    array_push($aux,$item);
                    $contador++;
                }
          }

         return $aux;
    }
    public function obtener_5_cartas_mas_altas($listado){
        $lista=$this->ordenar_listado_descendente($listado);
        $simbolo=$this->simbolo_mas_repetido_en_lista($lista);
        $newlista=$this->get_lista_top_del_mismo_simbolo($lista,5,$simbolo);
         if(count($newlista)<5){
             return null;
         }
         return $newlista;
    }
    public function es_color($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $listado2=$this->obtener_5_cartas_mas_altas($listado);  // y del mismo simbolo
        if(is_null($listado2)){
            $dato=array();
            $dato["resultado"]=  false;
            $dato["nivel"]=5;
            $dato["cartas"]=null;
            return $dato;
        }
        $dato=array();
        $dato["resultado"]=  true;
        $dato["nivel"]=5;
        $dato["cartas"]=$listado2;

return $dato;

    }

    public function  listado_top($lista,$top){
        $aux=array();
        $c=0;
          foreach($lista as $item){
               if($c<$top ){
                   array_push($aux,$item);
                   $c++;
               }
          }

        return $aux;
    }
    public function es_escalera($cartas,$mesas){

       $res= $this->es_secuencial_sin_importar_el_palo($cartas,$mesas);

     return $res;

    }
public function hay_dos_diferentes($listado,$valor){
        $cantidad=0;
            foreach($listado as $item){
                 if($item["valor"]!=$valor){

                        $cantidad++;
                 }
            }
            if($cantidad>=2){
                return true;
            }
            return false;
}


public function get_2_cartas_mas_altas_exclutendo_una_carta($lista,$carta_valor){
    //$carta_valor solo ingresa la letra o numero
    $listado=$this->ordenar_listado_descendente($lista);
    $aux=array();
    $contador=0;
          foreach($listado as $item){
                if($item["valor"]!=$carta_valor && $contador<2){
                    array_push($aux,$item);

                    $contador++;
                }
          }

    return $aux;

}
    public function es_trio($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res1=$this->tiene_tres_iguales($listado);  // carta mas alta

          if(intval($res1["cantidad"])<3){
              $dato=array();
              $dato["resultado"]=  false;
              $dato["nivel"]=7;
              $dato["cartas"]=null;
              return $dato;
          }
        $res2=$this->get_2_cartas_mas_altas_exclutendo_una_carta($listado,$res1["valor"]);


        $newlista=array();
         array_push($newlista, $res1 );
         array_push($newlista, $res2 );
      //  $res2=$this->hay_dos_diferentes($listado,$res1);

             $dato=array();
             $dato["resultado"]=  true;
             $dato["nivel"]=7;
             $dato["cartas"]=$newlista;
             return $dato;


    }
    public function tiene_pareja($listado){
        $objetosAgrupados = array_reduce($listado, function($agrupados, $objeto) {
            $valor = $objeto['valor'];
            $agrupados[$valor][] = $objeto;
            return $agrupados;
        }, []);


        $pares = array_filter($objetosAgrupados, function($grupo) {
            return count($grupo) == 2;
        });

        return $pares;
    }
    public function ordenar_objetos_doble_pareja($data){

   $list_valores =array();  //lista de valores altos
   $c=0;
        foreach ($data as $clave => $valor) {
                 if($c<2){


                     $dato2=array();
                    // $dato2["simbolo"]="";
                     $dato2["valor"]="".$clave;
                     $dato2["cantidad"]=2;
                     array_push($list_valores,$dato2);
                     $c++;
                 }


        }

        return $list_valores;

    }
    public function ordenar_objetos_una_pareja($data){

        $list_valores =array();  //lista de valores altos
        $c=0;
        foreach ($data as $clave => $valor) {
            if($c<2){


                $dato2=array();
                // $dato2["simbolo"]="";
                $dato2["valor"]="".$clave;
                $dato2["cantidad"]=2;
                array_push($list_valores,$dato2);
                $c++;
            }


        }

        return $list_valores;

    }
    public function es_doble_pareja($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $listado2=$this->ordenar_listado_descendente($listado);
        $res=$this->tiene_pareja($listado2);



       if(count($res)<2){
           $dato=array();
           $dato["resultado"]=  false;
           $dato["nivel"]=8;
           $dato["cartas"]=null;
           return $dato;
       }
        $letras = [
            "J" => 11,
            "Q" => 12,
            "K" => 13,
            "A" => 14,
        ];
        $grupos = [];

        $lista=array();
$newlista=$this->ordenar_objetos_doble_pareja($res);
array_push($lista,$newlista);

/*
        foreach ($res as $valor => $grupo) {
            $maximo = 0;
            foreach ($grupo as $elemento) {
                if (isset($letras[$elemento["valor"]])) {
                    $valorNumerico = $letras[$elemento["valor"]];
                } else {
                    $valorNumerico = intval($elemento["valor"]);
                }
                if ($valorNumerico > $maximo) {
                    $maximo = $valorNumerico;
                }
            }
            $grupos[$valor] = $maximo;
        }

        */


    //    $dos_valores_maximos = array_slice($cartas, 0, 2);


        $carta_mas_alta=$this->get_carta_mas_alta($listado,$newlista );



        if(!is_null($carta_mas_alta)){
            array_push($lista,$carta_mas_alta);
        }


        $dato=array();
        $dato["resultado"]=  true;
        $dato["nivel"]=8;
        $dato["cartas"]=$lista;
        return $dato;

    }
    public function get_carta_mas_alta($listado,$lista_excluyentes){

        $mayor=0;
        $valor_mayor=null;
            foreach($listado as $item){
                 if(!in_array($item["valor"], array_column($lista_excluyentes, "valor"))){
                     $valor=$this->get_valor_simbolo($item["valor"]);
                               if(intval($valor)>$mayor){
                                     $mayor=$valor;
                                     $item["unico"]=true;
                                     $valor_mayor=$item;
                               }
                 }
            }

            return $valor_mayor;
    }
    public function es_pareja($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res=$this->tiene_pareja($listado);

        if(count($res)<1){
            $dato=array();
            $dato["resultado"]=  false;
            $dato["nivel"]=9;
            $dato["cartas"]=null;
            return $dato;
        }


        $letras = [
            "J" => 11,
            "Q" => 12,
            "K" => 13,
            "A" => 14,
        ];

        $newLista=$this->ordenar_objetos_una_pareja($res);



        foreach ($res as $valor => $grupo) {
            $maximo = 0;
            foreach ($grupo as $elemento) {
                if (isset($letras[$elemento["valor"]])) {
                    $valorNumerico = $letras[$elemento["valor"]];
                } else {
                    $valorNumerico = intval($elemento["valor"]);
                }
                if ($valorNumerico > $maximo) {
                    $maximo = $valorNumerico;
                }
            }
            $grupos[$valor] = $maximo;
        }

        arsort($grupos);



         $dos_valores_maximos = array_slice($newLista, 0, 1);  //primer valor maximo




         $listax=$this->ordenar_listado_descendente($listado);

         $new_lista=$this->get_cartas_mas_altas_diferentes_top_exluyendo_carta_pareja( $listax,$dos_valores_maximos[0]["valor"], 3 );  // buscamos el top de 3 cartas mas altas q no sean repetidas

       //  $carta_mas_alta=$this->get_carta_mas_alta($listado,$dos_valores_maximos);

        $carta_par=array();
        $carta_par["valor"]=$dos_valores_maximos[0]["valor"];
        $carta_par["cantidad"]=2;


       $cartasx=array();
       array_push($cartasx, $carta_par );
       array_push($cartasx, $new_lista );


        $dato=array();
        $dato["resultado"]=  true;
        $dato["nivel"]=9;
        $dato["cartas"]=$cartasx;
        return $dato;

    }

    public function get_cartas_mas_altas_diferentes_top_exluyendo_carta_pareja($lista,$carta_excluida,$top){
       $aux=array();   $c=0;
          foreach( $lista as $item){

                   if(!$this->existe_valor_true_false($aux,$item["valor"]) && $item["valor"]!=$carta_excluida && $c<$top){
                         array_push($aux,$item);
                         $c++;
                     }

          }
          return $aux;
    }
    public function new_listado($listado){
        $top=5;
        $aux=array();
        $listado2=$this->ordenar_listado_descendente($listado);

              for($i=0; $i< ($top);  $i++){
                  array_push($aux,$listado2[$i]);
              }
        return $aux;
    }
    public function es_carta_mas_alta($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $new_listado=$this->new_listado($listado);  //obtener los 5 altos
         $dato=array();
         $dato["resultado"]=true;
         $dato["nivel"]=10;
         $dato["cartas"]=$new_listado;
         return $dato;


    }




}

?>
