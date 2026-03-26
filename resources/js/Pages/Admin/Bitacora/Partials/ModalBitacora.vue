<template>
  <div class="modal fade" tabindex="-1" ref="modalRef"  >
    <div class="modal-dialog modal-lg  modal-dialog-centered"  >
      <div class="modal-content">
 
        <div class="modal-header">
          <h5 class="modal-title" >{{ title }}   </h5>
           <button 
          type="button" 
          class="btn-close" 
          aria-label="Close"
          @click="cerrar">
        </button>
        </div>
    
              <div class="modal-body " style="margin-left: 20px;  margin-right: 20px;">
                  <JsonViewer :data="data" :expanded="expand" :darkMode="darkMode" />
              </div>

            
              <div class="modal-footer">
                <button type="button" class="btn btn-light border" @click="cerrar">Cerrar</button>
                
              </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch, nextTick } from 'vue'
 
 
import { toTypedSchema } from "@vee-validate/zod";
import { z } from "zod";
 
 import { JsonViewer } from '@anilkumarthakur/vue3-json-viewer'
import '@anilkumarthakur/vue3-json-viewer/styles.css'

/*
import VueJsonPretty from 'vue-json-pretty'
import 'vue-json-pretty/lib/styles.css'
*/

const expand = ref(true)
const darkMode = ref(false)

const props = defineProps({
 

  data:Object,
  modelValue: Boolean,
  title:String,
});

 

 
const modalRef = ref(null)
let modalInstance = null
 

const emit = defineEmits(['update:modelValue', 'submit', 'close'])

 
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

 
});

 

watch(
  () => props.modelValue,
  (visible) => {
    if (!modalInstance) return
    visible ? modalInstance.show() : modalInstance.hide()
  }
)

function cerrar() {
  
 
  if (modalInstance) {
    modalInstance.hide()
  }
  emit('update:modelValue', false)
  emit('close')

}
 


 

 

 
</script>
<style scoped>
.negrita{
  font-weight: bold !important;
}

.json-code {
  font-family: 'Courier New', Courier, monospace;
  font-size: 0.9rem;
  white-space: pre-wrap;
  word-break: break-word;
}

</style>