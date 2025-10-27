<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";
import TableFilter from "@/Components/TableComponent.vue";

defineProps({
  lista: Array,
  title: String,
});
const title = "Dispositivos";
const url_page = {
  index: "dispositivo.index",
  create: "dispositivo.create",
  edit: "dispositivo.edit",
  delete: "dispositivo.delete",
};

const delete_Registro = async (id) => {
  let title_sw = "¿Estas seguro que deses desvincular el dispositivo?";
  let resp = await Sweetpage_message.accion_con_confirmation(title_sw);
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
          <div><h3 class="card-title">Dispositivos</h3></div>
        </div>
      </div>

      <div class="card-body">
        <TableFilter
          ref="compTablaFiltro"
          sort-by="id"
          :ascending="false"
          :headers="[
            {
              key: 'codigo_dispositivo',
              label: 'Codigo Disp.',
            },
            {
              key: 'nombre',
              label: 'Nombre',
            },
            {
              key: 'estado_dispositivo',
              label: 'Estado Disp.',
            },
            {
              key: 'vinculado',
              label: 'Vinculado',
            },
            {
              key: 'mesa.descripcion',
              label: 'Mesa',
            },
          ]"
          fetch-url="/admin/dispositivo-paginar"
          model-key="data"
        >
          <template #cells="{ key, item, value }">
            <span v-if="key === 'vinculado'">
              <span v-if="item.vinculado">SI</span>
              <span v-else>NO</span>
            </span>
            <span v-else-if="key === 'mesa.descripcion'">
              <span v-if="item.vinculado">{{ item.mesa.descripcion }}</span>
              <span v-else><i>Ninguno</i> </span>
            </span>
             <span v-else-if="key === 'estado_dispositivo'">
              <span v-if="item.estado_dispositivo === 'ocupado'" class="bg-danger text-white p-1 fs-6 badge ">{{ item.estado_dispositivo }}</span>
              <span v-else>{{ value }} </span>
            </span>
            <span v-else>
              {{ value }}
            </span>
          </template>
          <template #actions="{ item, index }">
            <div class="text-center">
              <button
                class="btn btn-danger btn-sm"
                @click="delete_Registro(item.id)"
                title="Desvincular dispositivo"
              >
                <i class="fas fa-unlock"></i>
              </button>
            </div>
          </template>
        </TableFilter>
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
