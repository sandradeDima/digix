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

public function  setear_array_con_name_jugadores($jugador1,$jugador2,$jugador3,$jugador4,$jugador5){
    $item=$jugador1;
    $item["jugador"]=1;


    $item2=$jugador2;
    $item2["jugador"]=2;



    $item3=$jugador3;
    $item3["jugador"]=3;


    $item4=$jugador4;
    $item4["jugador"]=4;


    $item5=$jugador5;
    $item5["jugador"]=5;

  return array($item,$item2,$item3,$item4,$item5);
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
    public function get_ganador($request)
    {

       $jugador1=$this->get_mejor_mano($request["cartas_jugador1"],$request["mesa"]);
       $jugador2=$this->get_mejor_mano($request["cartas_jugador2"],$request["mesa"]);
       $jugador3=$this->get_mejor_mano($request["cartas_jugador3"],$request["mesa"]);
       $jugador4=$this->get_mejor_mano($request["cartas_jugador4"],$request["mesa"]);
       $jugador5=$this->get_mejor_mano($request["cartas_jugador5"],$request["mesa"]);

         $hay_empate_ganador=$this->hay_empate($jugador1,$jugador2,$jugador3,$jugador4,$jugador5);
      
           if(!is_null( $hay_empate_ganador)){
               return $hay_empate_ganador;
           }
       return $this->get_ganador_juego($jugador1,$jugador2,$jugador3,$jugador4,$jugador5);




    }

    public function get_mejor_mano($cartas,$mesas){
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

        $listado2=$this->ordenar_listado($listado);

        $valorMinimo = $listado2[0]['valor_numerico'];
        $valorMaximo = $listado2[count($listado2) - 1]['valor_numerico'];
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
              $dato["nivel"]=6;
              return $dato;
          }else{
              $dato=array();
              $dato["resultado"]=false;
              $dato["nivel"]=6;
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
    public function es_escalera_color($cartas,$mesa){
        $listado=$this->unir_cartas($cartas,$mesa);

        $mismo_simb=$this->son_del_mismo_simbolo($listado);
        $res=$this->es_secuencial($cartas,$mesa);

        $dato=array();
        $dato["resultado"]=$mismo_simb && $res;
        $dato["nivel"]=2;
        return $dato;
    }

    public function tiene_cuatro_cartas_iguales($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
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

// Verificamos si alguna repetición es mayor o igual a 4
        foreach ($repeticiones as $valor => $cantidad) {
            if ($cantidad >= 4) {
               return true;
            }
        }
        return false;
    }
    public function es_poker($cartas,$mesa){
        $res=$this->tiene_cuatro_cartas_iguales($cartas,$mesa);


        $dato=array();
        $dato["resultado"]=  $res;
        $dato["nivel"]=3;
        return $dato;
    }


    public function tiene_tres_iguales($listado){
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

// Verificamos si alguna repetición es mayor o igual a 4
        foreach ($repeticiones as $valor => $cantidad) {
            if ($cantidad >= 3 ) {
                return $valor;
            }
        }
        return null;
    }

    public function tiene_dos_iguales($listado,$valor_repetido){
        $repeticiones = array();


        foreach ($listado as $elemento) {
            if($elemento["valor"]!=$valor_repetido){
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
                return $valor;
            }
        }
        return null;
    }
    public function es_full_house($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res1=$this->tiene_tres_iguales($listado);

        $res2=$this->tiene_dos_iguales($listado,$res1);

         if(!is_null($res1) && !is_null($res2)){
             if($res1!=$res2){
                 $dato=array();
                 $dato["resultado"]=  true;
                 $dato["nivel"]=4;
                 return $dato;
             }
         }
        $dato=array();
        $dato["resultado"]=  false;
        $dato["nivel"]=4;
        return $dato;
    }
    public function es_color($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $mismo_simb=$this->son_del_mismo_simbolo($listado);
        $dato=array();
        $dato["resultado"]=  $mismo_simb;
        $dato["nivel"]=5;
        $dato["cartas"]=null;

        return $dato;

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
    public function es_trio($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res1=$this->tiene_tres_iguales($listado);
         if(is_null($res1)){
             $dato=array();
             $dato["resultado"]=  false;
             $dato["nivel"]=7;
             return $dato;
         }
        $res2=$this->hay_dos_diferentes($listado,$res1);
         if($res2 && !is_null($res1)){
             $dato=array();
             $dato["resultado"]=  true;
             $dato["nivel"]=7;
             return $dato;
         }
        $dato=array();
        $dato["resultado"]=  false;
        $dato["nivel"]=7;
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
    public function es_doble_pareja($cartas,$mesas){
        $listado=$this->unir_cartas($cartas,$mesas);
        $res=$this->tiene_pareja($listado);

       if(count($res)<2){
           $dato=array();
           $dato["resultado"]=  false;
           $dato["nivel"]=8;
           return $dato;
       }
        $letras = [
            "J" => 11,
            "Q" => 12,
            "K" => 13,
            "A" => 14,
        ];
        $grupos = [];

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

        $dos_valores_maximos = array_slice($cartas, 0, 2);
   $carta_mas_alta=$this->get_carta_mas_alta($listado,$dos_valores_maximos);
        if(!is_null($carta_mas_alta)){
            array_push($dos_valores_maximos,$carta_mas_alta);
        }


        $dato=array();
        $dato["resultado"]=  true;
        $dato["nivel"]=8;
        $dato["cartas"]=$dos_valores_maximos;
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
        $grupos = [];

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


        $dos_valores_maximos = array_slice($cartas, 0, 1);  //primer valor maximo
        $carta_mas_alta=$this->get_carta_mas_alta($listado,$dos_valores_maximos);


        if(!is_null($carta_mas_alta)){
            array_push($dos_valores_maximos,$carta_mas_alta);
        }


        $dato=array();
        $dato["resultado"]=  true;
        $dato["nivel"]=9;
        $dato["cartas"]=$dos_valores_maximos;
        return $dato;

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
        return $new_listado;

    }




}

?>
