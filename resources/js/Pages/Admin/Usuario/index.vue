<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from '@inertiajs/vue3';
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";
    defineProps({
        lista: Array,
        title: String,
    });
    const title='Jugadores';
    const url_page = {
        index:'user.index',
        create:'user.create',
        edit:'user.edit',
        delete:'user.delete',
        
    }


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
const showSweetMessage = (estado) => {
    Sweetpage_message.show_message_alert(estado);
};
   
</script>
<template>
    <AppLayout :title="title">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="d-flex justify-content-between">
                    <div><h3 class="card-title">Lista de {{title }}</h3></div>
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
                            <th scope="col">Name</th>
                            <th scope="col">Username</th>
                            <th scope="col">Email</th>
                            <th scope="col">Rol</th>
                            <th scope="col">Acción</th>
                        </tr>
                        </thead>
                        <tbody>

                        <tr v-for="(item, index) in lista.data" :key="index">
                            <td>{{index+1}}</td>
                            <td>{{item.name}}</td>
                            <td>{{item.username}}</td>
                            <td>{{item.email}}</td>
                            <td>{{item.rol}}</td>
                            <td v-if="item.rol!=='administrador'">
                                <div class="btnopciones-crud">
                                    <inertia-link
                                        :href="route(url_page.edit,item.id)"
                                        class="btn btn-info btn-sm text-black btn-opciones"
                                        as="button"
                                        type="button"
                                    >
                                        <i class="fas fa-edit"></i>
                                    </inertia-link>
                                    <button class="btn btn-danger btn-sm" @click="delete_Registro(item.id)"><i class="fas fa-trash-alt"></i></button>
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
