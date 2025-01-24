<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import { reactive, watch, ref } from "vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
defineProps({ errors: Object });

const form = useForm({
    descripcion: "MESA DIGIXPOKER",
    max_jugadores: null,
    small_blind: 0,
    big_blind: 0,
    multiplicador_straddle: 2,
    straddle: 0,
});

const errorMessages = reactive({
    small_blind: "",
});

const submit = () => {
    let response;
    response = form.post(route("mesa.store"), form, {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
    console.log(response);
};

const showSweetMessage = (estado) => {
    Sweetpage_message.show_message_alert(estado);
};

// Automatically update the big blind to be double the small blind
watch(
    () => form.small_blind,
    (value) => {
        form.big_blind = value * 2;
        form.straddle = form.big_blind * form.multiplicador_straddle;
    }
);

// Automatically update the straddle to big blind * multiplicador_straddle
watch(
    () => form.multiplicador_straddle,
    (value) => {
        form.straddle = form.big_blind * value;
    }
);

// Validate that the small blind is a multiple of 5
const validateMultipleOfFive = () => {
    if (form.small_blind % 5 !== 0) {
        errorMessages.small_blind = "El valor debe ser múltiplo de 5";
    } else {
        errorMessages.small_blind = "";
    }
};

watch(
    () => form.small_blind,
    () => validateMultipleOfFive()
);
</script>

<template>
    <AppLayout title="Mesa">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Nueva Mesa
            </h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <h3 class="card-title">Nueva Mesa</h3>
            </div>
            <div class="card-body">
                <form @submit.prevent="submit">
                    <div class="mb-3">
                        <label for="codigo" class="form-label"
                            >Descripción</label
                        >
                        <TextInput
                            id="descripcion"
                            v-model="form.descripcion"
                            type="text"
                            required
                            disabled
                        />
                        <InputError :message="form.errors.descripcion" />
                    </div>

                    <div class="mb-3">
                        <label for="mx_jugador" class="form-label">
                            Cantidad máximo de jugadores
                        </label>
                        <TextInput
                            id="mx_jugador"
                            v-model="form.max_jugadores"
                            type="number"
                            required
                        />
                        <InputError :message="form.errors.max_jugadores" />
                    </div>

                    <div class="border rounded p-3 bg-light">
                        <h3 class="text-center mb-3">
                            Configuraciones de Mesa
                        </h3>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="small_blind" class="form-label"
                                    >Small Blind</label
                                >
                                <TextInput
                                    id="small_blind"
                                    v-model="form.small_blind"
                                    type="number"
                                    @input="validateMultipleOfFive"
                                    required
                                />
                                <!-- Display the error message for small_blind -->
                                <small
                                    class="text-danger"
                                    v-if="errorMessages.small_blind"
                                >
                                    {{ errorMessages.small_blind }}
                                </small>
                                <InputError
                                    :message="form.errors.small_blind"
                                />
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="big_blind" class="form-label"
                                    >Big Blind</label
                                >
                                <TextInput
                                    id="big_blind"
                                    v-model="form.big_blind"
                                    type="number"
                                    disabled
                                />
                                <InputError :message="form.errors.big_blind" />
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label
                                    for="multiplicadorStraddle"
                                    class="form-label"
                                    >Multiplicador Straddle</label
                                >
                                <select
                                    id="multiplicadorStraddle"
                                    v-model="form.multiplicador_straddle"
                                    class="form-select"
                                    required
                                >
                                    <option
                                        v-for="n in 9"
                                        :key="n"
                                        :value="n + 1"
                                    >
                                        {{ n + 1 + "x" }}
                                    </option>
                                </select>
                                <InputError
                                    :message="
                                        form.errors.multiplicador_straddle
                                    "
                                />
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="straddle" class="form-label"
                                    >Straddle</label
                                >
                                <TextInput
                                    id="straddle"
                                    v-model="form.straddle"
                                    type="number"
                                    disabled
                                />
                                <InputError :message="form.errors.straddle" />
                            </div>
                        </div>
                    </div>

                    <PrimaryButton
                        :disabled="
                            errorMessages.small_blind !== '' ||
                            form.processing ||
                            form.small_blind <= 0
                        "
                        :class="{ 'opacity-25': form.processing }"
                    >
                        Guardar
                    </PrimaryButton>
                    <CancelButton href="/mesa">Cancelar</CancelButton>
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
