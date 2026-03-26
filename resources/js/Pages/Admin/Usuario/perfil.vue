<script setup>
import { ref, computed, onMounted } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Tabs from "@/Components/Tabs.vue";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";
import { useForm } from "@inertiajs/vue3";
import axios from "axios";

// Partial components
import PerfilDatosPersonales from "./Partials/PerfilDatosPersonales.vue";
import PerfilPartidas from "./Partials/PerfilPartidas.vue";
import PerfilMovimientos from "./Partials/PerfilMovimientos.vue";
import PerfilSaldos from "./Partials/PerfilSaldos.vue";

// =============================================================
// Props (recibidas desde Inertia)
// =============================================================
const props = defineProps({
  listado_jugadores: {
    type: Array,
    default: () => [],
  },
  jugador_seleccionado: {
    type: Object,
    default: null,
  },
});

const title = "Perfil de Jugador";

// Control de montaje para evitar problemas de hidratación SSR
const isMounted = ref(false);
const movimientos = ref([]);
const partidas = ref([]);
onMounted(() => (isMounted.value = true));

// =============================================================
// Configuración de Tabs
// =============================================================
const myTabs = ref([
  { id: 1, title: "Datos Personales" },
  { id: 2, title: "Partidas" },
  { id: 3, title: "Movimientos" },
  { id: 4, title: "Saldos" },
]);

// =============================================================
// Selector de jugador  +  copia reactiva del jugador activo
// =============================================================
const selectedPlayerId = ref(props.jugador_seleccionado?.id || null);

/** Copia reactiva del jugador seleccionado; permite mutar profile_photo_url
 *  sin necesidad de recargar la página desde el servidor. */
const jugadorRef = ref(props.jugador_seleccionado ? { ...props.jugador_seleccionado } : null);

const playersOptions = computed(() =>
  props.listado_jugadores.map((player) => ({
    value: player.id,
    label: `${player.name} (${player.username})`,
  }))
);

// =============================================================
// Formulario del jugador (datos personales)
// =============================================================
const form = useForm({
  id: props.jugador_seleccionado?.id || null,
  name: props.jugador_seleccionado?.name || "",
  email: props.jugador_seleccionado?.email || "",
  estado_cuenta: props.jugador_seleccionado?.saldo?.estado_cuenta || "disponible",
  foto: null,
});

const photoPreview = ref(null);

// =============================================================
// Estado de saldos
// =============================================================
const saldosData = ref({ saldo_sum_saldo: 0, transacciones: [] });
const loadingSaldos = ref(false);

const fetchSaldos = async (userId) => {
  loadingSaldos.value = true;
  try {
    const response = await axios.get(route("saldo.obtener", userId));
        console.log("datos perfil ",response.data);
    if (response.data.estado === "success") {
  
      saldosData.value = response.data.dato;
      movimientos.value = response.data.movimientos;
      partidas.value = response.data.partidas;
    }
  } catch (error) {
    console.error("Error al obtener saldos:", error);
  } finally {
    loadingSaldos.value = false;
  }
};

// =============================================================
// Evento: cambio de jugador seleccionado
// =============================================================
const cambioJugador = (id) => {
  if (!id) return;

  const jugador = props.listado_jugadores.find((p) => p.id === id);
  if (!jugador) return;

  // Actualizar copia reactiva del jugador
  jugadorRef.value = { ...jugador };

  // Actualizar formulario de datos personales
  form.id = jugador.id;
  form.name = jugador.name;
  form.email = jugador.email;
  form.estado_cuenta = jugador.saldo?.estado_cuenta || "disponible";

  // Resetear foto previa
  photoPreview.value = null;

  // Cargar saldos del jugador seleccionado
  fetchSaldos(id);
};

/**
 * Actualiza la URL de la foto en la copia reactiva del jugador
 * cuando el hijo avisa que se subió o eliminó la foto con éxito.
 * @param {string|null} url
 */
const onFotoUrlActualizada = (url) => {
  if (jugadorRef.value) {
    jugadorRef.value.profile_photo_url = url;
  }
};
</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
    </template>

    <div v-if="isMounted" class="py-1">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

        <!-- Selector de Jugadores -->
        <div class="card mb-4 shadow-sm">
          <div class="card-body p-4 bg-white rounded-lg border border-gray-200">
            <InputLabel for="player-selector" value="Seleccionar Jugador para ver Perfil" class="mb-2" />
            <Multiselect
              v-model="selectedPlayerId"
              :options="playersOptions"
              :searchable="true"
              placeholder="Buscar por nombre o usuario..."
              @change="cambioJugador"
              class="w-full"
              :canClear="false"
              
            />
          </div>
        </div>

        <!-- Contenedor Principal con Tabs -->
        <div class="card shadow-lg border-0 overflow-hidden rounded-xl">
          <!-- Header con Degradado -->
          <div
            class="card-header bg-default px-6 py-2 text-white"
            style="background: linear-gradient(90deg, rgba(31, 41, 55, 1) 0%, rgba(0, 0, 0, 0.57) 100%);"
          >
            <div class="flex justify-between items-center">
              <h3 class="text-xl font-bold">
                {{ title }} {{ jugador_seleccionado ? `- ${jugador_seleccionado.name}` : "" }}
              </h3>
              <div v-if="jugador_seleccionado" class="flex items-center space-x-2">
                <span
                  class="px-3 py-1 rounded-full text-xs font-semibold uppercase"
                  :class="form.estado_cuenta === 'disponible' ? 'bg-green-500' : 'bg-red-500'"
                >
                  {{ form.estado_cuenta }}
                </span>
              </div>
            </div>
          </div>

          <div class="card-body bg-gray-50 p-4">
            <Tabs :tabs="myTabs">
              <!-- Tab 1: Datos Personales -->
              <template #tab-content-1>
                <PerfilDatosPersonales
                  :form="form"
                  :jugador="jugadorRef"
                  :photoPreview="photoPreview"
                  @update:photoPreview="(val) => (photoPreview = val)"
                  @update:fotoUrl="onFotoUrlActualizada"
                />
              </template>

              <!-- Tab 2: Partidas -->
              <template #tab-content-2>
                <PerfilPartidas
                  :partidas="partidas"
                  :usuario-id="selectedPlayerId"
                />
              </template>

              <!-- Tab 3: Movimientos -->
              <template #tab-content-3>
                <PerfilMovimientos
                  :movimientos="movimientos"
                  :usuario-id="selectedPlayerId"
                />
              </template>

              <!-- Tab 4: Saldos -->
              <template #tab-content-4>
                <PerfilSaldos :saldosData="saldosData" :loading="loadingSaldos" />
              </template>
            </Tabs>
          </div>
        </div>

      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
:deep(.multiselect-placeholder) {
  color: #9ca3af;
}
:deep(.multiselect-option.is-selected) {
  background: #1f2937;
}
</style>
