<script setup>
import { useForm as useFormInertia,router } from "@inertiajs/vue3";
import SweetAlertMessage from "@/Components/js/SweetAlertMessage.js";
import { ref, onMounted, watch, nextTick } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({
  configuracionFichaMonto: Object,
  configuracionN8NUrl: Object,
  urlAccion: String,
  errors: Object,
});

const url_page = {
  update: "configuracion.update",
};

const title = "Configuraciones Generales";

const formMonto = useFormInertia({
  ficha_monto_id: props.configuracionFichaMonto?.id ?? null,
  monto_maximo: props.configuracionFichaMonto?.valor ?? 1000,
  n8n_url_id: props.configuracionN8NUrl?.id ?? null,
  url: props.configuracionN8NUrl?.valor ?? '',
});

const actualizarMonto = () => {
  formMonto.post(route(url_page.update), {
    preserveState: true,
    onSuccess: (respuesta) => {
      //   console.log("respuesta ... ",respuesta);
      if (typeof respuesta.props.mensaje != "undefined") {
        SweetAlertMessage.mostrarMensajeAlerta(true, respuesta.props.mensaje);
      }
      reloadPage();
    },
    onError: (error) => {
      /// SweetAlertMessage.mostrarMensajeAlerta(false, 'Error al actualizar monto');
    },
  });
};
const reloadPage = () => {
  router.get(route("configuracion.index"));
};
onMounted(() => {
  console.log("monto tope ", props.configuracionFicha);
});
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
        <form @submit.prevent="actualizarMonto" class="mb-4">
          <div class="col-md-2 col-12">
            <label for="monto" class="form-label">Monto tope ficha</label>

            <div class="input-group mb-3">
              <input
                type="number"
                v-model="formMonto.monto_maximo"
                class="form-control"
                placeholder="Monto Máximo"
                aria-label="monto"
                aria-describedby="button-addonmonto"
              />

            </div>
            <div v-if="formMonto.errors.monto_maximo" class="text-danger mt-1">
              {{ formMonto.errors.monto_maximo }}
            </div>
          </div>
          <div class="col-md-10 col-12">
            <label for="monto" class="form-label">N8N Url</label>

            <div class="input-group mb-3">
              <input
                type="text"
                v-model="formMonto.url"
                class="form-control"
                placeholder="Url"
                aria-label="url"
                aria-describedby="button-addonmonto"
              />


            </div>
            <div v-if="formMonto.errors.url" class="text-danger mt-1">
              {{ formMonto.errors.url }}
            </div>
          </div>
          <button
                :disabled="formMonto.processing"
                class="btn btn-success mx-1 text-white"
                id="button-addonmonto"
              >
                Guardar
              </button>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
