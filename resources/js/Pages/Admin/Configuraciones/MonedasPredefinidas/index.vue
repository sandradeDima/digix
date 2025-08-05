<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import fichasMontos from "@/Components/FichasMonto.vue";
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted } from "vue";
const props = defineProps({
  motivos: Array,
  title: String,
  monedas_ingreso: Array,
  monedas_retiro: Array,
});
const title = "Configuracion Cajero";
const url_page = {
  index: "motivos_retiro.index",
  create: "motivos_retiro.create",
  edit: "motivos_retiro.edit",
  delete: "motivos_retiro.delete",
};

const delete_Registro = async (id) => {
  let resp = await Sweetpage_message.delete_register_confirmation();
  if (resp) {
    router.post(
      route(url_page.delete),
      {
        id: id,
      },
      {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
      }
    );
  }
};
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
      <div
        class="card-header bg-default pl-1 pb-0 text-white"
        style="
          background: #1f2937;
          background: linear-gradient(
            90deg,
            rgba(31, 41, 55, 1) 0%,
            rgba(0, 0, 0, 0.57) 100%
          );
        "
      >
        <div class="d-flex justify-content-between">
          <div><h3 class="card-title">Fichas</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div class="fichas">
          <fichasMontos
            titulo="Configuración de Montos para Agregar"
            :monedas="props.monedas_ingreso"
            :monedas_opuestas="props.monedas_retiro"
            tipo="ingreso"
          >
          </fichasMontos>
          <fichasMontos
            titulo="Configuración de Montos para Retirar"
            :monedas="props.monedas_retiro"
            :monedas_opuestas="props.monedas_ingreso"
            tipo="retiro"
          >
          </fichasMontos>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.btnopciones-crud {
  display: flex;
  justify-content: left;
}
.btn-opciones {
  margin: 1px;
}
.card .table {
  margin-bottom: 2px !important;
}
</style>
