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
import DialogModal from "@/Components/DialogModal.vue";
import DialogModalB from "@/Components/DialogModalB.vue";
import TableFilter from "@/Components/TableComponent.vue";

const props = defineProps({
  errors: Object,
  mesa: Object,
  lista: Array,
  device_relacionado: Array,
});

const setupKey = ref(null);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);

const copied = ref(false);

const form = useForm({
  codigo_dispositivo: 0,
  codigo_mesa: null,
});
// interface ComponentOptions {
//   mounted?(this: ComponentPublicInstance): void
//   console.log("mounted");
// }
const onloadList = () => {
  console.log("mensamounted", props.device_relacionado);
  console.log("ss", checkedListDevice);

  for (let item of props.device_relacionado) {
    checkedListDevice.value.push(item.id);
  }
};
const cargarDispositivos = () => {
  console.log("disp", props.dispositivos);
  listDevices.value = props.dispositivos.map((item) => {
    return {
      value: item.codigo_dispositivo,
      label: item.codigo_dispositivo + " " + item.nombre,
    };
  });
};
// onMounted(() => {
//   onloadList();
//   cargarDispositivos();
// });

const showModal = (id) => {
  console.log("selectid", id);
  form.codigo_mesa = id;
  setupKey.value = null;
  // confirmVincularSilla.value = true;
};

const closeModal = () => {
  form.reset();
};

const submit = () => {
  console.log("lis", checkedListDevice);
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
// const submitGenerate = () => {
//     form.post(route('link_code.generate'),form,{
//         preserveState: false,
//         onSuccess: () => showSweetMessage(true),
//         onError: () => showSweetMessage(false),
//     });
// }
const showSweetMessage = (estado) => {
  Sweetpage_message.show_message_alert(estado);
};

const submitGenerate = () => {
  return axios.post(route("link_code.generate"), form).then((response) => {
    console.log("res", response);
    setupKey.value = response.data.code;
  });
};
const reloadPage = () => {
  router.get(route("mesa.dispositivos", props.mesa.slug));

  //location.reload();
  // this.inertia.reload();
};
</script>
<template>
  <AppLayout title="Mesa silla">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mesa - Silla</h2>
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
          <div><h3 class="card-title">Mesa - Sillas</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div class="mt-4">
          <div class="h4 mb-0">Mesa</div>
          <hr class="mt-0 mb-2" />
        </div>
        <div>
          <p class="m-0"><b>Código:</b> {{ props.mesa.codigo }}</p>
          <p class="m-0"><b>Descripción:</b> {{ props.mesa.descripcion }}</p>
          <p class="m-0"><b>Max. jugadores:</b> {{ props.mesa.max_jugadores }}</p>
        </div>
        <div class="mt-4">
          <div class="h4 mb-0">Sillas</div>
          <hr class="mt-0 mb-2" />
        </div>
        <div class="row">
          <div class="col-md-12 mb-3">
            <TableFilter
              ref="compTablaFiltro"
              :headers="[
                {
                  key: 'codigo',
                  label: 'Código',
                },
                {
                  key: 'nro_silla',
                  label: 'Nro. Silla',
                },
                {
                  key: 'orden',
                  label: 'Orden',
                },
                {
                  key: 'dispositivo:codigo_dispositivo',
                  label: 'Dispositivo',
                },
                {
                  key: 'estado_silla',
                  label: 'Estado',
                },
              ]"
              :fetch-url="'/admin/mesa-sillas-paginar/' + props.mesa.slug"
              model-key="data"
            >
              <template #cells="{ key, item, value }">
                <span v-if="key === 'dispositivo:codigo_dispositivo'"
                  ><span
                    class="badge text-dark fs-6 text-capitalize"
                    style="background: #4cbb17; font-family: math"
                    v-if="item.dispositivo != null"
                    >Cod.: {{ item.dispositivo.codigo_dispositivo }} | Nombre:
                    {{ item.dispositivo.nombre }}</span
                  >
                  <span
                    class="badge text-dark fs-6 text-capitalize"
                    style="background: gray; font-family: math"
                    v-else
                    >{{ "Ninguno" }}</span
                  ></span
                >
                <span v-else-if="key === 'estado_silla'">
                  <span
                    class="badge bg-danger text-dark fs-6 text-capitalize"
                    style="background: gray; font-family: math"
                    v-if="item.estado_silla == 'ocupado'"
                    >{{ item.estado_silla }}</span
                  >
                  <span
                    class="badge text-dark fs-6 text-capitalize"
                    style="background: #4cbb17; font-family: math"
                    v-else
                    >{{ item.estado_silla }}</span
                  >
                </span>
                <span v-else>
                  {{ value }}
                </span>
              </template>
            </TableFilter>
          </div>
        </div>

        <!-- <PrimaryButton type="buttom" @click="submit()" >
                        Guardar
                    </PrimaryButton> -->
        <CancelButton :href="route('mesa.listar')">
          <i class="fas fa-reply"></i> &nbsp Salir
        </CancelButton>
      </div>
    </div>

    <!-- Modal -->
    <div
      class="modal fade"
      id="exampleModal"
      tabindex="-1"
      aria-labelledby="exampleModalLabel"
      aria-hidden="true"
    >
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="exampleModalLabel">Vincular Dispositivo</h1>
            <button
              type="button"
              class="btn-close"
              data-bs-dismiss="modal"
              aria-label="Close"
            ></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-md-12 mb-3">
                <form @submit.prevent="submitGenerate">
                  <PrimaryButton type="submit">
                    Generar código de vinculación
                  </PrimaryButton>
                </form>
                <div class="col-12 mb-1">
                  <div class="py-2">
                    <label for="">Código generado</label>
                    <p>{{ setupKey }}</p>
                    <button
                      v-if="setupKey != null"
                      class="btn btn-primary btn-sm mb-1"
                      @click="copyToClipboard"
                    >
                      <i class="fas fa-copy"></i> Copiar Código
                    </button>
                    <p class="text-success" v-if="copied">Código copiado!</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Close
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
/* require('@vueform/multiselect/themes/default.css'); */
.contador {
  width: 2rem;
}
.input-file {
  width: 100%;
}
.btn-cancelar {
  margin-left: 3px;
}
</style>
