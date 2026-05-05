<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted, ref } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import ButtonGeneral from "@/Components/ButtonGeneral.vue"
import axios from "axios";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";

defineProps({
  lista: Array,
  title: String,
});
const title = "Partidas";

const loading = ref(false);
const url_page = {
  listar:"partida.listar",
  index: "partida.index",
  detalle: "partida.detalle",

};

const url = {
  get_modalidades: "/admin/get-modalidades",
  filtrado_partida: "/admin/filtrado-partida",
};
const modalidades = ref([]);
var listado_filtro = ref([]);
const compTablaFiltro = ref("compTablaFiltro");
var filtro_busqueda = ref({
  modalidad: 'Todas',
  fecha_inicio: new Date().toISOString().slice(0, 10),
  fecha_fin: new Date().toISOString().slice(0, 10),
});


// async function getModalidades() {
//   try {
//     const response = await axios.get(url.get_modalidades);
//     console.log("Modalidades:", response.data);
    
//     const modalidades = response.data.data || [];
//     modalidades.push("Todas");
//     return modalidades;

//   } catch (error) {
//     console.error("Error al obtener modalidades:", error);
//     return [];
//   }
// }
async function getModalidades() {
  try {
    const response = await axios.get(url.get_modalidades);
    let mods = (response.data.data || []).map(m => ({
      value: m,
      label: m.replace('_', ' ').toUpperCase()
    }));
    mods.push({ value: 'Todas', label: 'Todas' });
    
    return mods;
  } catch (error) {
    console.error("Error al obtener modalidades:", error);
    return [];
  }
}

async function cargar_filtrado(modalidad, fecha_inicio, fecha_fin) {
  try {
    loading.value = true;

    const response = await axios.get(
      url.filtrado_partida + "/" + modalidad + "/" + fecha_inicio + "/" + fecha_fin
    );
    console.log("response:", response.data);
    return response.data.data; 

  } catch (error) {
    console.error("Error al obtener modalidades:", error);
    return [];
  }finally{
    loading.value = false;
  }
}

async function filtrar_datos() {
  try {
    console.log("filtro enviado", filtro_busqueda.value);
    var respuesta = await cargar_filtrado(
      filtro_busqueda.value.modalidad,
      filtro_busqueda.value.fecha_inicio,
      filtro_busqueda.value.fecha_fin
    );
    listado_filtro.value = respuesta;
    console.log("respuesta  filtrar_datos", respuesta);
  } catch (error) {
    console.error("Ocurrió un error al filtrar los datos:", error);
  }
}
async function vertodo() {
  filtro_busqueda.value = {
    modalidad: null,
    fecha_inicio: null,
    fecha_fin: null,
  };

  // Limpias el listado local
  listado_filtro.value = [];

  // Llamas al método del componente hijo
  if (compTablaFiltro.value) {
    await compTablaFiltro.value.fetchData(); // 👈 esto carga la tabla inicial
  }
}
function validar_busqueda() {
  return (
    filtro_busqueda.value.modalidad != null &&
    filtro_busqueda.value.fecha_inicio != null &&
    filtro_busqueda.value.fecha_fin != null
  );
}
onMounted(async () => {
  modalidades.value = await getModalidades();
  console.log("El componente fue montado ✅", modalidades.value);
});
</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
    </template>
    <div class="card">
      <div
        class="card-header bg-default pb-0 text-white"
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
        <div>

          <div
            className="card shadow-sm border-0"
            :style="{ maxWidth: '100%', margin: 'auto' }"
          >
            <div className="card-body">
              <h5 className="card-title mb-4">Filtros de búsqueda</h5>

              <div className="row g-3 mb-3">
                <div className="col-sm-3 col-md-4 ">
                  <label htmlFor="opcion" className="form-label">Modalidad</label>
                  <Multiselect
                    v-model="filtro_busqueda.modalidad"
                    :options="modalidades"
                    :searchable="true"
                    placeholder="Seleccione modalidad"
                    noOptionsText="No hay resultados"
                  />
                  
                  <!-- <select
                    id="opcion"
                    className="form-select"
                    v-model="filtro_busqueda.modalidad"
                  >
                    <option :value="mod" v-for="mod in modalidades" :key="mod">
                      {{ mod }}
                    </option>
                  </select> -->
                </div>
                <div className="col-sm-3 col-md-2">
                  <label htmlFor="fechaInicio" className="form-label"
                    >Fecha inicio</label
                  >
                  <input
                    type="date"
                    id="fechaInicio"
                    className="form-control"
                    v-model="filtro_busqueda.fecha_inicio"
                  />
                </div>

                <div className="col-sm-6 col-md-2">
                  <label htmlFor="fechaFin" className="form-label"> &nbsp; Fecha fin</label>
                  <input
                    type="date"
                    id="fechaFin"
                    className="form-control"
                    v-model="filtro_busqueda.fecha_fin"
                  />
                </div>

                <div
                  className="colsm-3 col-md-3 text-end mt-4 d-flex justify-content-start align-items-end"
                >
                  <ButtonGeneral
                    className="btn btn-primary mx-1"
                    @click="filtrar_datos()"
                    :disabled="!validar_busqueda()"
                    :loading="loading"
                    >
                    <i class="fas fa-search" v-if="!loading"></i> 
                  </ButtonGeneral>

                  <!-- <button
                    className="btn btn-primary mx-1"
                    @click="filtrar_datos()"
                    :disabled="!validar_busqueda()"
                  >
                    Buscar
                  </button> -->
                  <!-- <button className="btn btn-primary mx-1" @click="vertodo()">
                    Ver Todos
                  </button> -->
                </div>
              </div>
            </div>
          </div>
        </div>

        <TableFilter
          :ref="compTablaFiltro" 
          :headers="[
            {
              key: 'mesa:descripcion',
              label: 'Mesa',
            },
            {
              key: 'modalidad',
              label: 'Modalidad',
            },
            {
              key: 'estado_partida',
              label: 'Estado partida',
            },
            {
              key:'jugadores_partidas_count',
              label:'Cantidad jugadores',
            },
            {
              key:'jugador_small_blind',
              label:'Ciega menor',
            },
            {
              key:'jugador_big_blind',
              label:'Ciega mayor',
            },
            {
              key: 'monto_total_bote',
              label: 'Monto total bote',
            },
            {
              key: 'tiempo_turno',
              label: 'Tiempo turno',
            },
            {
              key: 'time_bank',
              label: 'Time bank',
            },
            {
              key: 'fecha_hora_iniciado',
              label: 'Fecha Hora Iniciado',
            },
            {
              key: 'ganador:name',
              label: 'Ganador',
            },
           
          ]"
          fetch-url="/admin/partida-paginar"
          model-key="data"
          :data-prop="listado_filtro"
        >
          <template #actions="{ item }">
            <div class="d-flex gap-2">
              
              <div>
                <inertia-link
                  :href="route(url_page.detalle, item.codigo)"
                  class="btn btn-success btn-sm text-white ms-1"
                  as="button"
                  type="button"
                  title="Detalle"
                >
                  <i class="fas fa-eye"></i>
                </inertia-link>
              </div>
            </div>
          </template>
        </TableFilter>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.btn-opciones {
  margin: 1px;
}
.card .table {
  margin-bottom: 2px !important;
}
</style>
