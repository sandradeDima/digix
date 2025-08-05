<script setup>
import { Head, router, useForm as useFormInertia } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import LinkButton from "@/Components/LinkButton.vue";
import Constantes from "@/Pages/Utils/Constantes/Constantes";
 
import { computed, onMounted, reactive } from "vue";
import { toTypedSchema } from "@vee-validate/zod";
import { useField, useForm } from "vee-validate";
import { z } from "zod";
import Funciones from "@/Pages/Utils/Constantes/Funciones";
import SweetAlertMessage from "@/Components/js/SweetAlertMessage.js";
import { useAPIForm } from "@/Pages/Utils/useAPIForm.js";

const props = defineProps({
  errors: Object,
  
    datos: {
    motivoRetiro: {
      type: Object,
      default: () => {},
    },
  },

  urlAccion: {
    type: String,
    default: "",
  },
  form_accion: {
    type: String,
    default: "",
  },
  isEdit: {
    type: Boolean,
    default: false,
  },
  estado: {
    type: String,
    default: "",
  },
  onModal: {
    type: Boolean,
    default: false,
  },
});

const title = "Motivo Retiro";
const page = "motivos_retiro";
const url_page = {
  listar: page + ".index",
};

onMounted(() => {});

 const { motivoRetiro } = props.datos;
const form = useFormInertia({
  id: motivoRetiro?.id ?? 0,
  descripcion: motivoRetiro?.descripcion ?? "",
 
 
});

//Validación
const vsVista = toTypedSchema(
  z.object({
    id: z.number(),
    descripcion: z.string().trim().min(1, Constantes.MENSAJE_VALIDACION.REQUERIDO),
  
  })
);

//Inicializamos la data
const { handleSubmit, errors } = useForm({
  validationSchema: vsVista,
  initialValues: form.data(),
});

//Enlazamos con
const { value: id } = useField("id");
const { value: descripcion } = useField("descripcion");
 

const emit = defineEmits(["closeModal"]);
const submit = handleSubmit((values) => {
  form.id = values.id;
  form.descripcion = values.descripcion;
 

  if (props.onModal) {
    const formApi = useAPIForm({});
    formApi.post(route(props.urlAccion, { ...form.data(), jsonData: true }), {
      onSuccess: (data) => {
        console.log("respuesta", data);
        emit("closeModal");
      },
      onError: (error) => {
        console.log("error getTotalByCorral:", error);
      },
    });
  } else {
    form.post(route(props.urlAccion), {
      preserveState: true,
      onSuccess: (respuesta) => {
        
         if(typeof(respuesta.props.mensaje)!='undefined'){
             SweetAlertMessage.mostrarMensajeAlerta(true, respuesta.props.mensaje);
         }
      
      },
      onError: (respuesta) => {
        console.log("ff",form.errors);

        if (respuesta.mensaje){
              SweetAlertMessage.mostrarMensajeAlerta(false, respuesta.mensaje);
          }
      },
    });
  }
});

const colorGlobal = Constantes.COLOR_GLOBAL;
 
 
 
</script>
<template>
  <div class="col-md-12">
    <div class="card">
      <div class="card-header bg-default">
        <div class="form-row">
          <div class="col-md-6">
            <h3 class="card-title">{{ form_accion }} {{ title }}</h3>
          </div>
        </div>
      </div>
      <div class="card-body">
        <form @submit="submit">
          <div class="row">
            <div class="col-md-12 col-12">
              <div class="mb-3">
                <InputLabel for="descripcion" value="Descripción" />
                <TextInput id="descripcion" v-model="descripcion" type="text" />
                <InputError v-if="errors || form.errors.descripcion " class="mt-1" :message="errors.descripcion || form.errors.descripcion " />
              </div>
            </div>
             
             
          </div>
          
          <div class="d-flex gap-2">
            <slot name="boton-accion"></slot>
            <PrimaryButton
              type="submit"
              :claseStyle="colorGlobal.guardar"
              :class="{ 'opacity-25': form.processing }"
              :disabled="form.processing"
            >
              {{ isEdit ? "Actualizar" : "Guardar" }}
            </PrimaryButton>
           <LinkButton
              v-if="!onModal"
              :href="route(url_page.listar)"
              :claseStyle="colorGlobal.cancelar"
              >Cancelar</LinkButton
            >   
            <PrimaryButton
              v-else
              @click="emit('closeModal')"
              type="button"
              :claseStyle="colorGlobal.cancelar"
              >Cancelar</PrimaryButton
            >
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.opcion {
  display: flex;
  align-items: center;
  gap: 10px;
}

.cuadro-color {
  width: 20px;
  height: 20px;
  border-radius: 4px;
  border: 1px solid #ccc;
}

</style>
