<script setup>
import { useForm as useFormInertia,router } from "@inertiajs/vue3";
import SweetAlertMessage from "@/Components/js/SweetAlertMessage.js";
import { ref, onMounted, watch, nextTick } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({
  configuracion: Object,
  urlAccion: String,
  errors: Object,
});

const url_page = {
  update: "configuracion.update",
};

const title = "Configuraciones Generales";

const formMonto = useFormInertia({
  id: props.configuracion?.id ?? null,
  monto_ficha_tope: props.configuracion?.monto_ficha_tope ?? 1000,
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
  console.log("monto tope ", props.configuracion);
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
          <div class="col-md-4 col-12">
            <label for="monto" class="form-label">Monto tope ficha</label>

            <div class="input-group mb-3">
              <input
                type="number"
                v-model="formMonto.monto_ficha_tope"
                class="form-control"
                placeholder="monto"
                aria-label="monto"
                aria-describedby="button-addonmonto"
              />

              <button
                :disabled="formMonto.processing"
                class="btn btn-success mx-1 text-white"
                id="button-addonmonto"
              >
                Guardar
              </button>
            </div>
            <div v-if="formMonto.errors.monto_ficha_tope" class="text-danger mt-1">
              {{ formMonto.errors.monto_ficha_tope }}
            </div>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
