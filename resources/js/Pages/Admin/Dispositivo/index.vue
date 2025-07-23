<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from '@inertiajs/vue3';
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";

 
    defineProps({
        lista: Array,
        title: String,
    });
    const title='Dispositivos';
    const url_page = {
        index:'dispositivo.index',
        create:'dispositivo.create',
        edit:'dispositivo.edit',
        delete:'dispositivo.delete',
     
    }

   const delete_Registro = async (id)=>{
    let title_sw= '¿Estas seguro que deses desvincular el dispositivo?';
    let resp =  await Sweetpage_message.accion_con_confirmation(title_sw);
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
const showSweetMessage = (estado) => {
    Sweetpage_message.show_message_alert(estado);
};
   
</script>
<template>
    <AppLayout :title="title">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{title}}</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="d-flex justify-content-between">
                    <div><h3 class="card-title">Lista de dispositivos</h3></div>
                    <!-- <div>
                        <inertia-link
                        :href="route(url_page.create)"
                        class="btn btn-primary btn-sm float-right"
                        type="button"
                        >Crear Nuevo
                        </inertia-link>
                    </div> -->
                </div>

            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm  table-hover ">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Codigo Disp.</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Estado Disp.</th>
                            <th scope="col">Viculado</th>
                            <th scope="col">Mesa</th>
                            <th scope="col">Acción</th>
                        </tr>
                        </thead>
                        <tbody>

                        <tr v-for="(item, index) in lista.data" :key="index">
                            <td>{{index+1}}</td>
                            <td>{{item.codigo_dispositivo}}</td>
                            <td>{{item.nombre}}</td>
                            <td>{{item.estado_dispositivo}}</td>
                            <td>
                               <span v-if="item.vinculado">SI</span>
                               <span v-else>NO</span>
                            </td>
                            <td>
                                <span v-if="item.vinculado">{{item.mesa.descripcion}}</span>
                                <span v-else><i>Ninguno</i> </span>
                                
                            </td>
                            <td>
                                <div class="btnopciones-crud">
                                  <!-- <inertia-link
                                        :href="route(url_page.edit,item.slug)"
                                        class="btn btn-info btn-sm text-black btn-opciones"
                                        as="button"
                                        type="button"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </inertia-link> -->
                                    <button class="btn btn-danger btn-sm" @click="delete_Registro(item.id)">Desvincular</button> 
                                    <!-- <inertia-link  v-if="item.vinculado"
                                            method="post"
                                            :href="route('dispositivo.desvincular',{'id':item.id})"
                                            as="button"
                                            type="button"
                                            class="btn btn-secondary btn-sm text-black btn-opciones"
                                        >
                                           Desvincular
                                    </inertia-link> -->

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
