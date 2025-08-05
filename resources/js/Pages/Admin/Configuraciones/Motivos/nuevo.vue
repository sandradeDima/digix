 <script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import {Head, router, Link, useForm} from "@inertiajs/vue3";
import {ref, reactive, computed, watch} from "vue";
import CrearEditar from "./Partials/CrearEditar.vue";

const props = defineProps({
  datos: {
        motivoRetiro: {
            type: Object,
            default: () => {},
        }
    },
    errors: Object,
});

const title = "Motivos crear";
const page = 'motivos_retiro';
const form_accion = "Crear";

const url_page = {
    listar: page + '.index',
    crear: page + '.crear',
    guardar: page + '.store',
   /* editar: page + '.editar',
    eliminar: page + '.eliminar',
    */
}
const breadcrumbItems = [{name: title, link: "/"}, {name: "Crear"}];
const submit = () => {
    form.post(route(url_page.guardar), {
        preserveState: false,
        onSuccess: () => {
            showSweetMessage(true);
        },
        onError: () => showSweetMessage(false),
    });
};
/*watch(props.estado, (newX) => {
    console.log('estado', newX);
})*/

const showSweetMessage = (estado) => {
    //alert("estado",estado)
    Sweetpage_message.mostrarMensajeAlerta(estado);
};


</script>
<template>
  <div>
      <AppLayout :title="title">
        <template #tituloPagina>
            <template v-for="(item, index) in breadcrumbItems" :key="index">
                <span v-if="item.link">
                    <a class="breadcrumb-link">&nbsp; {{ item.name }}</a>&nbsp;&nbsp;/
                </span>
                <span v-else class="breadcrumb-link active">&nbsp;&nbsp;{{ item.name }}</span>
            </template>
        </template>

   <CrearEditar
            :urlAccion="url_page.guardar"
            :datos="props.datos"
            :form_accion="form_accion"
            :errors="props.errors"
        >
        </CrearEditar> 
    </AppLayout>
  </div>
    
</template>

<style scoped>
</style>

