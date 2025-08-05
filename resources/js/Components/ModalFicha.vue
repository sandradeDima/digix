<template>
  <div class="modal fade" tabindex="-1" ref="modalRef"  >
    <div class="modal-dialog modal-dialog-centered modal-responsivo">
      <div class="modal-content">
        <!-- Header -->
        <div class="modal-header">
          <h5 class="modal-title">{{ title }}</h5>
          <button type="button" class="btn-close"  @click="cerrar" aria-label="Close"></button>

        </div>

        <!-- Body -->

         <form @submit="submit">
                <div class="modal-body " style="margin-left: 20px;  margin-right: 20px;">

                  <div class="d-flex flex-column  align-items-center  justify-content-center">
                          
                                <Ficha  :value="form.monto"  :color="form.color" ></Ficha>
                          
                      
                        <div class="d-flex flex-column  align-items-center mt-2 justify-content-center">
                            <!-- <div class="negrita">NUEVA</div> -->
                            <div class="negrita">FICHA</div>
                        </div>
                  </div>
                  <div class="d-flex flex-column  align-items-start  justify-content-center mt-2">
                      <InputLabel for="monto" value="Monto" class="negrita" />
                  

                        <input
                        type="number"
                        class="form-control"
                      
                        v-model="form.monto"
                        @input="validar_numeros"
                      >
                      <div v-if="form.errors.monto" class="text-danger">{{ form.errors.monto }}</div>
                 
                  </div>

                  <div class="d-flex flex-column  align-items-start  justify-content-center mt-2">
                      <InputLabel for="colorPicker" value="Color" class="negrita" />
                        <input type="color" id="colorPicker"  class="form-control form-control-color"
                        name="colorPicker"  v-model="form.color" ></input>
                  <div v-if="form.errors.color" class="text-danger">{{ form.errors.color }}</div>
                  </div>
                  
        

                  <div class="form-check form-switch d-flex align-items-center justify-content-between mt-2 w-100"  
                                style="padding-left: 0px !important;"  >
                      <label class="form-check-label me-3 negrita" for="flexSwitchCheckChecked" style="white-space: nowrap;">
                        También crear para:
                        {{ tipo==='ingreso'? 'Retirar':'Ingreso' }}
                      </label>
                      <input
                        class="form-check-input"
                        type="checkbox"
                        id="flexSwitchCheckChecked"
                        v-model="form.ingreso_retiro"
                      >
                     
                  </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer">
                  <button type="button" class="btn btn-light border" @click="cerrar">Cancelar</button>
                  <ButtonGeneral
                    :type="submit"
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
import { ref, onMounted, watch, nextTick } from 'vue'
import InputLabel from './InputLabel.vue';
import Ficha from './Ficha.vue';
import { Head, router, useForm as useFormInertia } from "@inertiajs/vue3";
 import { useField, useForm } from "vee-validate";
import Constantes from "@/Pages/Utils/Constantes/Constantes";
import { toTypedSchema } from "@vee-validate/zod";
import { z } from "zod";
import { useAPIForm } from "@/Pages/Utils/useAPIForm.js";
import SweetAlertMessage from "@/Components/js/SweetAlertMessage.js";

import ButtonGeneral from "@/Components/ButtonGeneral.vue"

const props = defineProps({
  moneda:Object,
  tipo:String,
  urlAccion:String,
  modelValue: Boolean,
  validarMontoDuplicado:{
    type:Function,  
    required:true
  },
  title: {
    type: String,
    default: 'Modal'
  }
})

const vsVista = toTypedSchema(
  z.object({
   //  id: z.number().nullable(), // si puede ser null
    monto: z.number().min(1, Constantes.MENSAJE_VALIDACION.REQUERIDO),
    color: z.string().trim().min(1, Constantes.MENSAJE_VALIDACION.REQUERIDO),
    ingreso_retiro: z.boolean(),
  })
);

const url_page={
  configuracion:'configuracion-get-dato'
}

const form = useFormInertia({
  id:props.moneda?props.moneda.id:null,
  monto: props.moneda?props.moneda.monto: 10,
  color:  props.moneda?props.moneda.color:"#000000a",
  ingreso_retiro:false,
  tipo:props.tipo,
  actual:'',
  opuesto:''
 
 
});
const { handleSubmit, errors } = useForm({
   validationSchema: vsVista,
  initialValues: form.data(),
});

watch(
  () => props.moneda,
  (newMoneda) => {
    if (newMoneda) {
      form.id=newMoneda.id
      form.monto = newMoneda.monto
      form.color = newMoneda.color
    } else {
       form.id=null
      form.monto = 0
      form.color = "#000000"
    }
  },
  { immediate: true } // ejecuta una vez al inicio también
)

const emit = defineEmits(['update:modelValue', 'submit', 'close'])

const modalRef = ref(null)
let modalInstance = null

var monto_ficha_tope=ref(null);
 
 
const validar_numeros=(event)=>{

    let value = event.target.value.replace(/\D/g, '');

 /* if (value.length > 3) {
    value = value.slice(0, 3);
  }
  */
  form.monto = value;
}


 onMounted(async () => {
  await nextTick()

  if (modalRef.value) {
    modalInstance = new bootstrap.Modal(modalRef.value, {
      backdrop: 'static',
      keyboard: false
    })

    if (props.modelValue) {
      modalInstance.show()
    }
  }
})

watch(
  () => props.modelValue,
  (visible) => {
    if (!modalInstance) return
    visible ? modalInstance.show() : modalInstance.hide()
  }
)

function cerrar() {
    resetForm();
  emit('update:modelValue', false)
  emit('close');

}
const confirmacionResgistro=  async(validacion)=>{
  const btnConfirm = validacion?.btnConfirm ?? true;
  const title = btnConfirm === false ? "Advertencia" : "Confirmar";
  const text = validacion?.mensaje ?? "¿Estás seguro de continuar?";
  return await SweetAlertMessage.accion_con_confirmation(title,text,btnConfirm);
}

 const submit = handleSubmit(
  async(values) => {
   
    const formApi = useAPIForm({});
    console.log("url  ",  props.urlAccion);
    console.log("✅ Datos validados:", form.data());

    let respValidacion = props.validarMontoDuplicado(form.monto,form.ingreso_retiro,form.color);
    form.actual= respValidacion.actual;
    form.opuesto= respValidacion.opuesto;

    if(!respValidacion.estado){
      let respAlert = await confirmacionResgistro(respValidacion);
      if(!respAlert) return;
    }


    form.post(route(props.urlAccion), {
      preserveState: true,
        
      onSuccess: (respuesta) => {
    
        aceptar(); 
       

        const mensaje = respuesta?.props?.mensaje;
        const estado = respuesta?.props?.estado;

        if (estado === 'error' && mensaje?.includes("¿Desea continuar")) {
          // Mostrar confirmación con SweetAlert
          Swal.fire({
            title: '¿Estás seguro?',
            text: mensaje,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar',
          }).then((result) => {
            if (result.isConfirmed) {
              // Enviar el formulario nuevamente, pero solo con un tipo
              // Cambiar ingreso_retiro a false para enviar solo uno
              form.ingreso_retiro = false;

              form.post(route(props.urlAccion), {
                preserveState: true,
                onSuccess: () => {
                  aceptar();
                },
                onError: (e) => {
                  console.log("Error tras confirmación", e);
                }
              });
            }
          });

        } else {
          if (mensaje) {
            SweetAlertMessage.mostrarMensajeAlerta(true, mensaje);
          }
          aceptar();
        }
		

       
         if(typeof(respuesta.props.mensaje)!='undefined'){
          SweetAlertMessage.mostrarMensajeAlerta(true, respuesta.props.mensaje);
         }
      
      },
      onError: (respuesta) => {
        console.log("eee",respuesta);
        console.log("errors",form.errors);

        if(respuesta.mensaje){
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
  form.id = null
  form.monto = 0
  form.color = "#000000"
  form.ingreso_retiro = false
}

 


const get_monto_tope_ficha = async () => {
  try {
    const respuesta = await axios.get(url_page.configuracion);
    monto_ficha_tope.value = respuesta.data.configuracion;
    
      console.log("respuesta monto tope ",monto_ficha_tope.value);
  } catch (error) {
    console.error('Error al obtener el monto tope ficha:', error)
  }
}

onMounted(() => {
  get_monto_tope_ficha()
})
</script>
<style scoped>
.modal-responsivo{
  width:500px;
  height: 500px;
}
.negrita{
  font-weight: bold !important;
}
 
@media screen and (max-width: 667px){
 .modal-responsivo{
    width:auto;
    height: 500px;
  } 
}
</style>