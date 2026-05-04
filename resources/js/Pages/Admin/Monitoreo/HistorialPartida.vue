<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import TableFilter from "@/Components/TableComponent.vue";
import ModalBitacora from "../Bitacora/Partials/ModalBitacora.vue";
import { ref, onMounted, watch, nextTick } from "vue";
import moment from 'moment';

const props = defineProps({
  lista: Object,
  title: String,
});


const mostrarModal = ref(false);
const compTablaFiltro = ref(null);
var datos = ref(null);
const titulo_modal = ref(null);

const title = ref(props.title ?? 'Historial de partidas');

function cargar_datos(data) {
  // console.log("json",data);
  // datos.value = JSON.parse(data.datos);
   datos.value = data.datos;

  mostrarModal.value = true;
  titulo_modal.value = data.objeto + " : " + data.accion;
}

function cancelarModal() {
  mostrarModal.value = false;
}

function validar_modal() {
  if (Object.keys(datos).length == 0 || datos == null) {
    return false;
  }

  return true;
}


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
          <div>
            <h3 class="card-title">{{ title }}</h3>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div></div>

        <TableFilter
          ref="compTablaFiltro"
          :headers="[
            {
              key: 'partida_id',
              label: 'Partida',
            },
            {
              key: 'created_at',
              label: 'Fecha',
            },
            {
              key: 'accion',
              label: 'Acción',
            },
          ]"
          fetch-url="/admin/historial-partidas-paginar"
          model-key="data"
        >
          <template #cells="{ key, item, value }">
            <span v-if="key === 'created_at'">
              {{ moment(item.created_at).format('YYYY-MM-DD HH:mm:ss')}}
            </span>
            <span v-else>
              {{ value }}
            </span>
          </template>

          <template #actions="{ item }">
            <div class="d-flex gap-2">
              <button
                class="btn btn-info btn-sm ms-1"
                @click="cargar_datos(item)"
                title="Agregar"
              >
                <i class="fas fa-eye text-white"></i>
              </button>
            </div>
          </template>
        </TableFilter>
      </div>
    </div>

    <template v-if="validar_modal()">
      <ModalBitacora
        v-model="mostrarModal"
        :title="titulo_modal"
        :data="datos"
        @close="cancelarModal"
      />
    </template>

  </AppLayout>
</template>

<style scoped>
/* Efecto de profundidad para el tapete */
.bg-gradient-to-b {
  background: radial-gradient(circle, #065f46 0%, #064e3b 100%);
}
</style>