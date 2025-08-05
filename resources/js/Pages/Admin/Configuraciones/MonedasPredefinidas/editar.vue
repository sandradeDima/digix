<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import { ref,reactive,computed,watch } from "vue";
import CrearEditar from "./Partials/CrearEditar.vue";

const props = defineProps({
    datos: {
        motivoRetiro: {
            type: Object,
            default: () => {},
        },
    },
  
    errors: Object,
});

const title = "Motivo Retiro";
const page = 'motivos_retiro'
const form_accion = "Editar";

const url_page = {
    listar: page+'.index',
    crear:page+'.crear',
    guardar:page+'.guardar',
    editar:page+'.editar',
    actualizar:page+'.update',
    eliminar:page+'.eliminar',
}
const breadcrumbItems = [{ name: title, link: "/" }, { name: "Editar" }];
const submit = () => {
    form.post(route(url_page.actualizar),{
        preserveState: false,
        onSuccess: () => {
            showSweetMessage(true);
        },
        onError: () => showSweetMessage(false),
    });
};
watch(props.estado, (newX) => {
    console.log('estado', newX);
})

const showSweetMessage = (estado) => {
    //alert("estado",estado)
    Sweetpage_message.mostrarMensajeAlerta(estado);
};


</script>
<template>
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
            :urlAccion="url_page.actualizar"
            :datos="props.datos"
            :form_accion="form_accion"
            :isEdit=true
            :errors="props.errors"
        >
        </CrearEditar>
    </AppLayout>
</template>

<style scoped>
</style>

