<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import CancelButton from "@/Components/CancelButton.vue";
import TableFilter from "@/Components/TableComponent.vue";
import {formatearMoneda} from "@/Pages/Utils/formatNumber"
const props = defineProps({
  lista: Object,
});
const title = "Transacciones";
const url_page = {
  index: "saldo.index",
  create: "saldo.create",
  edit: "saldo.edit",
  show: "saldo.show",
  delete: "saldo.delete",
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
          <div><h3 class="card-title">Movimientos de Transacciones</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div>
          <div class="h4 mb-0">Usuario</div>
          <hr class="mt-0 mb-2" />
        </div>
        <div>
        <p class="m-0"><b>Nombre:</b> {{ props.lista.name }}</p>
        <p class="m-0"><b>Saldo:</b> {{  formatearMoneda(props.lista.saldo_sum_saldo) }}</p>
        </div>
        <div class="mt-4">
          <div class="h4 mb-0">Transacciones</div>
          <hr class="mt-0 mb-2" />
        </div>
        <TableFilter
          ref="compTablaFiltro"
          :headers="[
            {
              key: 'monto',
              label: 'Monto',
            },
            {
              key: 'tipo_transaccion',
              label: 'Tipo transacción',
            },
            {
              key: 'motivo:descripcion',
              label: 'Motivo',
            },
            {
              key: 'fecha_transaccion',
              label: 'Fecha Transacción',
            },
          ]"
          :fetch-url="'/admin/saldo-show-paginar/' + props.lista.id"
          model-key="data"
        >
        <template #cells="{ key, item, value }">
            <span v-if="key === 'monto'"> Bs. {{ formatearMoneda(item.monto) }} </span>
            <span v-else>
              {{ value }}
            </span>
          </template>
        </TableFilter>
      </div>
      <div class="card-footer">
        <CancelButton :href="route('saldo.listar')">
          <i class="fas fa-reply"></i> &nbsp; Salir
        </CancelButton>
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
