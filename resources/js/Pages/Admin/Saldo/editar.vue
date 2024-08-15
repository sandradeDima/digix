<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head ,router,Link ,useForm} from '@inertiajs/vue3';
import { reactive } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CancelButton from '@/Components/CancelButton.vue';

const props = defineProps({
    dispositivo: Object,
});

    const form = useForm({
        id:props.dispositivo.id,
        codigo_dispositivo: props.dispositivo.codigo_dispositivo,
        nombre: props.dispositivo.nombre,
    })
const submit = () => {
    form.post('/admin/update-dispositivo', form)
    //form.post(route('dispositivo.store'), form)
}
</script>
<template>
    <AppLayout title="Dispositivo">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dispositivo</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{'Nuevo dispositivo'}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <InputLabel for="codigo" value="Código dispositvo" />
                        <TextInput
                            id="codigo"
                            v-model="form.codigo_dispositivo"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.codigo_dispositivo " />
                    </div>
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Nombre</label>
                        <TextInput
                            id="codigo"
                            v-model="form.nombre"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.nombre" />
                    </div>
                    
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Guardar
                    </PrimaryButton>
                    <CancelButton  :href="route('dispositivo.index')">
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
