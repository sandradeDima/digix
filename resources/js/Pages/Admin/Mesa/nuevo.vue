<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head ,router,Link ,useForm} from '@inertiajs/vue3';
import { reactive } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import CancelButton from '@/Components/CancelButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
defineProps({ errors: Object})
    const form = useForm({
       // codigo: null,
        descripcion: 'MESA DIGIXPOKER',
        max_jugadores:null
    })
const submit = () => {
    form.post(route('mesa.store'), form,{
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
}
const showSweetMessage = (estado) => {
    Sweetpage_message.show_message_alert(estado);
};
</script>
<template>
    <AppLayout title="Mesa">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mesa</h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{'Nueva Mesa'}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <!-- <div class="mb-3">
                        <InputLabel for="codigo" value="Código" />
                        <TextInput
                            id="codigo"
                            v-model="form.codigo"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.codigo " />
                    </div> -->
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Descripción</label>
                        <TextInput
                            id="codigo"
                            v-model="form.descripcion"
                            type="text"
                            required
                            disabled
                        />
                        <InputError class="mt-1" :message="form.errors.descripcion" />
                    </div>
                    <div class="mb-3">
                        <label for="mx_jugador" class="form-label">Cantidad máximo de jugadores</label>
                        <TextInput
                            id="mx_jugador"
                            v-model="form.max_jugadores"
                            type="number"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.max_jugadores" />
                    </div>
                    
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Guardar
                    </PrimaryButton>
                    <CancelButton  :href="route('mesa.index')">
                        Cancelar
                    </CancelButton>

                    <!-- <button type="submit" class="btn btn-primary" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">Guardar</button> -->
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
