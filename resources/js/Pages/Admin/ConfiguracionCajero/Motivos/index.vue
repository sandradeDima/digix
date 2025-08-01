 <script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import fichasMontos  from "@/Components/FichasMonto.vue";
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted } from 'vue';
const props = defineProps({
  motivos: Array,
  title: String,
  monedas_ingreso:Array,
  monedas_retiro:Array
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



/*
onMounted(() => {
  console.log('monedas ingreso ',props.monedas_ingreso);
  console.log('mnonedas retiro  ',props.monedas_retiro);
 
});
*/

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
          <div><h3 class="card-title">Configuración cajero</h3></div>
        </div>
      </div>
      <div class="card-body">

         <div class="fichas">
            <fichasMontos  titulo="Configuración de Montos para Agregar" 
              :monedas="props.monedas_ingreso"
              :monedas_opuestas="props.monedas_retiro" 
              tipo="ingreso" >
            </fichasMontos>  
            <fichasMontos  titulo="Configuración de Montos para Retirar" 
              :monedas="props.monedas_retiro" 
              :monedas_opuestas="props.monedas_ingreso"
              tipo="retiro">
            </fichasMontos>  
         </div> 



        <hr class=" mt-5 ">

       <div class="d-flex  flex-column justify-content-between align-items-start mt-4 mb-3">
              <h5 class="mb-3fw-semibold  text-center  ">Listado de Motivos de Retiro</h5>
              <inertia-link
                :href="route(url_page.create)"
                class="btn btn-success btn-sm text-white"
                type="button"
              >
                <i class="fas fa-plus"></i> &nbsp;Crear
              </inertia-link>
      </div>

      
        <TableFilter
          ref="compTablaFiltro"
          :headers="[

            {
              key: 'descripcion',
              label: 'Descripcion',
            },
            
          
          ]"
          fetch-url="/admin/config-cajero-paginar"
          model-key="data"
        >

          <template #actions="{ item, index }">
            <div class="d-flex gap-2">
                <div  >
                 <inertia-link
                      :href="route(url_page.edit, item.slug)"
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
