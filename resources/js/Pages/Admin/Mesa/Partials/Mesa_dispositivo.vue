<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head ,router,Link ,useForm} from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import CancelButton from '@/Components/CancelButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import { ref,reactive,onMounted } from 'vue';
import Multiselect from '@vueform/multiselect';
import '@vueform/multiselect/themes/default.css';

const props = defineProps({ 
    errors: Object,
    mesa: Object,
    dispositivos: Array,
    device_relacionado:Array
 })

const setupKey = ref(null);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);

const copied = ref(false);

const form = useForm({
        codigo_dispositivo: 0,
        codigo_mesa: props.mesa.codigo,
    });
// interface ComponentOptions {
//   mounted?(this: ComponentPublicInstance): void
//   console.log("mounted");
// }
const onloadList = () => {
    console.log('mensamounted',props.device_relacionado);
    console.log('ss',checkedListDevice);
    
    for(let item of props.device_relacionado){
        checkedListDevice.value.push(item.id);
    }
    
};
const cargarDispositivos = ()=>{
    console.log('disp',props.dispositivos);
     listDevices.value =  props.dispositivos.map((item) => {
         return { value: item.codigo_dispositivo, label: (item.codigo_dispositivo+' '+item.nombre) }
     })
//     for(let item of props.dispositivos){
//         listDevices.push({value:item.id,label: (item.codigo_dispositivo+' '+item.nombre) });
//     }
}
onMounted(() => {
  onloadList();
  cargarDispositivos();
});






const submit = () => {
    console.log("lis",checkedListDevice);
    router.post(route('mesa.estore_dispositivo'), {
        mesa_id:props.mesa.id,
        selected_dispositivos:checkedListDevice.value,
    },{
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
}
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
    return axios.post(route('link_code.generate'),form).then(response => {
        console.log("res",response);
        setupKey.value = response.data.code;
    });
}
const reloadPage = ()=>{
    router.get(route('mesa.dispositivos',props.mesa.slug));

    //location.reload();
    // this.inertia.reload();
    
}
const copyToClipboard = async()=> {
    try {
    await navigator.clipboard.writeText(setupKey.value);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000); // Mensaje de copiado desaparece después de 2 segundos
    } catch (err) {
    console.error('Error al copiar al portapapeles: ', err);
    }
}


</script>
<template>
    <AppLayout title="Mesa dispositivos">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mesa - Dispositivos</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{'Generar código para vincular dispositivo '}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div>
                    <p class="m-0"><b>Cod. Mesa:</b> {{props.mesa.codigo }}</p> 
                    <p class="m-0"><b>Descripción. Mesa:</b> {{props.mesa.descripcion }}</p> 
                    <p class="m-0"><b>Max. jugadores:</b> {{props.mesa.max_jugadores }}</p> 
                </div>
                <hr>

                <div class="row">
                    <!-- <div class="col-md-6">
                        <form @submit.prevent="submitGenerate">
                            <div class="mb-3 col-md-6">
                                <label class="form-label">Dispositivos</label>
                                    <Multiselect
                                        v-model="form.codigo_dispositivo"
                                        :searchable="true"
                                        :options="listDevices"
                                        
                                    />  
                            </div>
                            <div class="mb-3">
                                <PrimaryButton type="submit">
                                    Generar código de vinculación
                                </PrimaryButton>
                            </div>
                        </form>
                    </div> -->
                    <div class="col-md-6 mb-3">
                        <form @submit.prevent="submitGenerate">
                            <PrimaryButton type="submit">
                                Generar código de vinculación
                            </PrimaryButton>
                        </form>
                        <div class=" col-12 mb-1">
                            <div class="py-2">
                                <label for="">Código generado</label>
                                <p>{{ setupKey }}</p>
                                <button v-if="setupKey!=null" class="btn btn-primary btn-sm mb-1" @click="copyToClipboard"> <i class="fas fa-copy"></i> Copiar Código </button>
                                <p class="text-success" v-if="copied">Código copiado!</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h6>Dispositivos vinculados a la mesa</h6>
                        <div v-for="(item, index) in device_relacionado" :key="item.id">
                            <div class="d-flex " v-if="item.mesa_id==props.mesa.id" >
                                <div class="me-2  contador">{{index+1}}</div>
                                <div class="form-check"  >
                                    <input class="form-check-input" :disabled="item.mesa_id!=null? true: false" type="checkbox" :value="item.id" :id="item.codigo_dispositivo" v-model="checkedListDevice">
                                    <label class="form-check-label" :for="item.codigo_dispositivo">
                                        {{'COD: '+item.codigo_dispositivo}} | {{'NOMBRE: '+item.nombre}}
                                    </label>
                                </div>
                            </div>
                            
                        </div>
                    </div>
                   
                </div>

               
                 <PrimaryButton type="buttom" @click="reloadPage()" >
                        Refrescar página
                    </PrimaryButton>
                    
                    
                    <!-- <PrimaryButton type="buttom" @click="submit()" >
                        Guardar
                    </PrimaryButton> -->
                    <CancelButton  :href="route('mesa.index')">
                        Cancelar
                    </CancelButton>

              
            </div>
        </div>
        
    </AppLayout>
</template>

<style scoped>
 /* require('@vueform/multiselect/themes/default.css'); */
.contador{
    width:2rem;
}
.input-file{
    width: 100%;
}
.btn-cancelar{
    margin-left:3px;
}
</style>
