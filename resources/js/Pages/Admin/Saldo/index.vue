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
const title = "Saldo";
const url_page = {
  index: "saldo.index",
  create: "saldo.create",
  edit: "saldo.edit",
  show: "saldo.show",
  delete: "saldo.delete",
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
          <div><h3 class="card-title">Saldo</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div>
          <inertia-link
            :href="route(url_page.create)"
            class="btn btn-success btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-plus"></i> &nbsp;Agregar
          </inertia-link>
        </div>
<!----
        <div class="table-responsive pt-1">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Usuario</th>
                <th scope="col">Fecha actualización</th>
                <th scope="col">Saldo</th>

                <th scope="col">Acción</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in lista.data" :key="index">
                <td>{{ index + 1 }}</td>
                <td>{{ item.user.name }}</td>
                <td>{{ item.fecha_actualizacion }}</td>
                <td>Bs. {{ item.saldo }}</td>

                <td>
                  <div class="btnopciones-crud">
                    <inertia-link
                      :href="route(url_page.edit, item.id)"
                      class="btn btn-success btn-sm text-white ms-1 mx-1"
                      as="button"
                      type="button"
                      title="Editar"
                    >
                      <i class="fas fa-edit"></i>
                    </inertia-link>
                    <inertia-link
                      :href="route(url_page.show, item.user.id)"
                      class="btn btn-info btn-sm text-black btn-opciones"
                      as="button"
                      type="button"
                      title="Ver"
                    >
                      <i class="fas fa-eye"></i>
                    </inertia-link>
                    <button
                      class="btn btn-danger btn-sm ms-1"
                      @click="delete_Registro(item.id)"
                      title="Eliminar"
                    >
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          <Pagination class="d-flex justify-content-center my-5" :links="lista.links" />
        </div>
     --->
        <TableFilter
          ref="compTablaFiltro"
          :headers="[
            {
              key: 'user:name',
              label: 'Usuario',
            },
            {
              key: 'fecha_actualizacion',
              label: 'Fecha de Actualización',
            },
            {
              key: 'saldo',
              label: 'Saldo',
            },
          ]"
          fetch-url="/admin/saldo-paginar"
          model-key="data"
        >
          <template #cells="{ key, item, value }">
            <span v-if="key === 'saldo'"> Bs. {{ item.saldo }} </span>
            <span v-else>
              {{ value }}
            </span>
          </template>
          <template #actions="{ item, index }">
            <div class="d-flex gap-2">
              <inertia-link
                :href="route(url_page.show, item.user.id)"
                class="btn btn-info btn-sm text-black btn-opciones"
                as="button"
                type="button"
                title="Ver"
              >
                <i class="fas fa-eye"></i>
              </inertia-link>
              <button
                class="btn btn-danger btn-sm ms-1"
                @click="delete_Registro(item.id)"
                title="Eliminar"
              >
                <i class="fas fa-trash-alt"></i>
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
