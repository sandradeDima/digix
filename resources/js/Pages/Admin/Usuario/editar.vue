<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head ,router,Link ,useForm} from '@inertiajs/vue3';
import { reactive } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import CancelButton from '@/Components/CancelButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInputNormal.vue';
const props= defineProps({ errors: Object,usuario:Object })
    const url_page = {
        index:'user.index',
        create:'user.create',
        update:'user.update',
        edit:'user.edit',
        delete:'user.delete',
     
    }

    const title='Jugador';
    const form = useForm({
        id:props.usuario.id,
        name: props.usuario.name,
        username: props.usuario.username,
        email:props.usuario.email,
        password:null
    })
const submit = () => {
    form.post(route(url_page.update), form)
    //form.post(route('dispositivo.store'), form)
    
}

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
                        <h3 class="card-title">Nuevo {{title}}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <InputLabel for="codigo" value="Name" />
                        <TextInput
                            id="name"
                            v-model="form.name"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Username</label>
                        <TextInput
                            id="username"
                            v-model="form.username"
                            type="text"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.username" />
                    </div>
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Email</label>
                        <TextInput
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                    <div class="mb-3">
                        <label for="codigo" class="form-label">Password</label> <br>
                        <small>Solo cambiar si el usuario olvidó su contraseña</small>
                        <TextInput
                            id="password"
                            v-model="form.password"
                            type="text"
                            
                        />
                        <InputError class="mt-1" :message="form.errors.password" />
                    </div>

                    
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        Guardar
                    </PrimaryButton>
                    <CancelButton  :href="route('user.index')">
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
