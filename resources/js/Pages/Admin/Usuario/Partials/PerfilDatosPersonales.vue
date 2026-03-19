<script setup>
import { ref, computed,onMounted } from "vue";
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
function showMensaje(texto){
    Swal.fire({
                confirmButtonColor: '#000000',
                title: "Éxito!",
                text: texto,
                icon: "success",
                type: "success"
            })
}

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
      showMensaje("Actualizado Correctamente");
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
      showMensaje("Foto eliminada correctamente");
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
  <div class="flex flex-col lg:flex-row gap-8 py-4">
    <!-- =========================================================
         Sección de Foto de Perfil (Área de Carga)
    ========================================================== -->
    <div class="w-full lg:w-72 flex-shrink-0">
      <div class="bg-gray-50/50 rounded-2xl border border-dashed border-gray-300 p-6 transition-all duration-300 hover:border-indigo-400 group relative"
           :class="{ 'border-indigo-500 bg-indigo-50/30 ring-2 ring-indigo-500/20': isDragging }"
           @dragover="onDragOver"
           @dragleave="onDragLeave"
           @drop="onDrop"
           @click="selectNewPhoto"  v-if="jugador!=null">
        
        <div class="flex flex-col items-center text-center">
          <!-- Avatar Preview -->
          <div class="relative mb-4">
            <div class="w-28 h-28 rounded-2xl overflow-hidden border-4 border-white shadow-xl flex items-center justify-center bg-slate-800 transition-transform duration-500 group-hover:scale-105">
              <img v-if="avatarSrc" 
                   :src="avatarSrc" 
                   class="w-full h-full object-cover" 
                   alt="Preview" />
              <span v-else class="text-white text-4xl font-bold select-none">
                {{ userInitial }}
              </span>
            </div>
            
            
          </div>

          <!-- Upload Instructions -->
          <div class="space-y-1">
            <p class="text-sm font-semibold text-slate-700">
              {{ isDragging ? '¡Suéltala ahora!' : 'Haz clic o arrastra una imagen' }}
            </p>
            <p class="text-[11px] text-slate-500">
              JPG, PNG o WebP hasta 2MB
            </p>
          </div>
        </div>

        <!-- Input file oculto -->
        <input
          type="file"
          class="file-hidden"
          ref="photoInputRef"
          accept="image/jpeg,image/png,image/webp"
          @change="onFileChange"
        />   
      </div>

      <!-- Mensajes de estado -->
    

      <!-- Botones de Acción (Compactos) -->
      <div class="mt-5 grid grid-cols-2 gap-2">
        <template v-if="tieneFotoPendiente">
        <!----  <button @click="subirFoto" :disabled="isUploading" class="col-span-2 flex items-center justify-center gap-2 py-2 bg-indigo-600 hover:bg-indigo-700 text-gray-900 rounded-lg text-xs font-semibold transition-all shadow-sm active:scale-95 disabled:opacity-50">
            {{ isUploading ? 'Subiendo...' : 'Guardar Foto' }}
          </button> --->

          <button
               @click="subirFoto" :disabled="isUploading" 
            class="btn btn-success btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-check"></i> &nbsp;  {{ isUploading ? 'Subiendo...' : 'Guardar Foto' }}
          </button>



          <button @click="cancelarSeleccion" :disabled="isUploading" 
          class="btn btn-danger btn-sm float-right text-white mx-2"
            type="button">
           <i class="fas fa-times"></i> &nbsp; Cancelar
          </button>

           

        </template>
        <template v-else-if="jugador!=null">
          <button @click="selectNewPhoto" class="flex items-center justify-center gap-1.5 py-1.5 px-3 bg-white border border-gray-200 text-slate-700 rounded-lg text-[11px] font-semibold hover:border-indigo-300 hover:text-indigo-600 transition-all shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
            Cambiar
          </button>
          <button v-if="tieneFotoGuardada" @click="eliminarFoto" :disabled="isDeleting" class="flex items-center justify-center gap-1.5 py-1.5 px-3 bg-rose-50 text-rose-600 rounded-lg text-[11px] font-semibold hover:bg-rose-100 transition-all border border-rose-100 disabled:opacity-50">
            <svg v-if="!isDeleting" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" /></svg>
            <svg v-else class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            
            {{ isDeleting ? '...' : 'Eliminar' }}
          </button>
        </template>
      </div>
    </div>

    <!-- =========================================================
         Información de Cuenta (Lado Derecho)
    ========================================================== -->
    <div class="flex-1">
      <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-4 py-4 border-b border-gray-50 bg-gray-50/30">
          <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
           
            Información de la Cuenta
          </h4>
        </div>

        <div class="px-4 space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Nombre -->
            <div class="space-y-1.5">
              <InputLabel for="name" value="Nombre Completo" class="text-slate-500 font-medium" />
              <TextInput
                id="name"
                :modelValue="form.name"
                type="text"
                class="w-full !bg-gray-50 border-gray-200 text-slate-700"
                readonly
              />
            </div>

            <!-- Email -->
            <div class="space-y-1.5">
              <InputLabel for="email" value="Correo Electrónico" class="text-slate-500 font-medium" />
              <TextInput
                id="email"
                :modelValue="form.email"
                type="email"
                class="w-full !bg-gray-50 border-gray-200 text-slate-700"
                readonly
              />
            </div>
          </div>

          <!-- Estado de cuenta -->
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-4 bg-slate-50 rounded-xl border border-slate-100 gap-4">
            <div class="space-y-0.5">
              <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Estado Operativo</span>
              <p class="text-xs text-slate-500">Solo administradores pueden modificar este estado.</p>
            </div>
            
            <div class="flex items-center gap-3 bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm">
              <span class="text-[11px] font-bold transition-all" :class="form.estado_cuenta === 'bloqueado' ? 'text-rose-600' : 'text-slate-300'">
                BLOQUEADO
              </span>
              <CustomSwitch
                :modelValue="form.estado_cuenta === 'disponible'"
                :disabled="true"
              />
              <span class="text-[11px] font-bold transition-all" :class="form.estado_cuenta === 'disponible' ? 'text-emerald-600' : 'text-slate-300'">
                ACTIVO
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: all 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(-4px); }


.file-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  overflow: hidden;
  pointer-events: none;
}

</style>
