<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";
import TableFilter from "@/Components/TableComponent.vue";
import ModalAgregarRetirarFicha from './Partials/AgregarRetirar.vue';
import {formatearMoneda} from "@/Pages/Utils/formatNumber"
import { ref, onMounted, watch, nextTick,computed  } from 'vue'


const props = defineProps({
  lista: Array,
  title: String,
  monedas_agregar:Array,
  monedas_retiro:Array,
  motivos:Array
});
const title = "Saldo";
const url_page = {
  index: "saldo.index",
  create: "saldo.create",
  edit: "saldo.edit",
  show: "saldo.show",
  delete: "saldo.delete",
  ingresar:"saldo.ingresar",
  retirar:"saldo.retirar"
};

const tipo_motivo={
  ingreso:'ingreso',
  retiro:'retiro'
};

var mostrarModal=ref(false);
 var jugador_selec=ref(null);
 var titulo_modal=ref(null);
 var urlAccion=ref(null);
 var lista_monedas= ref([]);
 var lista_motivos= ref([]);
 var tipo=ref(null);
const compTablaFiltro = ref(null);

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

async function cargar_saldo(jugador){
    tipo.value="agregar";
    titulo_modal.value="Agregar Saldo Para Usuario : ";
    lista_monedas.value=props.monedas_agregar;
    lista_motivos.value=await listar_motivos(tipo_motivo.ingreso);
    console.log(`Edit  saldo : ${jugador.username}`);
    urlAccion.value=url_page.ingresar;
    cargar_modal(jugador);
}

async function listar_motivos(tipo){
    try {
    const response = await axios.get(`/admin/listar_motivos/${tipo}`);
     // console.log("caragndo tipo= ",tipo );
    //  console.log("listar_motivos ",response.data.data );
    return response.data.data;
  } catch (error) {
     console.log(error);
 
  }
}

async function retirar_saldo(jugador){
  tipo.value="retiro";
  titulo_modal.value="Retirar Saldo Para Usuario : ";
  lista_monedas.value=props.monedas_retiro;
  //lista_motivos.value=props.motivos;
  lista_motivos.value=await listar_motivos(tipo_motivo.retiro);
  urlAccion.value=url_page.retirar;
  cargar_modal(jugador);
}
function cargar_modal(jugador){
  
  mostrarModal.value  =true;
  jugador_selec.value =jugador;
  console.log("carga modal",mostrarModal.value);
}

function guardarFicha(dato){

    jugador_selec.value=null;
    mostrarModal.value = false;
    compTablaFiltro.value?.fetchData();

}

const validar_modal = computed(() => {
  if (!jugador_selec.value || Object.keys(jugador_selec.value).length === 0) {
    return false;
  }
  if (lista_motivos.value.length === 0) {
    return false;
  }
  return true;
});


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
            <span v-if="key === 'saldo'"> Bs. {{ formatearMoneda(item.saldo) }} </span>
            <span v-else>
              {{ value }}
            </span>
          </template>
          <template #actions="{ item }">
            <div class="d-flex gap-2">



                <button
                class="btn btn-success btn-sm ms-1"
                @click="cargar_saldo(item.user)"
                title="Agregar"
              >
              <i class="fas fa-plus text-white"></i>
              </button>
               <button
                class="btn btn-danger btn-sm ms-1"
                @click="retirar_saldo(item.user)"
                title="Retirar"
              >
                 <i class="fas fa-minus"></i>
              </button>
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




    <!-- <template v-if="validar_modal"> -->
      <ModalAgregarRetirarFicha
          :key="`${jugador_selec?.id}-${tipo}`"
          :tipo="tipo"
          v-model="mostrarModal"
          :title="titulo_modal"
          :jugador="jugador_selec"
          :urlAccion="urlAccion"
          :monedas="lista_monedas"
          :motivos="lista_motivos"
          @submit="guardarFicha"
          @close="cancelarModal"
      />
    <!-- </template> -->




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
