<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import { ref, reactive, onMounted } from "vue";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";

const props = defineProps({
  errors: Object,
  mesa: Object,
  dispositivos: Array,
  device_relacionado: Array,
});

const setupKey = ref(null);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);

const copied = ref(false);

const form = useForm({
  codigo_dispositivo: 0,
  codigo_mesa: props.mesa.codigo,
});
const onloadList = () => {

  for (let item of props.device_relacionado) {
    checkedListDevice.value.push(item.id);
  }
};
const cargarDispositivos = () => {
  listDevices.value = props.dispositivos.map((item) => {
    return {
      value: item.codigo_dispositivo,
      label: item.codigo_dispositivo + " " + item.nombre,
    };
  });
};
onMounted(() => {
  onloadList();
  cargarDispositivos();
});

const submit = () => {
  router.post(
    route("mesa.estore_dispositivo"),
    {
      mesa_id: props.mesa.id,
      selected_dispositivos: checkedListDevice.value,
    },
    {
      preserveState: false,
      onSuccess: () => showSweetMessage(true),
      onError: () => showSweetMessage(false),
    }
  );
};
const showSweetMessage = (estado) => {
  Sweetpage_message.show_message_alert(estado);
};

const submitGenerate = () => {
  return axios.post(route("link_code.generate"), form).then((response) => {
    setupKey.value = response.data.code;
  });
};
const reloadPage = () => {
  router.get(route("mesa.dispositivos", props.mesa.slug));
};
const copyToClipboard = async () => {
  try {
    await navigator.clipboard.writeText(setupKey.value);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000); // Mensaje de copiado desaparece después de 2 segundos
  } catch (err) {
    console.error("Error al copiar al portapapeles: ", err);
  }
};
</script>
<template>
  <AppLayout title="Mesa dispositivos">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Mesa - Dispositivos
      </h2>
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
          <div><h3 class="card-title">Mesa - Dispositivos</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div>
          <div class="h4 mb-0">Mesa</div>
          <hr class="mt-0 mb-2" />
        </div>
        <div>
          <p class="m-0"><b>Código:</b> {{ props.mesa.codigo }}</p>
          <p class="m-0"><b>Descripción:</b> {{ props.mesa.descripcion }}</p>
          <p class="m-0"><b>Max. jugadores:</b> {{ props.mesa.max_jugadores }}</p>
        </div>
        <div class="row mt-4">
          <div class="col-md-12 mb-3">
            <div>
              <div class="h4 mb-0">Generar código de vinculación</div>
              <hr class="mt-0 mb-2" />
            </div>
            <form @submit.prevent="submitGenerate">
              <PrimaryButton type="submit" title="Generar código de vinculación"><i class="fas fa-magic" ></i>&nbsp; Generar</PrimaryButton>
            </form>
            <div class="col-12 mb-1">
              <div class="py-2 d-flex align-items-center gap-2 flex-wrap">
                <label for="" class="mb-0"><b>Código generado:</b></label>
                <p class="mb-0">{{ setupKey }}</p>
                <button
                  v-if="setupKey != null"
                  class="btn btn-primary btn-sm mb-1"
                  @click="copyToClipboard"
                  title="Copiar Código"
                >
                  <i class="fas fa-copy"></i>
                </button>
                <p class="text-success mb-0" v-if="copied">Código copiado!</p>
              </div>
            </div>
          </div>
          <div class="col-md-12 mb-3">
            <div>
              <div class="h4 mb-0">Dispositivos Vinculados</div>
              <hr class="mt-0 mb-2" />
            </div>
            <div class="table-responsive">
              <table class="table table-sm table-hover table-align-fix">
                <colgroup>
                  <col style="width: 50px" />
                  <!-- Columna checkbox -->
                  <col style="width: 120px" />
                  <!-- Columna código -->
                  <col />
                  <!-- Columna nombre -->
                </colgroup>
                <thead>
                  <tr>
                    <th class="text-center"></th>
                    <th class="text-start">Código</th>
                    <th class="text-start">Nombre</th>
                    <th class="text-start">Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="(item, index) in device_relacionado" :key="index">
                    <tr v-if="item.mesa_id == props.mesa.id">
                      <td class="text-center">
                        <input
                          class="form-check-input m-0 mx-auto d-block"
                          :disabled="item.mesa_id != null"
                          type="checkbox"
                          :value="item.id"
                          :id="item.codigo_dispositivo"
                          v-model="checkedListDevice"
                        />
                      </td>
                      <td class="text-start">{{ item.codigo_dispositivo }}</td>
                      <td class="text-start">{{ item.nombre }}</td>
                      <td class="text-start">{{ item.estado_dispositivo }}</td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <PrimaryButton type="buttom" @click="reloadPage()" title="Actualizar dispositivos vinculados">
          <i class="fas fa-sync-alt"></i>&nbsp; Actualizar
        </PrimaryButton>

        <!-- <PrimaryButton type="buttom" @click="submit()" >
                        Guardar
                    </PrimaryButton> -->
        <CancelButton :href="route('mesa.listar')">
          <i class="fas fa-reply"></i> &nbsp; Salir
        </CancelButton>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
/* require('@vueform/multiselect/themes/default.css'); */
.contador {
  width: 2rem;
}
.table-align-fix {
  border-collapse: separate;
  border-spacing: 0;
}

.table-align-fix th,
.table-align-fix td {
  padding: 0.75rem 0.5rem; /* Ajusta según necesidad */
  vertical-align: middle; /* Alineación vertical */
  text-align: left; /* Alineación horizontal */
}

/* Asegurar mismo padding en th y td */
.table-align-fix thead th {
  padding-top: 0.85rem;
  padding-bottom: 0.85rem;
}

/* Centrar solo el checkbox */
.table-align-fix .form-check-input {
  display: block;
  margin: 0 auto;
}
</style>
