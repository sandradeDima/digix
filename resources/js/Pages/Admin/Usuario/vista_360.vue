<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted, ref, reactive } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import CustomSwitch from "@/Components/Switch.vue";
import Tabs from "@/Components/Tabs.vue";
import axios from "axios";

// Evitar problemas de hidratación
const isMounted = ref(false);

onMounted(() => {
  isMounted.value = true;
});

defineProps({
  lista: Array,
  title: String,
});

const title = "Perfil Jugador";

const myTabs = ref([
  { id: 1, title: "Datos Personales" },
  { id: 2, title: "Partidas" },
  { id: 3, title: "Movimientos" },
  { id: 4, title: "Saldos" },
]);

const url = {
  get_modalidades: "/admin/get-modalidades",
  filtrado_partida: "/admin/filtrado-partida",
};
const modalidades = ref([]);
const isEnabled = ref(false);
const listado_filtro = ref([]);
const compTablaFiltro = ref(null);

const searchTerm = ref("");
</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
    </template>

    <!-- Mostrar contenido solo después del montaje -->
    <div v-if="isMounted" class="card">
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
        <div class="profile-admin">
          <div class="row">
            <div class="mb-3">
              <label for="codigo" class="form-label">Buscar por</label>
              <TextInput
                id="buscar"
                type="text"
                placeholder="Nombre, correo o nombre de usuario"
              />
            </div>
          </div>

          <Tabs :tabs="myTabs">
            <template v-slot:tab-content-1>
              <section class="profile-picture-section">
                <h2>Foto de perfil</h2>
                <div class="profile-picture-options">
                  <label class="option">
                    <input type="checkbox" />
                    <span class="checkmark"></span>
                    Cambiar
                  </label>
                  <label class="option">
                    <input type="checkbox" />
                    <span class="checkmark"></span>
                    Eliminar
                  </label>
                </div>
              </section>
              <div class="row">
                <div class="mb-3">
                  <label class="form-label">Nombre</label>
                  <TextInput id="nombre" type="text" />
                </div>
              </div>
              <div class="row">
                <div class="mb-3">
                  <label class="form-label">Correo</label>
                  <TextInput id="correo" type="text" />
                </div>
              </div>
              <div class="row">
                <div class="mb-3">
                  <label class="form-label">Bloqueado</label>
                  <CustomSwitch v-model="isEnabled" />
                </div>
              </div>

            </template>
            <template v-slot:tab-content-2>
              <p>Contenido de la Pestaña 2</p>
              <p>Más contenido aquí.</p>
            </template>
          </Tabs>

        </div>
      </div>
    </div>

    <!-- Loading state -->
    <div v-else class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
    </div>
  </AppLayout>
</template>

<style scoped></style>
