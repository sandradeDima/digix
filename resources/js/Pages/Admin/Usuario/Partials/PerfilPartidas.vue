<script setup>
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import axios from "axios";
import moment from "moment";
import ModalBitacora from "@/Pages/Admin/Bitacora/Partials/ModalBitacora.vue";

const props = defineProps({
    partidas: {
        type: [Object, Array],
        default: () => ({
            data: [],
            current_page: 1,
            last_page: 1,
            total: 0,
            links: [],
        }),
    },
});

const partidasPaginadas = ref(normalizePartidas(props.partidas));
const mostrarModal = ref(false);
const partidaSeleccionada = ref(null);
const cargandoPagina = ref(false);

watch(
    () => props.partidas,
    (value) => {
        partidasPaginadas.value = normalizePartidas(value);
    },
    { deep: true, immediate: true }
);

const linksPaginacion = computed(() => partidasPaginadas.value.links ?? []);
const tituloModal = computed(() => {
    if (!partidaSeleccionada.value) {
        return "Detalle de partida";
    }

    return `Partida ${partidaSeleccionada.value.codigo ?? `#${partidaSeleccionada.value.id}`}`;
});

function normalizePartidas(value) {
    if (Array.isArray(value)) {
        return {
            data: value,
            current_page: 1,
            last_page: 1,
            total: value.length,
            links: [],
        };
    }

    return {
        data: value?.data ?? [],
        current_page: value?.current_page ?? 1,
        last_page: value?.last_page ?? 1,
        total: value?.total ?? 0,
        links: value?.links ?? [],
    };
}

function abrirDetalle(item) {
    partidaSeleccionada.value = item;
    mostrarModal.value = true;
}

function cancelarModal() {
    mostrarModal.value = false;
}

function validarModal() {
    return partidaSeleccionada.value !== null;
}

async function cambiarPagina(url) {
    if (!url || cargandoPagina.value) {
        return;
    }

    cargandoPagina.value = true;

    try {
        const response = await axios.get(url);
        partidasPaginadas.value = normalizePartidas(response.data?.partidas);
    } catch (error) {
        console.error("Error al paginar partidas:", error);
    } finally {
        cargandoPagina.value = false;
    }
}

function formatFecha(fecha) {
    if (!fecha) {
        return "---";
    }

    return moment(fecha).format("YYYY-MM-DD HH:mm:ss");
}

function formatMonto(monto) {
    return new Intl.NumberFormat("es-BO", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(Number(monto ?? 0));
}

function estadoBadgeClass(estado) {
    switch ((estado ?? "").toLowerCase()) {
        case "activa":
            return "badge bg-success !text-dark";
        case "pausada":
            return "badge bg-warning text-dark";
        case "finalizada":
            return "badge bg-secondary";
        case "esperando_inicio":
        case "en_espera":
            return "badge bg-info text-dark";
        default:
            return "badge bg-light text-dark border";
    }
}
</script>

<template>
    <div class="card border-0 shadow-sm">
        <div
            class="card-header bg-default pl-1 pb-0 text-white"
            style="
                background: #1f2937;
                background: linear-gradient(
                    90deg,
                    rgba(31, 41, 55, 1) 0%,
                    rgba(0, 0, 0, 0.57) 100%
                );
            "
        >
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="card-title">Partidas</h3>
                </div>
                <div class="pe-3 pb-2 small text-white-50">
                    Total: {{ partidasPaginadas.total }}
                </div>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Codigo</th>
                            <th>Mesa</th>
                            <th>Modalidad</th>
                            <th>Estado</th>
                            <th>Bote Total</th>
                            <th>Ronda Actual</th>
                          
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!partidasPaginadas.data.length">
                            <td colspan="8" class="text-center text-muted py-4">
                                No se encontraron partidas asociadas a este perfil.
                            </td>
                        </tr>

                        <tr
                            v-for="item in partidasPaginadas.data"
                            :key="item.id"
                        >
                            <td class="fw-semibold">
                                {{ item.mesa.id ?? "" }}
                            </td>
                            <td>
                                  {{ item.mesa.mesa_id ?? "" }}
                            </td>
                            <td>
                                {{ item.mesa.modalidad ?? "" }}
                            </td>
                            <td>
                                {{ item.mesa.estado_mesa ?? "" }}
                           
                            </td>
                            <td>
                                {{ formatMonto(item.mesa.bote_total??0) }}
                            </td>
                            <td>
                                {{ item.mesa.ronda_actual || "" }}
                            </td>
                             
                            <td class="text-center">
                                <button
                                    type="button"
                                    class="btn btn-info btn-sm text-white"
                                    @click="abrirDetalle(item)"
                                    title="Ver detalle"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="partidasPaginadas.last_page > 1"
                class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2"
            >
                <div class="small text-muted">
                    Pagina {{ partidasPaginadas.current_page }} de {{ partidasPaginadas.last_page }}
                </div>

                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <Link
                        v-for="(link, index) in linksPaginacion"
                        :key="`${index}-${link.label}`"
                        :href="link.url || '#'"
                        as="button"
                        type="button"
                        class="btn btn-sm"
                        :class="link.active ? 'btn-dark' : 'btn-outline-secondary'"
                        :disabled="!link.url || cargandoPagina"
                        preserve-scroll
                        @click.prevent="cambiarPagina(link.url)"
                    >
                        <span v-html="link.label"></span>
                    </Link>
                </div>
            </div>
        </div>
    </div>

    <template v-if="validarModal()">
        <ModalBitacora
            v-model="mostrarModal"
            :title="tituloModal"
            :data="partidaSeleccionada"
            @close="cancelarModal"
        />
    </template>
</template>

<style scoped>
.card .table {
    margin-bottom: 2px !important;
}
</style>
