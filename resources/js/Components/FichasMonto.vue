<template>
  <div class="chip-config-container pb-4">
    <!-- <h2> {{ titulo }}  </h2> -->
    <div class="d-flex justity-content-end mt-4">
      <div class="d-flex gap-2 mb-2 align-items-center">
        <button class="btn btn-success btn-sm text-white" @click="showModal">
          <i class="fas fa-plus"></i> &nbsp;Crear
        </button>
        <div class="dropdown">
          <button
            class="btn btn-secondary btn-sm dropdown-toggle"
            type="button"
            data-bs-toggle="dropdown"
            aria-expanded="false"
          >
            Ordenar por <i class="fas fa-chevron-down"></i>
          </button>
          <ul class="dropdown-menu">
            <li>
              <a class="dropdown-item" @click="ordenarPor('monto', 'asc')"
                >Monto ascendente
              </a>
            </li>
            <li>
              <a class="dropdown-item" @click="ordenarPor('monto', 'desc')">
                Monto descendente
              </a>
            </li>
            <li>
              <a class="dropdown-item" @click="ordenarPor('created_at', 'asc')"
                >Fecha de registro</a
              >
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="chips-wrapper p-2 mt-2">
      <div class="row">
        <div class="col-md-12 mb-2">
          <h3 class="p-2 mx-4 subtitulo">Montos para {{ textSubtitulo }}</h3>
        </div>

        <div class="col-12 col-md-12 mb-3">
          <div class="d-flex mx-4 flex-wrap gap-3 justify-content-start content-ficha">
            <div v-for="moneda in monedas" :key="moneda.id" class="chip-item me-2 mb-2">
              <Ficha :value="moneda.monto" :color="moneda.color" />
              <div class="chip-actions mt-1">
                <button
                  @click="edit_moneda(moneda)"
                  class="btn btn-success btn-sm text-white me-1"
                  type="button"
                >
                  <i class="fas fa-edit"></i>
                </button>
                <button
                  @click="delete_moneda(moneda.id)"
                  class="btn btn-danger btn-sm text-white"
                  type="button"
                >
                  <i class="fas fa-trash-alt"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <ModalAgregarFicha
    :tipo="tipo"
    v-model="mostrarModal"
    :title="titulo_modal"
    :moneda="moneda_selec"
    :urlAccion="urlAccion"
    @submit="guardarFicha"
    @close="cancelarModal"
    :validarMontoDuplicado="validarMontoDuplicado"
  />
</template>

<script setup>
import { ref, computed } from "vue";
import { Head, router, useForm as useFormInertia } from "@inertiajs/vue3";
import Ficha from "./Ficha.vue";
import ModalAgregarFicha from "../Components/ModalFicha.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import { useField, useForm } from "vee-validate";
import Constantes from "@/Pages/Utils/Constantes/Constantes";
import { toTypedSchema } from "@vee-validate/zod";
import { z } from "zod";

const vsVista = toTypedSchema(
  z.object({
    id: z.number(),
    monto: z.string().trim().min(1, Constantes.MENSAJE_VALIDACION.REQUERIDO),
    color: z.string().trim().min(1, Constantes.MENSAJE_VALIDACION.REQUERIDO),
  })
);

const props = defineProps({
  tipo: {
    type: String,
    default: ''
  },
  monedas: Array,
  monedas_opuestas: Array,
  titulo: {
    type: String,
    required: true,
  },
});

const url_page = {
  index: "monedas_predefinidas.index",
  create: "monedas_predefinidas.create",
  edit: "monedas_predefinidas.edit",
  delete: "monedas_predefinidas.delete",
};

const url_page_monedas = {
  store: "monedas_predefinidas.store",
  update: "monedas_predefinidas.update",
};
const form = useFormInertia({
  id: props.monedas?.id ?? 0,
  color: props.monedas?.color ?? "#000000",
  monto: props.monedas?.monto ?? 0,
  tipo: props.tipo,
  retiro_ingreso: false,
});
const { handleSubmit, errors } = useForm({
  validationSchema: vsVista,
  initialValues: form.data(),
});

const ModalHeadertitle = "Monto Para:";

const mostrarModal = ref(false);
var moneda_selec = ref(null);
var urlAccion = ref(null);

const check1 = ref(null);
const moneda1 = ref(null);
const titulo_modal = ref('');
const defineAccionTituloModal = (accion) => {
  return accion + (
    props.tipo == "ingreso" ? ModalHeadertitle + " Agregar" : ModalHeadertitle + " Retirar"
  );
}


function guardarFicha(data) {
  console.log("Datos enviados:", data);
}
function cancelarModal() {
  console.log("Modal cerrado sin guardar");
}

function showModal() {
  mostrarModal.value = true;
  urlAccion.value = url_page_monedas.store;
  titulo_modal.value= defineAccionTituloModal('Crear ');
}

const ordenarPor = (campo, direccion = "asc") => {
  router.get(route(url_page.index), {
    orden: direccion,
    campo: campo,
  });
};

const textSubtitulo = computed(() => {
  return props.tipo === "ingreso" ? "Agregar" : "Retirar";
});

function validarMontoDuplicado(moneda, check, color) {
  let monto = Number(moneda);
  let estadoCheck = check;

  const normalizarColor = (c) => (c || "").trim().toLowerCase();
  const existeEnLista = (lista, key, valor, normalizar = false) => {
    return lista.some((m) => {
      const valLista = m[key];
      if (normalizar) {
        return normalizarColor(valLista) === normalizarColor(valor);
      }
      return valLista === valor;
    });
  };

  const yaExisteEnActual = existeEnLista(props.monedas, "monto", monto);
  const yaExisteEnOpuesto = existeEnLista(props.monedas_opuestas, "monto", monto);

  const yaExisteColorEnActual = existeEnLista(props.monedas, "color", color, true);
  const yaExisteColorEnOpuesto = existeEnLista(
    props.monedas_opuestas,
    "color",
    color,
    true
  );

  let actual;

  if (!estadoCheck) {
    actual = yaExisteEnActual ? "no_registrar_actual" : "registrar_actual";
  } else {
    actual =
      yaExisteEnActual || yaExisteColorEnActual
        ? "no_registrar_actual"
        : "registrar_actual";
  }

  let opuesto = "";
  if (estadoCheck) {
    opuesto =
      yaExisteEnOpuesto || yaExisteColorEnOpuesto
        ? "no_registrar_opuesto"
        : "registrar_opuesto";
  }

  const tipoOpuesto = props.tipo === "ingreso" ? "RETIRO" : "INGRESO";

  const tipoActual = props.tipo.toUpperCase();
  const tipoOpuestoM = tipoOpuesto.toUpperCase();

  if (yaExisteEnActual && !estadoCheck) {
    return {
      estado: true,
      mensaje: `El monto ${monto} ya está registrado en tipo ${tipoActual}. No se puede duplicar.`,
      actual: actual,
      opuesto: opuesto,
    };
  }
  if (
    !yaExisteEnOpuesto &&
    !yaExisteEnActual &&
    estadoCheck &&
    !yaExisteColorEnOpuesto &&
    !yaExisteColorEnActual
  ) {
    return {
      estado: true,
      mensaje: `Registro normal`,
      actual: actual,
      opuesto: opuesto,
    };
  }
  if (!yaExisteEnActual && yaExisteEnOpuesto && estadoCheck) {
    return {
      estado: false,
      mensaje: `El monto ${monto} ya existe en el tipo ${tipoOpuestoM}, solo se registrará en el tipo ${tipoActual}. ¿Deseas continuar?`,
      actual: actual,
      opuesto: opuesto,
    };
  }
  if (yaExisteEnActual && !yaExisteEnOpuesto && estadoCheck) {
    return {
      estado: false,
      mensaje: `El monto ${monto} ya existe en el tipo ${tipoActual},
                  solo se registrará en el tipo ${tipoOpuestoM}. ¿Deseas continuar?`,
      actual: actual,
      opuesto: opuesto,
    };
  }
  if(yaExisteEnActual && yaExisteEnOpuesto && estadoCheck) {
      return {
        estado: false,
        mensaje: `El monto ${monto} ya está registrado tanto en el tipo ${tipoOpuestoM}
             como en el tipo ${tipoActual}. Debe cambiar el monto obligatoriamente para continuar.`,
        actual:actual,
        opuesto:opuesto,
        btnConfirm:false
      };
  }

  //color
  if (yaExisteColorEnActual && !yaExisteColorEnOpuesto && estadoCheck) {
    return {
      estado: false,
      mensaje: `El color ${color} ya existe en el tipo ${tipoActual},
                    solo se registrará en el tipo ${tipoOpuestoM}. ¿Deseas continuar?`,
      actual: actual,
      opuesto: opuesto,
    };
  }

  if(!yaExisteColorEnActual && yaExisteColorEnOpuesto && estadoCheck){
      return {
        estado: false,
        mensaje: `El color ${color} ya existe en el tipo ${tipoOpuestoM}, 
                  solo se registrará en el tipo ${tipoActual}. ¿Deseas continuar?`,
      actual: actual,
      opuesto: opuesto,
    };
  }
  if(yaExisteColorEnOpuesto && yaExisteColorEnOpuesto && estadoCheck){
      return {
        estado: false,
        mensaje: `El color ${color} ya está registrado tanto en el tipo ${tipoOpuestoM}
             como en el tipo ${tipoActual}. Debe cambiar el color obligatoriamente para continuar.`,
        actual:actual,
        opuesto:opuesto,
        btnConfirm:false

      };
  }

  return {
    estado: true,
    mensaje: `Registro normal`,
    actual: actual,
    opuesto: opuesto,
  };
}

const edit_moneda = (moneda) => {
  moneda_selec.value = moneda;
  mostrarModal.value = true;
  urlAccion.value = url_page_monedas.update;
  titulo_modal.value= defineAccionTituloModal('Editar ');

};

const delete_moneda = async (id) => {
  let resp = await Sweetpage_message.delete_register_confirmation();
  if (resp) {
    router.post(
      route(url_page.delete),
      {
        id: id,
      },
      {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
      }
    );
  }
};
const showSweetMessage = (estado) => {
  Sweetpage_message.show_message_alert(estado);
};
</script>

<style scoped>
.subtitulo {
  font-weight: 600;
  font-size: 1.3rem;
}
.content-ficha {
  max-height: 480px;
  overflow: auto;
}
h2 {
  margin-top: 0;
  margin-bottom: 20px;
  font-size: 1.5em;
  color: #333;
}

.chips-wrapper {
  border: 1px solid #ccc;
  border-radius: 8px;
}

.chip-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-bottom: 10px;
}

.chip-actions {
  display: flex;
  gap: 5px;
  margin-top: 10px;
}

.action-button {
  background-color: transparent;
  border: 1px solid;
  border-radius: 4px;
  padding: 8px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.2s, border-color 0.2s;
  width: 40px;
  height: 40px;
}

.edit-button {
  color: #007bff;
  border-color: #007bff;
}

.edit-button:hover {
  background-color: #e6f2ff;
}

.delete-button {
  color: #dc3545;
  border-color: #dc3545;
}

.delete-button:hover {
  background-color: #ffe6e9;
}

.action-button .icon {
  width: 20px;
  height: 20px;
}

.add-new-chip-item {
  margin-left: auto;
  display: flex;
  align-items: center;
  justify-content: center;
  align-self: flex-start;
  flex-shrink: 0;
  padding-left: 20px;
}

.add-chip-button {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background-color: #f8f9fa;
  border: 1px dashed #ccc;
  border-radius: 8px;
  padding: 20px;
  cursor: pointer;
  font-size: 1em;
  color: #666;
  text-align: center;
  width: 150px;
  height: 150px;
  transition: background-color 0.2s, border-color 0.2s;
}

.add-chip-button:hover {
  background-color: #e9ecef;
  border-color: #aaa;
}

.add-chip-button .plus-icon {
  width: 40px;
  height: 40px;
  margin-bottom: 10px;
  color: #666;
}

@media (max-width: 768px) {
  .chips-wrapper {
    justify-content: center;
  }

  .add-new-chip-item {
    margin-left: unset;
    width: 100%;
    order: 1;
    padding-left: 0;
    margin-top: 20px;
  }

  .add-chip-button {
    width: 100%;
    height: 120px;
  }
}

@media (max-width: 480px) {
  .chip-item {
    width: 40%;
    margin-bottom: 20px;
  }
}
@media (max-width: 412px) {
  .chip-item {
    width: 100%;
    margin-bottom: 20px;
  }
}
</style>
