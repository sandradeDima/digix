<template>
  <div class="modal fade" tabindex="-1" ref="modalRefJugador">
    <div class="modal-dialog modal-dialog-centered" >
      <div class="modal-content" v-if="validarModalContent">
 
        <div class="modal-header">
          <h5 class="modal-title"  v-if="jugador != null">{{ title }} {{ jugador.name }}  </h5>
          <button type="button" class="btn-close"  @click="cerrar" aria-label="Close"></button>
        </div>
         <form @submit="submit">
                <div class="modal-body p-2 mx-2 content-responsivo">
                    <div class="d-flex gap-2 justify-content-center flex-wrap mx-2"  >
                      <Ficha  v-for="moneda in monedas"
                        :key="moneda.id" 
                        :value="moneda.monto"  
                        :color="moneda.color" 
                        style="margin:3px; cursor:pointer;" 
                        @click="seleccionar_moneda(moneda)"
                      >  </Ficha>
                    </div> 
        
                     <div class="d-flex flex-column  align-items-start  justify-content-center mt-2">
                      <InputLabel for="monto" value="Monto" class="negrita" />
                        <input
                        type="number"
                        class="form-control"
                        ref="input_monto"
                        v-model="form.saldo"
                        @input="validar_numeros"
                      >
                      <div v-if="form.errors.saldo" class="text-danger">{{ form.errors.saldo }}</div>
                  </div>  
                  
                   <div class="  align-items-start mb-3 justify-content-center mt-2" >
                      <label class="form-label">Motivo </label>
                      <Multiselect   v-if="listMotivos.length > 0"  
                          v-model="form.motivo_id" 
                          :searchable="true" 
                          :options="listMotivos"                          
                          :openDirection="'top'"
                      />
                      <div v-if="form.errors.motivo_id" class="text-danger">{{ form.errors.motivo_id }}</div>

                  </div>
                
                </div>

                <!-- Footer -->
                <div class="modal-footer">
                  <button type="button" class="btn btn-light border" @click="cerrar">Cancelar</button>
                  <!-- <button type="submit" class="btn btn-primary"  >Aceptar</button> -->
                  <ButtonGeneral
                    :loading="form.processing"
                    >
                    Aceptar
                  </ButtonGeneral>
                </div>

      </form>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick,computed } from 'vue'
import InputLabel from '../../../../Components/InputLabel.vue';
import Ficha from '../../../../Components/Ficha.vue';
import { Head, router, useForm as useFormInertia } from "@inertiajs/vue3";
 import { useField, useForm } from "vee-validate";
import Constantes from "@/Pages/Utils/Constantes/Constantes";
import { toTypedSchema } from "@vee-validate/zod";
import { z } from "zod";
import { useAPIForm } from "@/Pages/Utils/useAPIForm.js";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";
import SweetAlertMessage from "@/Components/js/SweetAlertMessage.js";
import ButtonGeneral from "@/Components/ButtonGeneral.vue"

const input_monto = ref(null)
const props = defineProps({
 
  monedas:Array,
  tipo:String,
  urlAccion:String,
  modelValue: Boolean,
  jugador:Object,
  motivos:Array,
  title: {
    type: String,
    default: 'Modal'
  }
});


const vsVista = toTypedSchema(
  z.object({
     user_id: z.number().nullable(), // si puede ser null
      })
  /* .superRefine((data, ctx) => {
      // validación cruzada
      if (data.tipo === "retiro" && !data.motivo_id) {
        ctx.addIssue({
          code: z.ZodIssueCode.custom,
          path: ["motivo_id"], // el error se asigna a este campo
          message: "El motivo es obligatorio en un retiro",
        });
      }
    }) */
);

const modalRefJugador = ref(null)
let modalInstance = null
const listMotivos = ref([]);
  watch(
  () => props.motivos,
  (newVal) => {
    if (Array.isArray(newVal) && newVal.length > 0) {
      listMotivos.value = newVal.map((item) => ({ value: item.id, label: item.descripcion }));
    } else {
      listMotivos.value = [];
    }
  },
  { immediate: true, deep: true }
);

function  validar_numeros(event){

    let value = event.target.value.replace(/\D/g, '');

  if (value.length > 3) {
    value = value.slice(0, 3);
  }

  form.monto = value;
}
const form = useFormInertia({
  user_id: props.jugador?.id,
  saldo:  0,
  motivo_id:null,
  tipo:props.tipo
  
 
 
 
});
const { handleSubmit, errors } = useForm({
   validationSchema: vsVista,
  initialValues: form.data(),
});

const emit = defineEmits(['update:modelValue', 'submit', 'close'])

 onMounted(async () => {

  await nextTick()

  if (modalRefJugador.value) {
    modalInstance = new bootstrap.Modal(modalRefJugador.value, {
      backdrop: 'static',
      keyboard: false
    })

    if (props.modelValue) {
      modalInstance.show()
    }
  }

  cargar_motivos();
});


function cargar_motivos(){

  if(props.motivos.length>0){
  listMotivos.value = props.motivos.map((item) => {
    return { value: item.id, label: item.descripcion };
  });
  }
  return [];
 
}

watch(
  () => props.modelValue,
  (visible) => {
    if (!modalInstance) return
    visible ? modalInstance.show() : modalInstance.hide()
  }
)

function cerrar() {
  
   resetForm()
  if (modalInstance) {
    modalInstance.hide()
  }
  emit('update:modelValue', false)
  emit('close')

}

 const submit = handleSubmit(
  (values) => {
      const formApi = useAPIForm({});
      form.user_id=props.jugador.id;
      form.tipo= props.tipo;
      form.post(route(props.urlAccion), {
      preserveState: true,
        
      onSuccess: (respuesta) => {
        console.log("respuesta..... ",respuesta);
         if(typeof(respuesta.props.mensaje)!='undefined' && respuesta.props.status=='success'){
          SweetAlertMessage.mostrarMensajeAlerta(true, respuesta.props.mensaje);
         }else{
            if (typeof(respuesta.props.mensaje)!='undefined' &&  respuesta.props.status=='error'){
                SweetAlertMessage.mostrarMensajeErrorAlerta(respuesta.props.mensaje);
            }
        }
        aceptar(); 
      },
      onError: (respuesta) => {
        console.log("ff",form.errors);

        if (respuesta.mensaje){
              SweetAlertMessage.mostrarMensajeAlerta(false, respuesta.mensaje);
          }
      },
    });

   
   
  },
  (validationErrors) => {
    console.warn("❌ Errores de validación:", validationErrors);
  }
);


function aceptar() {
  emit('submit', { ...form }) 

 

  cerrar()
}

function resetForm() {
  form.user_id = null
  form.saldo = 0
 
}

function seleccionar_moneda(moneda){
  console.log(moneda);
  form.saldo=moneda.monto;
   input_monto.value?.focus();
}

const validarModalContent = computed(() => {
  if (!props.jugador || Object.keys(props.jugador).length === 0) {
    return false;
  }
  if (props.motivos.length === 0) {
    return false;
  }
  return true;
});

</script>
<style scoped>
.content-responsivo{
  min-height: 300px;
  max-height: 500px;
  overflow: auto;
}
.negrita{
  font-weight: bold !important;
}
</style>