<script setup>
import { ref, reactive, onMounted, computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import TextInput from "@/Components/TextInput.vue";
import InputLabel from "@/Components/InputLabel.vue";
import CustomSwitch from "@/Components/Switch.vue";
import Tabs from "@/Components/Tabs.vue";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";
import { useForm } from "@inertiajs/vue3";

// Props recibidas desde Inertia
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

// Control de montaje para evitar problemas de hidratación
const isMounted = ref(false);

// Configuración de pestañas
const myTabs = ref([
  { id: 1, title: "Datos Personales" },
  { id: 2, title: "Partidas" },
  { id: 3, title: "Movimientos" },
  { id: 4, title: "Saldos" },
]);

// Estado del componente
const selectedPlayerId = ref(props.jugador_seleccionado?.id || null);
const playersOptions = computed(() => 
  props.listado_jugadores.map(player => ({
    value: player.id,
    label: `${player.name} (${player.username})`
  }))
);

// Formulario reactivo para los datos del perfil
const form = useForm({
  id: props.jugador_seleccionado?.id || null,
  name: props.jugador_seleccionado?.name || "",
  email: props.jugador_seleccionado?.email || "",
  estado_cuenta: props.jugador_seleccionado?.estado_cuenta || "disponible",
  foto: null,
});

// Manejo de la foto de perfil
const photoPreview = ref(null);
const photoInput = ref(null);

const selectNewPhoto = () => {
  photoInput.value.click();
};

const updatePhotoPreview = () => {
  const photo = photoInput.value.files[0];
  if (!photo) return;

  form.foto = photo;
  const reader = new FileReader();
  reader.onload = (e) => {
    photoPreview.value = e.target.result;
  };
  reader.readAsDataURL(photo);
};

const removePhoto = () => {
  photoPreview.value = null;
  form.foto = null;
  if (photoInput.value) {
    photoInput.value.value = null;
  }
};

// Carga inicial
onMounted(() => {
  isMounted.value = true;
});

// Función para cuando se selecciona un jugador del Multiselect
const handlePlayerChange = (id) => {
  if (id) {
    // Aquí se dispararía la navegación o carga de datos del jugador seleccionado
    // router.get(route('user.perfil', { id: id }));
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
        <!-- Selector de Jugadores - Parte Superior -->
        <div class="card mb-6 shadow-sm">
          <div class="card-body p-4 bg-white rounded-lg border border-gray-200">
            <InputLabel for="player-selector" value="Seleccionar Jugador para ver Perfil" class="mb-2" />
            <Multiselect
              v-model="selectedPlayerId"
              :options="playersOptions"
              :searchable="true"
              placeholder="Buscar por nombre o usuario..."
              @change="handlePlayerChange"
              class="w-full"
            />
          </div>
        </div>

        <!-- Contenedor Principal Estilo vista_360.vue -->
        <div class="card shadow-lg border-0 overflow-hidden rounded-xl">
          <!-- Header con Degradado según stack.txt -->
          <div
            class="card-header bg-default px-6 py-4 text-white"
            style="
              background: #1f2937;
              background: linear-gradient(90deg, rgba(31, 41, 55, 1) 0%, rgba(0, 0, 0, 0.57) 100%);
            "
          >
            <div class="flex justify-between items-center">
              <h3 class="text-xl font-bold">{{ title }} {{ jugador_seleccionado ? `- ${jugador_seleccionado.name}` : '' }}</h3>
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

          <div class="card-body bg-gray-50 p-6">
            <Tabs :tabs="myTabs">
              <!-- Tab 1: Datos Personales -->
              <template v-slot:tab-content-1>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 pt-4">
                  
                  <!-- Columna Foto de Perfil -->
                  <div class="md:col-span-1 flex flex-col items-center space-y-4">
                    <div class="relative group">
                      <div class="w-48 h-48 rounded-full overflow-hidden border-4 border-gray-200 shadow-md bg-gray-200 flex items-center justify-center">
                        <img v-if="photoPreview" :src="photoPreview" class="w-full h-full object-cover" />
                        <img v-else-if="props.jugador_seleccionado?.profile_photo_url" :src="props.jugador_seleccionado.profile_photo_url" class="w-full h-full object-cover" />
                        <span v-else class="text-gray-400 text-5xl font-bold">{{ props.jugador_seleccionado?.name?.charAt(0) || '?' }}</span>
                      </div>
                      <input type="file" class="hidden" ref="photoInput" @change="updatePhotoPreview" accept="image/*" />
                    </div>
                    
                    <div class="flex flex-col w-full space-y-2">
                      <PrimaryButton type="button" class="w-full justify-center" @click="selectNewPhoto">
                        Cambiar foto
                      </PrimaryButton>
                      <button 
                        type="button" 
                        class="px-4 py-2 bg-red-100 text-red-700 rounded-md hover:bg-red-200 transition-colors duration-200 text-sm font-medium" 
                        @click="removePhoto"
                        v-if="photoPreview || props.jugador_seleccionado?.profile_photo_url"
                      >
                        Eliminar foto
                      </button>
                    </div>
                  </div>

                  <!-- Columna Información de Usuario -->
                  <div class="md:col-span-2 space-y-6">
                    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                      <h4 class="text-lg font-semibold mb-4 text-gray-700 border-b pb-2">Información de Cuenta</h4>
                      
                      <div class="grid grid-cols-1 gap-6">
                        <div>
                          <InputLabel for="name" value="Nombre Completo" />
                          <TextInput id="name" v-model="form.name" type="text" class="w-full mt-1 bg-gray-50" readonly />
                        </div>

                        <div>
                          <InputLabel for="email" value="Correo Electrónico" />
                          <TextInput id="email" v-model="form.email" type="email" class="w-full mt-1 bg-gray-50" readonly />
                        </div>

                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                          <div>
                            <InputLabel value="Estado de la Cuenta" />
                            <p class="text-sm text-gray-500">
                              {{ form.estado_cuenta === 'disponible' ? 'El jugador puede participar en partidas.' : 'El jugador tiene restringido el acceso.' }}
                            </p>
                          </div>
                          <div class="flex items-center space-x-3">
                            <span class="text-sm font-medium" :class="form.estado_cuenta === 'bloqueado' ? 'text-red-600' : 'text-gray-400'">Bloqueado</span>
                            <CustomSwitch 
                              :modelValue="form.estado_cuenta === 'disponible'" 
                              @update:modelValue="(val) => form.estado_cuenta = val ? 'disponible' : 'bloqueado'" 
                            />
                            <span class="text-sm font-medium" :class="form.estado_cuenta === 'disponible' ? 'text-green-600' : 'text-gray-400'">Disponible</span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </template>

              <!-- Tab 2: Partidas (Estructura Preparada) -->
              <template v-slot:tab-content-2>
                <div class="p-4">
                  <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-6 text-center py-12">
                      <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-50 text-blue-500 rounded-full mb-4">
                        <i class="fas fa-gamepad text-2xl"></i>
                      </div>
                      <h4 class="text-xl font-semibold text-gray-800">Historial de Partidas</h4>
                      <p class="text-gray-500 mt-2">Próximamente se mostrarán aquí los detalles de las últimas mesas donde ha jugado.</p>
                      
                      <!-- Placeholder para Tabla -->
                      <div class="mt-8 border-t pt-8">
                        <div class="animate-pulse space-y-4">
                          <div class="h-4 bg-gray-100 rounded w-3/4 mx-auto"></div>
                          <div class="h-4 bg-gray-100 rounded w-full mx-auto"></div>
                          <div class="h-4 bg-gray-100 rounded w-5/6 mx-auto"></div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </template>

              <!-- Tab 3: Movimientos (Estructura Preparada) -->
              <template v-slot:tab-content-3>
                <div class="p-4">
                  <div class="bg-white rounded-xl border border-gray-200">
                    <div class="p-4 border-b bg-gray-50">
                      <h4 class="font-bold text-gray-700 uppercase text-xs tracking-wider">Últimos Movimientos Financieros</h4>
                    </div>
                    <div class="p-12 text-center">
                      <p class="text-gray-400 italic">No hay movimientos registrados recientemente.</p>
                    </div>
                  </div>
                </div>
              </template>

              <!-- Tab 4: Saldos (Estructura Preparada) -->
              <template v-slot:tab-content-4>
                <div class="p-4">
                  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Cards de saldo placeholders -->
                    <div v-for="i in 4" :key="i" class="bg-white p-4 rounded-xl border-l-4 border-l-blue-500 shadow-sm border border-gray-100">
                      <span class="text-xs font-bold text-gray-400 uppercase">Saldo Tipo {{ i }}</span>
                      <div class="text-2xl font-bold text-gray-800">$ 0.00</div>
                    </div>
                  </div>
                </div>
              </template>
            </Tabs>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
/* Estilos adicionales personalizados para Multiselect si es necesario */
:deep(.multiselect-placeholder) {
  color: #9ca3af;
}

:deep(.multiselect-option.is-selected) {
  background: #1f2937;
}

/* Transiciones suaves */
.profile-admin {
  transition: all 0.3s ease-in-out;
}
</style>
