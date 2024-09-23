<script setup>

import { onMounted } from 'vue'
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from '@inertiajs/vue3';
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";


    defineProps({
        lista: Array,
        title: String,
    });
    const title='Mesas';
    const url_page = {
        index:'mesa.index',
        create:'mesa.create',
        edit:'mesa.edit',
        delete:'mesa.delete',
        dispositivos:'mesa.dispositivos',
        sillas:'mesa.sillas',
        crear_partida:'mesa.crear_partida',
        finalizar_grupo:'mesa.finalizar_grupo',
        controlar_juego:'mesa.controlar_juego'
    }
     var mesa_selec=null;


   const delete_Registro = async (id)=>{
    let resp =  await Sweetpage_message.delete_register_confirmation();
    if(resp){
        router.post(route(url_page.delete), {
            id: id,
        }, {
            preserveState: false,
            onSuccess: () => showSweetMessage(true),
            onError: () => showSweetMessage(false),
        });
    }
  }
  const finalizar_grupo = async (id)=>{
    let title_sw= 'Estas seguro que quieres finalizar grupos jugados'
    let resp =  await Sweetpage_message.accion_con_confirmation(title_sw);
    if(resp){
        router.post(route(url_page.finalizar_grupo), {
            id: id,
        }, {
            preserveState: false,
            onSuccess: () => showSweetMessage(true),
            onError: () => showSweetMessage(false),
        });
    }
  }


function  mostrar_mensaje(titulo,texto){

    Swal.fire({
        title: titulo,
        text: texto,
        icon: "info"
    });
}
 function  show_pregunta (mesa){
        console.log("mesa ", mesa);
     Swal.fire({
         title: "¿Está seguro de crear la partida?",
         text: "",
         icon: "question",
         showCancelButton: true,
         confirmButtonColor: "#3085d6",
         cancelButtonColor: "#d33",
         confirmButtonText: "Si"
     }).then((result) => {
         if (result.isConfirmed) {
             this.mesa_selec=mesa;
             this.action_post_create();
         }
     });
 }
 function  show_pregunta_iniciar_partida (mesa){

     Swal.fire({
         title: "¿Está seguro de iniciar la partida?",
         text: "",
         icon: "question",
         showCancelButton: true,
         confirmButtonColor: "#3085d6",
         cancelButtonColor: "#d33",
         confirmButtonText: "Si"
     }).then((result) => {
         if (result.isConfirmed) {

             console.log("mesa ",mesa);
             this.mesa_selec=mesa;
             this.action_post_inciar_partida();
         }
     });
 }
 function  show_pregunta_pausar_partida(mesa){

     Swal.fire({
         title: "¿Está seguro de pausar la partida?",
         text: "",
         icon: "question",
         showCancelButton: true,
         confirmButtonColor: "#3085d6",
         cancelButtonColor: "#d33",
         confirmButtonText: "Si"
     }).then((result) => {
         if (result.isConfirmed) {
             this.mesa_selec=mesa;
             this.action_post_pausar_partida();
         }
     });
 }

 function  show_pregunta_continuar_partida(mesa){

     Swal.fire({
         title: "¿Está seguro de continuar la partida?",
         text: "",
         icon: "question",
         showCancelButton: true,
         confirmButtonColor: "#3085d6",
         cancelButtonColor: "#d33",
         confirmButtonText: "Si"
     }).then((result) => {
         if (result.isConfirmed) {
             this.mesa_selec=mesa;
             this.action_post_continuar_partida();
         }
     });
 }



 function validar_respuesta(data){
         if(data.code===200 && data.status==='success'){
             return true;
         }
         return false;

 }
function delay(ms) {
    return new Promise(resolve => setTimeout(resolve, ms));
}
async function action_post_create(){
    let data={
        mesa_id:this.mesa_selec.id,

    };

    let resp= await axios.post("/admin/create_partida",data,null);
    console.log("respuesta ",resp);

    if(   this.validar_respuesta(resp.data)){

        await this.mostrar_mensaje('Partida',resp.data.message);
        await  this.delay(2000);


        router.get(route('mesa.index'));
        this.mesa_selec=null;
    }else{
        this.mostrar_mensaje('Partida',resp.data.message);
    }

}

async function action_post_inciar_partida(){
    let data={
        mesa_id:this.mesa_selec.id,

    };

    let resp= await axios.post("/admin/iniciar_partida",data,null);
    console.log("respuesta ",resp);

    if(   this.validar_respuesta(resp.data)){

        await this.mostrar_mensaje('Partida',resp.data.message);
        await  this.delay(2000);


        router.get(route('mesa.index'));
        this.mesa_selec=null;
    }else{
        this.mostrar_mensaje('Partida',resp.data.message);
    }

}

async function action_post_pausar_partida(){
    let data={
        mesa_id:this.mesa_selec.id,

    };

    let resp= await axios.post("/admin/pausar_partida",data,null);
    console.log("respuesta ",resp);

    if(   this.validar_respuesta(resp.data)){

        await this.mostrar_mensaje('Partida',resp.data.message);
        await  this.delay(2000);


        router.get(route('mesa.index'));
        this.mesa_selec=null;
    }else{
        this.mostrar_mensaje('Partida',resp.data.message);
    }

}

async function action_post_continuar_partida(){
    let data={
        mesa_id:this.mesa_selec.id,

    };

    let resp= await axios.post("/admin/continuar_partida",data,null);
    console.log("respuesta ",resp);

    if(   this.validar_respuesta(resp.data)){

        await this.mostrar_mensaje('Partida',resp.data.message);
        await  this.delay(2000);


        router.get(route('mesa.index'));
        this.mesa_selec=null;
    }else{
        this.mostrar_mensaje('Partida',resp.data.message);
    }

}
const validar_crear_partida=(mesa)=>{
   if( mesa.total_user_dispositivos_conectados>= mesa.min_jugadores  && mesa.partidas_en_espera===0 && mesa.partidas_en_curso===0 && mesa.partidas_en_pausa===0 ){
       return true;
   }
   return false;
}
const validar_iniciar_partida=(mesa)=>{
    console.log("m",mesa);
    if( mesa.cant_silla_ocupado >= mesa.min_jugadores  && mesa.partidas_en_espera===1  ){
        return true;
    }
   return false;
}

const validar_pausar_partida=(mesa)=>{
    if( mesa.total_user_dispositivos_conectados>= mesa.min_jugadores && mesa.partidas_en_curso===1 ){
        return true;
    }
   return false;
}

const validar_continuar_partida=(mesa)=>{
    if( mesa.total_user_dispositivos_conectados>= mesa.min_jugadores && mesa.partidas_en_pausa===1 ){
        return true;
    }
   return false;
}
const showSweetMessage = (estado) => {
    Sweetpage_message.show_message_alert(estado);
};

   function get_estado(item){
        if(item.partidas_en_espera>0){
            return "En espera";
        }
       if(item.partidas_en_curso>0){
           return "En curso";
       }
       if(item.partidas_en_pausa>0){
           return "En pausa";
       }
   }
   function validate_partida(item){
        if(item.partidas_en_espera>0 || item.partidas_en_curso>0 || item.partidas_en_pausa>0){
            return true;
        }
       return false;
   }
onMounted(() => {
    console.log('Componente montado y listo ',  );
});
</script>
<template>
    <AppLayout :title="title">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="d-flex justify-content-between">
                    <div><h3 class="card-title">Lista de Mesas</h3></div>
                    <div>
                        <inertia-link
                        :href="route(url_page.create)"
                        class="btn btn-primary btn-sm float-right"
                        type="button"
                        >Crear Nuevo
                        </inertia-link>
                    </div>
                </div>

            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm  table-hover ">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <!-- <th scope="col">Código</th> -->
                            <th scope="col">Descripción</th>
                            <th scope="col">Max. Jug.</th>
                            <!-- <th scope="col">Min. Apuesta</th> -->
                            <th scope="col">Cant. Disp.</th>
                            <th scope="col">Disp. contectado</th>
                            <th scope="col">Estado Mesa</th>
                            <th scope="col">Estado Partida</th>
                            <th scope="col">Acción</th>
                        </tr>
                        </thead>
                        <tbody>

                        <tr v-for="(item, index) in lista.data" :key="index">
                            <td>{{index+1}}</td>
                            <!-- <td>{{item.codigo}}</td> -->
                            <td>{{item.descripcion}}</td>
                            <td>{{item.max_jugadores}}</td>
                            <!-- <td>{{item.min_apuesta}}</td> -->
                            <td>
                                <span class="badge bg-info text-dark fs-5" v-if="item.total_user_dispositivos>=1">{{item.total_user_dispositivos}}</span>
                                <span class="badge  text-dark fs-5" style="background:gray" v-else>{{item.total_user_dispositivos}}</span>
                            </td>
                            <td>

                                <span class="badge text-dark fs-5" style="background:green" v-if="item.total_user_dispositivos_conectados>=1">{{item.total_user_dispositivos_conectados}}</span>
                                <span class="badge  text-dark fs-5" style="background:gray" v-else>{{item.total_user_dispositivos_conectados}}</span>

                            </td>
                            <td>
                               <strong class="fw-bold"> {{item.estado_mesa}}</strong>
                            </td>
                            <td>
                                <span class="badge  text-dark fs-5" style="background:gray" >{{ get_estado(item)}}</span>
                            </td>
                            <td>
                                <div class="btnopciones-crud">
                                  <inertia-link
                                        :href="route(url_page.edit,item.slug)"
                                        class="btn btn-info btn-sm text-black"
                                        as="button"
                                        type="button"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </inertia-link>
                                    <button class="btn btn-danger btn-sm mx-1" @click="delete_Registro(item.id)"><i class="fas fa-trash-alt"></i></button>
                                    <inertia-link
                                        :href="route(url_page.dispositivos,item.slug)"
                                        class="btn btn-secondary btn-sm"
                                        as="button"
                                        type="button"
                                    >
                                        Dispositivos
                                    </inertia-link>
                                    <inertia-link
                                        :href="route(url_page.sillas,item.slug)"
                                        class="btn btn-secondary btn-sm ms-1"
                                        as="button"
                                        type="button"
                                    >
                                        Sillas
                                    </inertia-link>
                                    <!-- <button
                                              v-if="validar_crear_partida(item)"
                                        class="btn btn-info btn-sm ms-1"
                                        as="button"
                                        type="button"
                                        @click="show_pregunta(item)"
                                    >
                                        Crear Partida
                                    </button> -->
                                    <!-- <button
                                        v-if="validar_iniciar_partida(item)"
                                        class="btn btn-info btn-sm ms-1"
                                        as="button"
                                        type="button"
                                        @click="show_pregunta_iniciar_partida(item)"
                                    >
                                        Iniciar Partida
                                    </button>

                                    <button
                                        v-if="validar_pausar_partida(item)"
                                        class="btn btn-info btn-sm ms-1"
                                        as="button"
                                        type="button"
                                        @click="show_pregunta_pausar_partida(item)"
                                    >
                                        Pausar Partida
                                    </button>

                                    <button
                                        v-if="validar_continuar_partida(item)"
                                        class="btn btn-info btn-sm ms-1"
                                        as="button"
                                        type="button"
                                        @click="show_pregunta_continuar_partida(item)"
                                    >
                                        Continuar Partida
                                    </button> -->
                                    <inertia-link v-if="validate_partida(item)"
                                        :href="route(url_page.controlar_juego,item.slug)"
                                        class="btn btn-info btn-sm ms-1"
                                        as="button"
                                        type="button"
                                    >
                                        Controlar Juego
                                    </inertia-link>
                                    <button
                                        v-if="(item.estado_juego_participados >= 1 )"
                                        class="btn btn-primary btn-sm ms-1"
                                        as="button"
                                        type="button"
                                        @click="finalizar_grupo(item.id)"
                                    >
                                        Finalizar juegos
                                    </button>

                               

                                </div>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                    <Pagination class="d-flex justify-content-center my-5" :links="lista.links" />
                </div>
            </div>
        </div>
    </AppLayout>

</template>

<style scoped>
.btnopciones-crud{
    display:flex;
    justify-content: left;
}
.btn-opciones{
    margin:1px;
}
 .card .table {
    margin-bottom: 2px !important;
}
</style>
