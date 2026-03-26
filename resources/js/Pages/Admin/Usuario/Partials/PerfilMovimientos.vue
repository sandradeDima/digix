<script setup>
import { computed, ref } from "vue";
import TableFilter from "@/Components/TableComponent.vue";
import moment from "moment";

const props = defineProps({
  movimientos: {
    type: Array,
    default: () => [],
  },
  usuarioId: {
    type: [Number, String, null],
    default: null,
  },
});

const compTablaFiltro = ref(null);
const title = "Movimientos";

const fetchUrl = computed(() => {
  if (!props.usuarioId) {
    return "";
  }

  return `/admin/user-movimientos-paginar/${props.usuarioId}`;
});
</script>

<template>
  <div class="card">
    <!--- <div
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
    </div> --->

    <div class="card-body">
      <div v-if="!usuarioId" class="text-muted">
        Selecciona un usuario para ver sus movimientos.
      </div>

      <TableFilter
        v-else
        ref="compTablaFiltro"
        :headers="[
          {
            key: 'id',
            label: 'ID',
          },
          {
            key: 'fecha_transaccion',
            label: 'Fecha',
          },
          {
            key: 'tipo_transaccion',
            label: 'Tipo',
          },
          {
            key: 'monto',
            label: 'Monto',
          },
          {
            key: 'estado',
            label: 'Estado',
          },
          {
            key: 'registrado_por_id',
            label: 'Registrado por',
          },
          {
            key: 'user_id',
            label: 'Usuario',
          },
        ]"
        :fetch-url="fetchUrl"
        model-key="data"
        :data-prop="movimientos"
      >
        <template #cells="{ key, item, value }">
          <span v-if="key === 'fecha_transaccion'">
            {{ moment(item.fecha_transaccion).format("YYYY-MM-DD HH:mm:ss") }}
          </span>
          <span v-else-if="key === 'monto'">
            {{ new Intl.NumberFormat("es-BO", {
              style: "currency",
              currency: "BOB",
            }).format(Number(item.monto ?? 0)) }}
          </span>
          <span v-else>
            {{ value }}
          </span>
        </template>
      </TableFilter>
    </div>
  </div>
</template>

<style scoped>
.card .table {
  margin-bottom: 2px !important;
}
</style>
