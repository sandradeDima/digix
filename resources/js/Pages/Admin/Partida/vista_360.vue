<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted, ref } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import axios from "axios";

defineProps({
  lista: Array,
  title: String,
});
const title = "Partidas";

const url = {
  get_modalidades: "/admin/get-modalidades",
  filtrado_partida: "/admin/filtrado-partida",
};
const modalidades = ref([]);
var listado_filtro = ref([]);
const compTablaFiltro = ref("compTablaFiltro");

const searchTerm = ref("");

const profileData = reactive({
  name: "Alex",
  surname: "Johnson",
  email: "alex.johnson@company.com",
  phone: "+1 555 0134",
  isBlocked: false,
});

const profileOptions = reactive({
  changePhoto: false,
  deletePhoto: false,
});

var filtro_busqueda = ref({
  modalidad: null,
  fecha_inicio: null,
  fecha_fin: null,
});

async function getModalidades() {
  try {
    const response = await axios.get(url.get_modalidades);
    console.log("Modalidades:", response.data);
    return response.data.data; // aquí están los valores
  } catch (error) {
    console.error("Error al obtener modalidades:", error);
    return [];
  }
}

async function cargar_filtrado(modalidad, fecha_inicio, fecha_fin) {
  try {
    const response = await axios.get(
      url.filtrado_partida + "/" + modalidad + "/" + fecha_inicio + "/" + fecha_fin
    );
    console.log("response:", response.data);
    return response.data.data; // aquí están los valores
  } catch (error) {
    console.error("Error al obtener modalidades:", error);
    return [];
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
onMounted(async () => {});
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
        <section class="search-section">
          <h2>Buscar usuario</h2>
          <input
            type="text"
            placeholder="Nombre, correo o nombre de usuario"
            v-model="searchTerm"
            class="search-input"
          />
        </section>

        <hr class="divider" />

        <section class="profile-picture-section">
          <h2>Foto de perfil</h2>
          <div class="profile-picture-options">
            <label class="option">
              <input type="checkbox" v-model="profileOptions.changePhoto" />
              <span class="checkmark"></span>
              Cambiar
            </label>
            <label class="option">
              <input type="checkbox" v-model="profileOptions.deletePhoto" />
              <span class="checkmark"></span>
              Eliminar
            </label>
          </div>
        </section>

        <hr class="divider" />

        <section class="personal-data-section">
          <h2>Datos personales</h2>

          <div class="data-grid">
            <div class="data-row">
              <div class="data-cell">
                <label>Nombre</label>
                <input type="text" v-model="profileData.name" />
              </div>
              <div class="data-cell">
                <label>Apellidos</label>
                <input type="text" v-model="profileData.surname" />
              </div>
            </div>

            <div class="data-row">
              <div class="data-cell">
                <label>Correo electrónico</label>
                <input type="email" v-model="profileData.email" disabled />
              </div>
              <div class="data-cell">
                <label>Teléfono (opcional)</label>
                <input type="tel" v-model="profileData.phone" />
              </div>
            </div>
          </div>

          <p class="email-note">
            No se puede editar aquí. Para cambiarlo, ve a Seguridad e inicio de sesión.
          </p>
        </section>

        <hr class="divider" />

        <section class="block-profile-section">
          <div class="block-toggle">
            <label class="toggle-label">
              <input type="checkbox" v-model="profileData.isBlocked" />
              <span class="slider"></span>
            </label>
            <div class="block-text">
              <h3>Bloquear perfil</h3>
              <p>Impide cambios y oculta algunos datos a otros usuarios.</p>
            </div>
          </div>
        </section>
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
