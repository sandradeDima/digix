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
import DialogModal from '@/Components/DialogModal.vue';
import DialogModalB from '@/Components/DialogModalB.vue';

const props = defineProps({ 
    errors: Object,
    mesa: Object,
    partida: Object,
    jugadores_partida: Array,
    lista: Array,
    
 })

 const ronda = ref(null);
const cartasComunitarias = ref(null);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);

const copied = ref(false);

const form = useForm({
        codigo_dispositivo: 0,
        codigo_mesa: null,
    });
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
}

const showModal = (id) => {
    console.log("selectid", id);
    form.codigo_mesa=id;
    setupKey.value=null;
    // confirmVincularSilla.value = true;
};

const closeModal = () => {
    form.reset();
};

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
const submitCartasComunitarias = (nroRonda,nombRonda) => {
    return axios.post(route('partida.get_cartas_comunitarias'),{
        mesa_id:props.mesa.id,
        partida_id:props.partida.id,
        ronda_nombre:nombRonda,
        nro_ronda:nroRonda
    }).then(response => {
        console.log("res",response);
        ronda.value= response.data.ronda;
        cartasComunitarias.value = response.data.ronda.cartas_comunitarias;

    });

    /*
    router.post(route('mesa.get_cartas_comunitaias'), {
        mesa_id:props.mesa.id,
        partida_id:props.partida.id,
        ronda_nombre:nombRonda,
        nro_ronda:nroRonda
    },{
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
*/

}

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
}





</script>
<template>
    <AppLayout title="Mesa silla">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mesa - Silla</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{'Sillas de la mesa '}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div>
                    <p class="m-0"><b>Cod. Mesa:</b> {{props.mesa.codigo }}</p> 
                    <p class="m-0"><b>Descripción Mesa:</b> {{props.mesa.descripcion }}</p> 
                    <p class="m-0"><b>Max. jugadores:</b> {{props.mesa.max_jugadores }}</p> 
                </div>
                <hr>
                <div class="row mb-4">
                    
                    <div class="col-12 mb-2">
                        <h3 class="text-center text-uppercase">Control del juego de la partida</h3>
                    </div>
                    <div class="col-md-6 mb-3">
                        <PrimaryButton type="buttom" @click="submit()" >
                            Iniciar Partida
                        </PrimaryButton>
                        <PrimaryButton type="buttom" @click="submit()" >
                            Pausar Partida
                        </PrimaryButton>
                        
                    </div>

                    <div class="col-md-6">
                        <PrimaryButton type="buttom" @click="submit()" >
                            Repartir Carta Preflop
                        </PrimaryButton>
                        
                        <PrimaryButton type="buttom" @click="submitCartasComunitarias(2,'flop')" >
                            Mostrar Carta comunitaria Flop 
                        </PrimaryButton>
                        <PrimaryButton type="buttom" @click="submitCartasComunitarias(3,'turn')" >
                            Mostrar Carta comunitaria Turn
                        </PrimaryButton>
                        <PrimaryButton type="buttom" @click="submitCartasComunitarias(4,'river')" >
                            Mostrar Carta comunitaria River
                        </PrimaryButton>

                    </div>
                </div> 
                <div class="row border border-2 mb-4">
                    <div class="col-12 mb-2">
                        <h3 class="text-center text-uppercase">INFORME DE LA PARTIDA Y JUGADORES</h3>
                    </div>

                    <div class="col-md-6">
                        <p class="fw-500"> <strong> Partida de la mesa </strong></p>

                        
                        <p class="m-0"><b>Codigo:</b> {{props.partida.codigo}}</p>
                        <p class="m-0"><b>Estado partida:</b> {{props.partida.estado_partida}}</p>
                        <p class="m-0"><b>Monto total bote:</b> {{props.partida.monto_total_bote}}</p>
                        <p class="m-0"><b>Tiempo turno:</b> {{props.partida.tiempo_turno}} seg.</p>
                        <!-- <pre>
                            {{ props.partida }}
                        </pre> -->
                    </div>
                    <div class="col-md-6">
                        <p class="fw-500"> <strong> Jugadores de la partida </strong> </p>

                        <ol class="list-group list-group-numbered">
                            

                            <li class="list-group-item d-flex justify-content-between align-items-start"  v-for="(item, index) in jugadores_partida" :key="index">
                                <div class="ms-2 me-auto">
                                <div class="fw-bold">{{item.username}}</div>
                                    Rol:
                                    <small class="" v-if="item.detalle.is_dealer">Dealer</small>
                                    <small v-if="item.detalle.is_small_blind">Small blind</small>
                                    <small v-if="item.detalle.is_big_blind">Big Blind</small>
                                    
                                </div>
                                <div class="flex">
                                    <span class="me-2 fs-6">Apuesta:</span>
                                    <span class="badge bg-primary rounded-pill">{{ item.detalle.apuesta }}</span>
                                </div>
                                
                            </li>

                            
                        </ol>
                        <!-- 
                        <pre>
                            {{ props.jugadores_partida }}
                        </pre> -->
                    </div>
                    

                </div>                   
                    
                    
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
