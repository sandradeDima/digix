<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import { reactive, computed, watch, ref } from "vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import CancelButton from "@/Components/CancelButton.vue";

const props = defineProps({
    mesa: Object,
});
const error = ref("");
const form = useForm({
    id: props.mesa.id,
    codigo: props.mesa.codigo,
    descripcion: props.mesa.descripcion,
    max_jugadores: props.mesa.max_jugadores,
    straddle: props.mesa.straddle,
    small_blind: props.mesa.small_blind,
    big_blind: props.mesa.big_blind,
    time_bank: props.mesa.time_bank,
    max_time_bank: props.mesa.max_time_bank,
    tiempo_turno: props.mesa.tiempo_turno,
});
const submit = () => {
    form.post("/admin/update-mesa", form);
    //form.post(route('dispositivo.store'), form)
};

const twoFactorEnabled = computed(() =>
    form.small_blind ? form.small_blind : 0
);
watch(twoFactorEnabled, () => {
    console.log("ingresa", form.small_blind);
    form.big_blind = Number(form.small_blind) * 2;
    form.straddle = form.big_blind;
});
const validateMultipleOfFive = () => {
    if (form.small_blind % 5 !== 0) {
        error.value = "El número debe ser múltiplo de 5.";
    } else {
        error.value = "";
    }
};
const validateMultiplo5 = () => {
    if (error.value != "") {
        return true;
    }
    return false;
};
</script>
<template>
    <AppLayout title="Mesa">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Mesa
            </h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{ "Editar Mesa" }}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <div class="row">
                        <div class="mb-3">
                            <InputLabel for="codigo" value="Código" />
                            <TextInput
                                id="codigo"
                                v-model="form.codigo"
                                type="text"
                                required
                                disabled
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.codigo_dispositivo"
                            />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigo" class="form-label"
                                >Descripción</label
                            >
                            <TextInput
                                id="codigo"
                                v-model="form.descripcion"
                                type="text"
                                required
                                disabled
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.nombre"
                            />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="mx_jugador" class="form-label"
                                >Cantidad máximo de jugadores</label
                            >
                            <TextInput
                                id="mx_jugador"
                                v-model="form.max_jugadores"
                                type="number"
                                required
                            />
                            <InputError
                                class="mt-1"
                                :message="form.errors.max_jugadores"
                            />
                        </div>

                        <div
                            class="border rounded-3 p-3 my-3"
                            style="background: #eee"
                        >
                            <legend class="text-center">OPERACIÓN</legend>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="starddle" class="form-label"
                                        >Straddle</label
                                    >
                                    <TextInput
                                        id="starddle"
                                        v-model="form.straddle"
                                        type="text"
                                        required
                                        disabled
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.straddle"
                                    />
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mx_jugador" class="form-label"
                                        >Small blind</label
                                    >
                                    <TextInput
                                        id="small_blind"
                                        v-model="form.small_blind"
                                        type="text"
                                        @input="validateMultipleOfFive"
                                        required
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.small_blind"
                                    />
                                    <small class="text-danger" v-if="error">{{
                                        error
                                    }}</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mx_jugador" class="form-label"
                                        >Big blind</label
                                    >
                                    <TextInput
                                        id="big_blind"
                                        v-model="form.big_blind"
                                        type="number"
                                        required
                                        disabled
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.big_blind"
                                    />
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mx_jugador" class="form-label"
                                        >Time bank</label
                                    >
                                    <TextInput
                                        id="time_banc"
                                        v-model="form.time_bank"
                                        type="number"
                                        required
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.time_bank"
                                    />
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mx_jugador" class="form-label"
                                        >Max. time bank</label
                                    >
                                    <TextInput
                                        id="mx_jugador"
                                        v-model="form.max_time_bank"
                                        type="number"
                                        required
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.max_time_bank"
                                    />
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mx_jugador" class="form-label"
                                        >Tiempo turno (Seg.)</label
                                    >
                                    <TextInput
                                        id="mx_jugador"
                                        v-model="form.tiempo_turno"
                                        type="number"
                                        required
                                    />
                                    <InputError
                                        class="mt-1"
                                        :message="form.errors.tiempo_turno"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                    <PrimaryButton
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing || validateMultiplo5()"
                    >
                        Guardar
                    </PrimaryButton>
                    <CancelButton :href="route('mesa.index')">
                        Cancelar
                    </CancelButton>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.input-file {
    width: 100%;
}
.btn-cancelar {
    margin-left: 3px;
}
</style>
