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
const title = "Jugadores";
const url_page = {
  index: "user.index",
  create: "user.create",
  edit: "user.edit",
  delete: "user.delete",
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
          <div><h3 class="card-title">Jugadores</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div>
          <inertia-link
            :href="route(url_page.create)"
            class="btn btn-success btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-plus"></i> &nbsp;Crear
          </inertia-link>
        </div>
<!----
        <div class="table-responsive pt-1">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Name</th>
                <th scope="col">Username</th>
                <th scope="col">Email</th>
                <th scope="col">Rol</th>
                <th scope="col">Acción</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in lista.data" :key="index">
                <td>{{ index + 1 }}</td>
                <td>{{ item.name }}</td>
                <td>{{ item.username }}</td>
                <td>{{ item.email }}</td>
                <td>{{ item.rol }}</td>
                <td v-if="item.rol !== 'administrador'">
                  <div>
                  
                        <inertia-link
                          :href="route(url_page.edit, item.id)"
                          class="btn btn-success btn-sm text-white   ms-1"
                          as="button"
                          type="button"
                          title="Editar"
                        >
                          <i class="fas fa-edit"></i>
                        </inertia-link>
                
                    
 --->
        <TableFilter
          ref="compTablaFiltro"
          :headers="[

            {
              key: 'name',
              label: 'Nombre',
            },
            {
              key: 'username',
              label: 'Nombre de Usuario',
            },
            {
              key: 'email',
              label: 'Email',
            },
            {
              key: 'rol',
              label: 'Rol',
            },
          ]"
          fetch-url="/admin/user-paginar"
          model-key="data"
        >

          <template #actions="{ item, index }">
            <div class="d-flex gap-2">
                  <div v-if="item.rol !== 'administrador'">
                    <inertia-link
                      :href="route(url_page.edit, item.id)"
                      class="btn btn-success btn-sm text-white ms-1"
                      as="button"
                      type="button"
                      title="Editar"
                    >
                      <i class="fas fa-edit"></i>
                    </inertia-link>
 
                    <button
                      class="btn btn-danger btn-sm text-white ms-1"
                      @click="delete_Registro(item.id)"
                      title="Eliminar"
                    >
                      <i class="fas fa-trash-alt"></i>
                    </button>
                  </div>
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
