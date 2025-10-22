<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { onMounted, ref, reactive } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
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

const title = "Partidas";

const url = {
  get_modalidades: "/admin/get-modalidades",
  filtrado_partida: "/admin/filtrado-partida",
};
const modalidades = ref([]);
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
          <header class="profile-header">
            <h1>Administra tu perfil</h1>
            <p>Actualiza tu información personal y cómo te ven los demás.</p>
          </header>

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

          <hr class="divider" />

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

          <hr class="divider" />

          <section class="personal-data-section">
            <h2>Datos personales</h2>

            <div class="row">
              <div class="mb-3">
                <label class="form-label">Nombre</label>
                <TextInput
                  id="nombre"
                  type="text"
                  placeholder="Nombre"
                />
              </div>
            </div>

            <div class="data-grid">
              <div class="data-row">
                <div class="data-cell">
                  <label>Nombre</label>
                  <input type="text" />
                </div>
                <div class="data-cell">
                  <label>Apellidos</label>
                  <input type="text" />
                </div>
              </div>

              <div class="data-row">
                <div class="data-cell">
                  <label>Correo electrónico</label>
                  <input type="email" disabled />
                </div>
                <div class="data-cell">
                  <label>Teléfono (opcional)</label>
                  <input type="tel" />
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
                <input type="checkbox" />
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
    </div>

    <!-- Loading state -->
    <div v-else class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
    </div>
  </AppLayout>
</template>

<style scoped></style>
