<template>
  <div class="chip-config-container">
    <h2> {{ titulo }}  </h2>
    <div class="chips-wrapper">
     
      
      <div v-for="moneda in monedas" :key="moneda.id" class="chip-item">
     
        <Ficha :value="moneda.monto" :color="moneda.color" />
        <div class="chip-actions">
     
           <button
             @click="edit_moneda(moneda)" 
            class="btn btn-success btn-sm float-right text-white"
            type="button"
          >
           <i class="fas fa-edit"></i>
          </button>
            <button
             @click="delete_moneda(moneda.id)" 
            class="btn btn-danger btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-trash-alt"></i>
          </button>
        
        </div>
      </div>
      

      <div class="add-new-chip-item flex flex-column">
  
         <Ficha value="+" color="#000000" type="button"    @click="showModal" />
         <div class="bold h-auto text-center" type="button" style=" cursor:pointer; width: 150px; text-align: justify;"   
           @click="showModal">
                    CREAR NUEVA 
                    FICHA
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


import { ref } from 'vue';
import { Head, router, useForm as useFormInertia } from "@inertiajs/vue3";
import Ficha from './Ficha.vue'; 
import ModalAgregarFicha from '../Components/ModalFicha.vue';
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
  tipo:String,
  monedas:Array,
  monedas_opuestas:Array,
  value: {
    type: [String, Number],
    required: true
  },
   titulo: {
    type: String,
    required: true
  }
})

const url_page = {
  create: "monedas_predefinidas.create",
  edit: "monedas_predefinidas.edit",
  delete: "monedas_predefinidas.delete",
};

const url_page_monedas={
  store:"monedas_predefinidas.store",
  update:"monedas_predefinidas.update"
}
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

const ModalHeadertitle="Monto Nuevo Para";

const mostrarModal = ref(false);
var moneda_selec = ref(null);
var urlAccion = ref(null);

const check1= ref(null);
const moneda1= ref(null);
const titulo_modal= props.tipo=='ingreso'? ModalHeadertitle+' Agregar':ModalHeadertitle+' Retirar'; 
 
function guardarFicha(data) {
  console.log('Datos enviados:', data)
  
 
}
function cancelarModal() {
  console.log('Modal cerrado sin guardar')
}

function showModal(){
  mostrarModal.value=true;
  urlAccion.value=url_page_monedas.store;
}
function validarMontoDuplicado(moneda,check,color) {
  
  let monto = Number(moneda);
  let estadoCheck= check;
 
  //moneda
  const normalizarColor = (c) => (c || '').trim().toLowerCase();
  // Función reutilizable
  const existeEnLista = (lista, key, valor, normalizar = false) => {
    return lista.some(m => {
      const valLista = m[key];
      if (normalizar) {
        return normalizarColor(valLista) === normalizarColor(valor);
      }
      return valLista === valor;
    });
  };

  // vericar de monto
  const yaExisteEnActual = existeEnLista(props.monedas, 'monto', monto);
  const yaExisteEnOpuesto = existeEnLista(props.monedas_opuestas, 'monto', monto);

  // vericar de color
  const yaExisteColorEnActual = existeEnLista(props.monedas, 'color', color, true);
  const yaExisteColorEnOpuesto = existeEnLista(props.monedas_opuestas, 'color', color, true);

  let actual;

  if(!estadoCheck) {
    actual = yaExisteEnActual ? 'no_registrar_actual' : 'registrar_actual';
  } else {
    actual = (yaExisteEnActual || yaExisteColorEnActual) ? 'no_registrar_actual' : 'registrar_actual';
  }

  let opuesto = '';
  if (estadoCheck) {
    opuesto = yaExisteEnOpuesto || yaExisteColorEnOpuesto ? 'no_registrar_opuesto' : 'registrar_opuesto';
  }


  const tipoOpuesto = props.tipo === 'ingreso' ? 'RETIRO' : 'INGRESO';

  const tipoActual = props.tipo.toUpperCase();
  const tipoOpuestoM = tipoOpuesto.toUpperCase();

  if(yaExisteEnActual && !estadoCheck) {
    return {
      estado: true,
      mensaje: `El monto ${monto} ya está registrado en tipo ${tipoActual}. No se puede duplicar.`,
      actual:actual,
      opuesto:opuesto
    };
  }
  if(!yaExisteEnOpuesto && !yaExisteEnActual && estadoCheck && 
      !yaExisteColorEnOpuesto && !yaExisteColorEnActual) {
      return {
        estado: true,
        mensaje: `Registro normal`,
        actual:actual,
        opuesto:opuesto

      };
  }
  if(!yaExisteEnActual && yaExisteEnOpuesto && estadoCheck) {
    return {
      estado: false,
      mensaje: `El monto ${monto} ya existe en el tipo ${tipoOpuestoM}, solo se registrará en el tipo ${tipoActual}. ¿Deseas continuar?`,
      actual:actual,
      opuesto:opuesto

    };
  }
  if(yaExisteEnActual && !yaExisteEnOpuesto && estadoCheck) {
      return {
        estado: false,
        mensaje: `El monto ${monto} ya existe en el tipo ${tipoActual}, 
                  solo se registrará en el tipo ${tipoOpuestoM}. ¿Deseas continuar?`,
        actual:actual,
        opuesto:opuesto

      };
  }

  //color
  if(yaExisteColorEnActual && !yaExisteColorEnOpuesto && estadoCheck){
      return {
          estado: false,
          mensaje: `El color ${color} ya existe en el tipo ${tipoActual}, 
                    solo se registrará en el tipo ${tipoOpuestoM}. ¿Deseas continuar?`,
          actual:actual,
          opuesto:opuesto

        };
  }
  if(yaExisteColorEnOpuesto && estadoCheck){
      return {
        estado: false,
        mensaje: `El color ${color} ya existe en el tipo ${tipoOpuestoM}, 
                  solo se registrará en el tipo ${tipoActual}. ¿Deseas continuar?`,
        actual:actual,
        opuesto:opuesto

      };
  }

    return {
        estado: true,
        mensaje: `Registro normal`,
        actual:actual,
        opuesto:opuesto
      };

}






 

const edit_moneda = (moneda) => {
  moneda_selec.value=moneda;
  // moneda_color_selec.value=moneda;
  console.log("moneda selec ",moneda_selec.monto);
  console.log(`Edit chip with ID: ${moneda.id}`);
  mostrarModal.value=true;
  urlAccion.value=url_page_monedas.update;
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
 }
 const showSweetMessage = (estado) => {
  Sweetpage_message.show_message_alert(estado);
};
 

 
 

</script>

<style scoped>
.chip-config-container {
  border: 1px solid #ccc;
  padding: 20px;
  border-radius: 8px;
  max-width: 1200px; /* Adjust as needed */
  margin: 20px auto;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
}

h2 {
  margin-top: 0;
  margin-bottom: 20px;
  font-size: 1.5em;
  color: #333;
}

.chips-wrapper {
  display: flex;
  flex-wrap: wrap;  
  gap: 20px;  
  justify-content: flex-start;  
 
  min-height: 150px;  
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
  align-items: center; /* Vertically center content */
  justify-content: center; /* Horizontally center content */
  align-self: flex-start; /* Align to the start of the cross axis (top) */
  flex-shrink: 0; /* Prevent it from shrinking */
  padding-left: 20px; /* Add some padding to separate it from wrapping chips */
}

.add-chip-button {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background-color: #f8f9fa; /* Light background */
  border: 1px dashed #ccc; /* Dashed border */
  border-radius: 8px;
  padding: 20px;
  cursor: pointer;
  font-size: 1em;
  color: #666;
  text-align: center;
  width: 150px; /* Fixed width for the button */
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

/* Responsive adjustments */
@media (max-width: 768px) {
  .chips-wrapper {
    justify-content: center; /* Center items on smaller screens */
  }

  .add-new-chip-item {
    margin-left: unset; /* Remove auto margin */
    width: 100%; /* Take full width on smaller screens */
    order: 1; /* Move it to the next line or reorder as desired */
    padding-left: 0;
    margin-top: 20px; /* Add space above it */
  }

  .add-chip-button {
    width: 100%; /* Make the button fill the width */
    height: 120px; /* Adjust height for smaller screens */
  }
}

 
@media (max-width: 480px) {
  .chip-item {
    width: 100%; 
    margin-bottom: 20px;
  }
}
</style>