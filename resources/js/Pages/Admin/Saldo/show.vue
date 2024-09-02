<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from '@inertiajs/vue3';
import CancelButton from '@/Components/CancelButton.vue';

   
    const props = defineProps({
        lista: Object,
    });
    const title='Transacciones';
    const url_page = {
        index:'saldo.index',
        create:'saldo.create',
        edit:'saldo.edit',
        show:'saldo.show',
        delete:'saldo.delete',
     
    }

</script>
<template>
    <AppLayout :title="title">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{title}}</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="d-flex justify-content-start">
                    <div><h3 class="card-title">Movimientos de {{title}}</h3></div>
                    
                </div>
                <div>
                    <p ><strong>Usuario :</strong> {{ props.lista.name }} </p>
                    <p ><strong>Saldo :</strong> Bs. {{ props.lista.saldo_sum_saldo }} </p>

                </div>

            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm  table-hover ">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Monto</th>
                            <th scope="col">Tipo transacción</th>
                            <th scope="col">fecha transacción</th>
                 
                        </tr>
                        </thead>
                        <tbody>

                        <tr v-for="(item, index) in lista.transacciones" :key="index">
                            <td>{{index+1}}</td>
                            <td>Bs. {{item.monto}}</td>
                            <td>{{item.tipo_transaccion}}</td>
                            <td>{{item.fecha_transaccion}}</td>
                           
                            
                        </tr>
                        </tbody>
                    </table>

                </div>
            </div>
            <div class="card-footer">
                <CancelButton  :href="route('saldo.index')">
                Volver atrás
                </CancelButton>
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
