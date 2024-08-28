<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head ,router,Link ,useForm} from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import CancelButton from '@/Components/CancelButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { ref,reactive,onMounted } from 'vue';
import Multiselect from '@vueform/multiselect';
import '@vueform/multiselect/themes/default.css';

// defineProps({ errors: Object })
const props = defineProps({ 
    errors: Object,
    users: Array,
 });
 const title='Saldo';
    
    const form = useForm({
        saldo: null,
        user_id: null,
    })
    const listUsers = ref([]);
    const error_saldo = ref(false);
const submit = () => {
    
    if(validateMonto()){
        form.post(route('saldo.store'), form)    
    }
    //form.post(route('saldo.store'), form)
}
const cargarUsers = ()=>{
    listUsers.value =  props.users.map((item) => {
        return { value: item.id, label: (item.name) }
    })
}
const validateMonto = ()=>{
    if(form.saldo % 5 == 0) {
        error_saldo.value=false;
        return true;
    } else {
        error_saldo.value=true;
        return false;
    }
}
    
onMounted(() => {
  cargarUsers();
});


</script>
<template>
    <AppLayout :title="title">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{'Actualizar '+ title}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
               
                <form @submit.prevent="submit">
                    <div class="mb-3 col-md-12">
                        <label class="form-label">Seleccionar usuario</label>
                            <Multiselect
                                v-model="form.user_id"
                                :searchable="true"
                                :options="listUsers"
                                
                            />  
                    </div>
                    <div class="mb-3">
                        <InputLabel for="saldo" value="Saldo para la ficha" />
                        <TextInput
                            id="saldo"
                            v-model="form.saldo"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.valor " />
                        <InputError class="mt-1" :message="'El monto a agregar solo es permitido múltiplos de 5'" v-if="error_saldo" />

                    </div>
                    
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Guardar
                    </PrimaryButton>
                    <CancelButton  :href="route('ficha.index')">
                        Cancelar
                    </CancelButton>

                </form>
                
               
            </div>
        </div>
        
    </AppLayout>
</template>

<style scoped>
.input-file{
    width: 100%;
}
.btn-cancelar{
    margin-left:3px;
}
</style>
