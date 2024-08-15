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
    lista: Array,
    device_relacionado:Array
 })

const setupKey = ref(null);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);

const copied = ref(false);

const form = useForm({
        codigo_dispositivo: 0,
        codigo_mesa: null,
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
}
// onMounted(() => {
//   onloadList();
//   cargarDispositivos();
// });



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

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <div class="table-responsive">
                            <table class="table table-sm  table-hover ">
                                <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Código</th>
                                    <th scope="col">Nro. Silla</th>
                                    <th scope="col">Orden</th>
                                    <th scope="col">Dispositivo</th>
                                    <th scope="col">Estado Silla</th>
                                    <th scope="col">Acción</th>
                                </tr>
                                </thead>
                                <tbody>

                                <tr v-for="(item, index) in lista" :key="index">
                                    <td>{{index+1}}</td>
                                    <td>{{item.codigo}}</td>
                                    <td>{{item.nro_silla}}</td>
                                    <td>{{item.orden}}</td>
                                   
                                    <td>
                                        <span class="badge bg-white text-dark fs-6"  style="color:black" v-if="item.dispositivo!=null">Cod: {{item.dispositivo.codigo_dispositivo}} | Nomb: {{ item.dispositivo.nombre }}</span>
                                        <span class="badge  text-dark fs-6" style="background:gray" v-else>{{'Ninguno'}}</span>
                                    </td> 
                                     <td>
                                        <span class="badge bg-danger text-dark fs-6" v-if="item.estado_silla=='ocupado'">{{item.estado_silla}}</span>
                                        <span class="badge  text-dark fs-6" style="background:#4CBB17" v-else>{{item.estado_silla}}</span>

                                        </td>
                                  
                                    <td>
                                        <div class="btnopciones-crud">
                                            
                                        <!-- <inertia-link
                                                :href="route(url_page.edit,item.slug)"
                                                class="btn btn-info btn-sm text-black"
                                                as="button"
                                                type="button"
                                            >
                                                <i class="fas fa-edit"></i>
                                            </inertia-link> -->
                                            <!-- <button class="btn btn-danger btn-sm mx-1" @click="()">Vincular dispositivo</button> -->
                                            <!-- <button type="button" class="btn btn-primary" @click="showModal(item.id)" data-bs-toggle="modal" data-bs-target="#exampleModal">
                                                Vincular dispositivo
                                            </button> -->
                                            <!-- <button class="btn btn-danger btn-sm mx-1" @click="delete_Registro(item.id)"><i class="fas fa-trash-alt"></i></button> -->
<!-- 
                                            <inertia-link
                                                :href="route(url_page.dispositivos,item.slug)"
                                                class="btn btn-secondary btn-sm"
                                                as="button"
                                                type="button"
                                            >
                                                Dispositivos
                                            </inertia-link> -->

                                        </div>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                   
                </div>

               

                    
                    
                    <!-- <PrimaryButton type="buttom" @click="submit()" >
                        Guardar
                    </PrimaryButton> -->
                    <CancelButton  :href="route('mesa.index')">
                        Cancelar
                    </CancelButton>

              
            </div>
        </div>





            <!-- Modal -->
            <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="exampleModalLabel">Vincular Dispositivo</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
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
                            
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                    </div>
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
