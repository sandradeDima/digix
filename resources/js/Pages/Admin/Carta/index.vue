<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";
defineProps({
  lista: Array,
  title: String,
});
const title = "Cartas";
const url_page = {
  index: "carta.index",
  create: "carta.create",
  edit: "carta.edit",
  delete: "carta.delete",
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
          <div><h3 class="card-title">Cartas</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Valor</th>
                <th scope="col">Palo</th>
                <!-- <th scope="col">Acción</th> -->
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in lista.data" :key="index">
                <td>{{ index + 1 }}</td>
                <td>{{ item.valor }}</td>
                <td>{{ item.palo }}</td>
              </tr>
            </tbody>
          </table>
          <Pagination class="d-flex justify-content-center my-5" :links="lista.links" />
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
