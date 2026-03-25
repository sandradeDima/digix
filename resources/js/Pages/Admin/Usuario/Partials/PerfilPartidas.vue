<script setup>
import { computed, ref } from "vue";
import moment from "moment";
import TableFilter from "@/Components/TableComponent.vue";
import ModalBitacora from "@/Pages/Admin/Bitacora/Partials/ModalBitacora.vue";

const props = defineProps({
  partidas: {
    type: [Object, Array],
    default: () => ({
      data: [],
      current_page: 1,
      last_page: 1,
      total: 0,
      links: [],
    }),
  },
  usuarioId: {
    type: [Number, String, null],
    default: null,
  },
});

const compTablaFiltro = ref(null);
const mostrarModal = ref(false);
const partidaSeleccionada = ref(null);
const title = "Partidas";

const partidasIniciales = computed(() => {
  if (Array.isArray(props.partidas)) {
    return props.partidas;
  }

  return props.partidas?.data ?? [];
});

const fetchUrl = computed(() => {
  if (!props.usuarioId) {
    return "";
  }

  return `/admin/user-partidas-paginar/${props.usuarioId}`;
});

const tituloModal = computed(() => {
  if (!partidaSeleccionada.value) {
    return "Detalle de partida";
  }

  return `Partida ${partidaSeleccionada.value.partida?.id ?? ""}`;
});

function abrirDetalle(item) {
  partidaSeleccionada.value = item;
  mostrarModal.value = true;
}

function cancelarModal() {
  mostrarModal.value = false;
}

function validarModal() {
  return partidaSeleccionada.value !== null;
}

function formatMonto(monto) {
  return new Intl.NumberFormat("es-BO", {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(Number(monto ?? 0));
}

function estadoBadgeClass(estado) {
  switch ((estado ?? "").toLowerCase()) {
    case "activa":
      return "badge bg-success text-dark";
    case "pausada":
      return "badge bg-warning text-dark";
    case "finalizada":
      return "badge bg-secondary";
    case "esperando_inicio":
    case "en_espera":
      return "badge bg-info text-dark";
    default:
      return "badge bg-light text-dark border";
  }
}
</script>

<template>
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
      <div v-if="!usuarioId" class="text-muted">
        Selecciona un usuario para ver sus partidas.
      </div>

      <TableFilter
        v-else
        ref="compTablaFiltro"
        :headers="[
          {
            key: 'mesa:id',
            label: 'ID',
          },
          {
            key: 'mesa:mesa_id',
            label: 'Mesa',
          },
          {
            key: 'mesa:modalidad',
            label: 'Modalidad',
          },
          {
            key: 'mesa:small_blind',
            label: 'Small Blind',
          },
          {
            key: 'mesa:big_blind',
            label: 'Big Blind',
          },
          {
            key: 'partida:ronda_actual',
            label: 'Ronda Actual',
          },
          {
            key: 'mesa:estado_mesa',
            label: 'Estado Mesa',
          },
          {
            key: 'mesa:bote_total',
            label: 'Bote Total',
          },
          {
            key: 'mesa:tiempo_turno',
            label: 'Tiempo Turno',
          },
        ]"
        :fetch-url="fetchUrl"
        model-key="data"
        :data-prop="partidasIniciales"
      >
        <template #cells="{ key, item, value }">
          <span v-if="key === 'mesa:estado_mesa'">
            <span :class="estadoBadgeClass(item.mesa?.estado_mesa)">
              {{ item.mesa?.estado_mesa ?? "" }}
            </span>
          </span>
          <span v-else-if="key === 'mesa:bote_total'">
            {{ formatMonto(item.mesa?.bote_total ?? 0) }}
          </span>
          <span v-else-if="key === 'partida:fecha_hora_iniciado'">
            {{ moment(item.partida?.fecha_hora_iniciado).format("YYYY-MM-DD HH:mm:ss") }}
          </span>
          <span v-else>
            {{ value }}
          </span>
        </template>

        <template #actions="{ item }">
          <div class="d-flex gap-2">
            <button
              class="btn btn-info btn-sm ms-1"
              @click="abrirDetalle(item)"
              title="Ver detalle"
            >
              <i class="fas fa-eye text-white"></i>
            </button>
          </div>
        </template>
      </TableFilter>
    </div>
  </div>

  <template v-if="validarModal()">
    <ModalBitacora
      v-model="mostrarModal"
      :title="tituloModal"
      :data="partidaSeleccionada"
      @close="cancelarModal"
    />
  </template>
</template>

<style scoped>
.card .table {
  margin-bottom: 2px !important;
}
</style>
