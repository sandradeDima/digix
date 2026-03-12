<script setup>
import { ref, computed } from "vue";
import axios from "axios";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import CustomSwitch from "@/Components/Switch.vue";

// =============================================================
// Props
// =============================================================
const props = defineProps({
  form: {
    type: Object,
    required: true,
  },
  jugador: {
    type: Object,
    default: null,
  },
  photoPreview: {
    type: String,
    default: null,
  },
});

// =============================================================
// Emits – burbujea cambios al padre (perfil.vue)
// =============================================================
const emit = defineEmits(["update:photoPreview", "update:fotoUrl"]);

// =============================================================
// Estado interno
// =============================================================
const photoInputRef   = ref(null);
const isDragging      = ref(false);
const isUploading     = ref(false);
const isDeleting      = ref(false);
const uploadError     = ref(null);
const uploadSuccess   = ref(false);
const selectedFile    = ref(null);

// =============================================================
// Computed helpers
// =============================================================

/** Inicial del nombre para el avatar placeholder */
const userInitial = computed(() =>
  props.jugador?.name?.trim()?.charAt(0)?.toUpperCase() ?? "?"
);

/** URL a mostrar en el avatar (prioridad: preview > foto actual) */
const avatarSrc = computed(() =>
  props.photoPreview ?? props.jugador?.profile_photo_url ?? null
);

/** Mostrar botón eliminar si tiene foto guardada en BD */
const tieneFotoGuardada = computed(
  () => !!props.jugador?.profile_photo_url
);

/** Mostrar botón "Guardar foto" si hay preview pendiente */
const tieneFotoPendiente = computed(() => !!props.photoPreview);

// =============================================================
// Lógica foto de perfil
// =============================================================

const ALLOWED_TYPES   = ["image/jpeg", "image/png", "image/webp"];
const MAX_SIZE_BYTES  = 2 * 1024 * 1024; // 2 MB

function validarArchivo(file) {
  if (!ALLOWED_TYPES.includes(file.type)) {
    uploadError.value = "Solo se permiten imágenes JPG, PNG o WebP.";
    return false;
  }
  if (file.size > MAX_SIZE_BYTES) {
    uploadError.value = "La imagen no puede pesar más de 2 MB.";
    return false;
  }
  uploadError.value = null;
  return true;
}

function cargarPreview(file) {
  if (!validarArchivo(file)) return;
  selectedFile.value = file;
  uploadSuccess.value = false;

  const reader = new FileReader();
  reader.onload = (e) => emit("update:photoPreview", e.target.result);
  reader.readAsDataURL(file);
}

const selectNewPhoto = () => photoInputRef.value?.click();

const onFileChange = (event) => {
  const file = event.target.files?.[0];
  if (file) cargarPreview(file);
};

// Drag & Drop
const onDragOver  = (e) => { e.preventDefault(); isDragging.value = true; };
const onDragLeave = ()  => { isDragging.value = false; };
const onDrop      = (e) => {
  e.preventDefault();
  isDragging.value = false;
  const file = e.dataTransfer.files?.[0];
  if (file) cargarPreview(file);
};

// =============================================================
// Subir foto al servidor
// =============================================================
async function subirFoto() {
  if (!selectedFile.value || !props.jugador?.id) return;
  isUploading.value = true;
  uploadError.value = null;

  try {
    const fd = new FormData();
    fd.append("user_id", props.jugador.id);
    fd.append("photo", selectedFile.value);

    const { data } = await axios.post(route("user.update_photo"), fd, {
      headers: { "Content-Type": "multipart/form-data" },
    });

    if (data.estado === "success") {
      uploadSuccess.value = true;
      selectedFile.value  = null;
      // Notificar al padre con la nueva URL definitiva
      emit("update:fotoUrl", data.foto_url);
      // Limpiar preview (ya se mostrará la URL real)
      emit("update:photoPreview", null);
    } else {
      uploadError.value = data.mensaje ?? "Error al subir la foto.";
    }
  } catch (err) {
    uploadError.value =
      err.response?.data?.mensaje ?? "Error de conexión al subir la foto.";
  } finally {
    isUploading.value = false;
  }
}

// =============================================================
// Eliminar foto del servidor
// =============================================================
async function eliminarFoto() {
  if (!props.jugador?.id) return;
  isDeleting.value = true;
  uploadError.value = null;
  uploadSuccess.value = false;

  try {
    const { data } = await axios.post(route("user.delete_photo"), {
      user_id: props.jugador.id,
    });

    if (data.estado === "success") {
      selectedFile.value = null;
      emit("update:photoPreview", null);
      emit("update:fotoUrl", null);
    } else {
      uploadError.value = data.mensaje ?? "Error al eliminar la foto.";
    }
  } catch (err) {
    uploadError.value =
      err.response?.data?.mensaje ?? "Error de conexión al eliminar la foto.";
  } finally {
    isDeleting.value = false;
  }
}

// Cancelar selección sin guardar
function cancelarSeleccion() {
  selectedFile.value = null;
  uploadError.value  = null;
  emit("update:photoPreview", null);
  if (photoInputRef.value) photoInputRef.value.value = null;
}
</script>

<template>
  <!-- Layout: columna foto de ancho fijo + info de cuenta flex-grow -->
  <div class="flex flex-col sm:flex-row gap-5 pt-3">

    <!-- =========================================================
         Columna Foto de Perfil — ancho fijo, compacta
    ========================================================== -->
    <div class="flex-shrink-0 flex flex-col items-center gap-2.5 w-full sm:w-40">

      <!-- Avatar + zona Drag & Drop -->
      <div
        class="relative group cursor-pointer rounded-full transition-all duration-300"
        :class="isDragging ? 'ring-4 ring-indigo-400 ring-offset-2 scale-105' : ''"
        @dragover="onDragOver"
        @dragleave="onDragLeave"
        @drop="onDrop"
        @click="selectNewPhoto"
        title="Haz clic o arrastra una imagen"
      >
        <!-- Avatar circular — 88px -->
        <div
          class="w-[88px] h-[88px] rounded-full overflow-hidden border-2 shadow-md flex items-center justify-center select-none"
          :class="avatarSrc
            ? 'border-indigo-500'
            : 'border-gray-300 bg-gradient-to-br from-slate-700 to-slate-900'"
        >
          <img
            v-if="avatarSrc"
            :src="avatarSrc"
            class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110"
            alt="Foto de perfil"
          />
          <span v-else class="text-white text-3xl font-bold select-none">
            {{ userInitial }}
          </span>
        </div>

        <!-- Overlay cámara -->
        <div
          class="absolute inset-0 rounded-full bg-black/50 flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300"
        >
         <!----- <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
              d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316z" />
            <path stroke-linecap="round" stroke-linejoin="round"
              d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0zM18.75 10.5h.008v.008h-.008V10.5z" />
          </svg>  --->
          <span class="text-white text-[9px] font-medium mt-0.5 leading-none">
            {{ isDragging ? "Suelta" : "Cambiar" }}
          </span>
        </div>

        <!-- Loader -->
        <div
          v-if="isUploading || isDeleting"
          class="absolute inset-0 rounded-full bg-black/60 flex items-center justify-center"
        >
         <!---- <svg class="w-6 h-6 text-white animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
          </svg> -->
        </div>
      </div>

      <!-- Input file oculto -->
      <input
        type="file"
        class="hidden"
        ref="photoInputRef"
        accept="image/jpeg,image/png,image/webp"
        @change="onFileChange"
      />

      <!-- Hint -->
      <p class="text-[10px] text-gray-400 text-center leading-tight">
        JPG, PNG, WebP · 2 MB máx.
      </p>

      <!-- Mensajes de estado -->
      <transition name="fade">
        <div
          v-if="uploadError"
          class="w-full flex items-start gap-1 px-2 py-1.5 bg-red-50 border border-red-200 rounded-md text-red-700 text-[10px] leading-snug"
        >
          <svg class="w-3 h-3 mt-px shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" clip-rule="evenodd"/>
          </svg>
          {{ uploadError }}
        </div>
      </transition>

      <transition name="fade">
        <div
          v-if="uploadSuccess"
          class="w-full flex items-center gap-1 px-2 py-1.5 bg-green-50 border border-green-200 rounded-md text-green-700 text-[10px] leading-snug"
        >
          <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5z" clip-rule="evenodd"/>
          </svg>
          Foto actualizada.
        </div>
      </transition>

      <!-- Botones de acción -->
      <div class="flex flex-col w-full gap-1">

        <!-- Preview pendiente: Guardar / Cancelar -->
        <template v-if="tieneFotoPendiente">
          <button
            type="button"
            :disabled="isUploading"
            class="w-full flex items-center justify-center gap-1 px-2 py-1.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-semibold rounded-md shadow-sm transition-all duration-200 text-[11px]"
            @click="subirFoto"
          >
            <svg v-if="!isUploading" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
            </svg>
            <svg v-else class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            {{ isUploading ? "Subiendo..." : "Guardar foto" }}
          </button>

          <button
            type="button"
            :disabled="isUploading"
            class="w-full px-2 py-1.5 bg-gray-100 hover:bg-gray-200 disabled:opacity-60 text-gray-600 font-medium rounded-md transition-colors duration-200 text-[11px]"
            @click="cancelarSeleccion"
          >
            Cancelar
          </button>
        </template>

        <!-- Sin preview: botones normales -->
        <template v-else>
          <button
            type="button"
            class="w-full flex items-center justify-center gap-1 px-2 py-1.5 bg-slate-700 hover:bg-slate-600 text-white font-medium rounded-md shadow-sm transition-all duration-200 text-[11px]"
            @click="selectNewPhoto"
          >
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316z"/>
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0zM18.75 10.5h.008v.008h-.008V10.5z"/>
            </svg>
            Cambiar foto
          </button>

          <button
            v-if="tieneFotoGuardada"
            type="button"
            :disabled="isDeleting"
            class="w-full flex items-center justify-center gap-1 px-2 py-1.5 bg-red-50 hover:bg-red-100 disabled:opacity-60 text-red-600 font-medium rounded-md border border-red-200 transition-all duration-200 text-[11px]"
            @click="eliminarFoto"
          >
             <svg v-if="!isDeleting" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
            </svg> 
            <svg v-else class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>   
            {{ isDeleting ? "Eliminando..." : "Eliminar foto" }}
          </button>
        </template>
      </div>
    </div>

    <!-- =========================================================
         Columna Información de Cuenta — ocupa el espacio restante
    ========================================================== -->
    <div class="flex-1 min-w-0">
      <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <h4 class="text-sm font-semibold mb-4 text-gray-800 border-b pb-2.5 flex items-center gap-2">
         <!---- <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
              d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0zM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
          </svg> --->
          Información de Cuenta
        </h4>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

          <!-- Nombre -->
          <div class="mt-2">
            <InputLabel for="name" value="Nombre Completo" />
            <TextInput
              id="name"
              :modelValue="form.name"
              type="text"
              class="w-full bg-gray-50 "
              readonly
            />
          </div>

          <!-- Email -->
          <div class="mt-2">
            <InputLabel for="email" value="Correo Electrónico" />
            <TextInput
              id="email"
              :modelValue="form.email"
              type="email"
              class="w-full bg-gray-50  "
              readonly
            />
          </div>

          <!-- Estado de cuenta -->
          <div class="sm:col-span-2 flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200">
            <div>
              <InputLabel value="Estado de la Cuenta" />
              <p class="text-xs text-gray-400 mt-0.5">Modificable desde la gestión del usuario</p>
            </div>
            <div class="flex items-center space-x-2.5">
              <span
                class="text-xs font-medium transition-colors duration-300"
                :class="form.estado_cuenta === 'bloqueado' ? 'text-red-600' : 'text-gray-400'"
              >
                Bloqueado
              </span>
              <CustomSwitch
                :modelValue="form.estado_cuenta === 'disponible'"
                :disabled="true"
              />
              <span
                class="text-xs font-medium transition-colors duration-300"
                :class="form.estado_cuenta === 'disponible' ? 'text-green-600' : 'text-gray-400'"
              >
                Disponible
              </span>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Transición suave para mensajes de estado */
.fade-enter-active,
.fade-leave-active {
  transition: all 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
