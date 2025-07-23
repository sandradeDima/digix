<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import { ref, reactive, onMounted } from "vue";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";
import DialogModal from "@/Components/DialogModal.vue";
import DialogModalB from "@/Components/DialogModalB.vue";

const props = defineProps({
    errors: Object,
    mesa: Object,
    partida: Object,
    jugadores_partida: Array,
    cartas_comunitarias: Array,
    lista: Array,
    ronda_disponible: Number,
});

const ronda = ref(null);
const cartasComunitarias = ref([]);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);
var mesa_selec = null;
var ronda_finalizada = ref(false);
const copied = ref(false);
const showCartasJugador = ref(true);
const botesPartida = ref([]);

const form = useForm({
    codigo_dispositivo: 0,
    codigo_mesa: null,
});
const onloadList = () => {
    console.log("mensamounted", props.device_relacionado);
    console.log("ss", checkedListDevice);

    for (let item of props.device_relacionado) {
        checkedListDevice.value.push(item.id);
    }
};

const lookupPlayerCards = (userId) => {
    const jp = props.jugadores_partida.find(j => j.id === userId);
    return jp?.detalle?.cartas ?? [];
};
const suitSymbol= (palo)=>{
    const map = {
        picas:      '♠',   // spades
        corazones:  '♥',   // hearts
        diamantes:  '♦',   // diamonds
        treboles:   '♣'    // clubs
    };
    return map[palo] ?? palo;
}

const submitPreflop = () => {
    console.log("lis", showCartasJugador);
    showCartasJugador.value = true;

    /*
    router.post(route('partida.repartircarta_preflop'), {
        mesa_id:props.mesa.id,
        selected_dispositivos:checkedListDevice.value,
    },{
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
    */
};

const submitCartasComunitarias = (nroRonda, nombRonda, estadoFinal) => {
    console.log("Flattened props:", { ...props });
    console.log("Flattened props:", { ...props.partida });
    console.log(nroRonda);
    return axios
        .post(route("partida.get_cartas_comunitarias"), {
            mesa_id: props.mesa.id,
            partida_id: props.partida.id,
            ronda_nombre: nombRonda,
            nro_ronda: nroRonda,
            estadoFinal: estadoFinal,
        })
        .then((response) => {
            console.log("res", response);
            let resp = response.data;
            if (resp.code === 200 && resp.ronda !== null) {
                ronda.value = response.data.ronda;
                 if(nroRonda!=4 && nombRonda!='river'){
                    cartasComunitarias.value =
                    response.data.ronda.cartas_comunitarias;
                 }
                
            }
            reloadPage();
            mostrar_mensaje("Cartas", response.data.message);

            getCartasComunitarias(props.partida.id);
        });
};

const showSweetMessage = (estado, mensaje = null) => {
    Sweetpage_message.show_message_alert(estado, mensaje);
};
const reloadPage = () => {
    router.get(route("mesa.controlar_juego", props.mesa.slug));
};
function show_pregunta_iniciar_partida(mesaId) {
    Swal.fire({
        title: "¿Está seguro de iniciar la partida?",
        text: "",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Si",
    }).then((result) => {
        if (result.isConfirmed) {
            action_post_inciar_partida(mesaId);
        }
    });
}
async function verGanadorBote(potID, partidaID) {
    const { data } = await axios.post('/admin/determinar_ganador_bote', {
        pot_id: potID, partida_id: partidaID
    });

    const winnerRows = data.winner.rankings.filter(r => r.place === 1);
    const winnerIds  = winnerRows.map(r => r.player_id);

    const winnersInfo = winnerIds
        .map(id => props.jugadores_partida.find(j => j.id === id))
        .filter(Boolean);

    const winnerLines = winnersInfo.map(w => {
        const row = winnerRows.find(r => r.player_id === w.id);
        const cardsPretty = row.main_cards
            .map(c => `${c.valor} ${suitSymbol(c.palo)}`)
            .join(' – ');
        return `
      <strong>${w.username}</strong> (id ${w.id})<br>
      <em>${row.hand_name}</em><br>
      ${cardsPretty}
    `;
    }).join('<hr>');

    Swal.fire({
        title: `Ganador(es) del bote #${potID}`,
        html:  winnerLines,
        icon:  'success',
        showCancelButton: true,
        confirmButtonText: 'Asignar ganador',
        cancelButtonText:  'Volver',
    }).then(res => {
        if (res.isConfirmed) winnersInfo.forEach(w => determinarGanadorBote(w.id, potID));
    });
}


function determinarGanadorBote(user_id, PotID) {
    Swal.fire({
        title: "El jugador con Id: ${user_id}, ha sido asignado ganador del bote: ${PotID}",
    icon:"success",
        showCancelButton
:
    false,
        confirmButtonColor
:
    "#3085d6",
        confirmButtonText
:
    "Volver",
})
}

function show_pregunta_pausar_partida(mesaId) {
    Swal.fire({
        title: "¿Está seguro de pausar la partida?",
        text: "",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Si",
    }).then((result) => {
        if (result.isConfirmed) {
            action_post_pausar_partida(mesaId);
        }
    });
}

async function accion_post_iniciar_ronda_nueva(mesaId) {
    console.log(mesaId);
    let data = {
        mesa_id: mesaId,
    }
    let resp = await axios.post("/admin/iniciar_partida_nueva", data, null);
    console.log("respuesta ", resp);

    if (validar_respuesta(resp.data)) {
        console.log("fue exitoso deberia recargar");
        mostrar_mensaje("Partida", resp.data.message);
        reloadPage();
    } else {
        console.log("no fue exitoso no recarga");
        mostrar_mensaje("Partida", resp.data.message);
    }
}

async function action_post_inciar_partida(mesaId) {
    let data = {
        mesa_id: mesaId,
    };

    let resp = await axios.post("/admin/iniciar_partida", data, null);
    console.log("respuesta ", resp);

    if (validar_respuesta(resp.data)) {
        console.log("fue exitoso deberia recargar");
        mostrar_mensaje("Partida", resp.data.message);
        reloadPage();
    } else {
        mostrar_mensaje("Partida", resp.data.message);
    }
    //location.reload();
}

async function action_post_pausar_partida(mesaId) {
    let data = {
        mesa_id: mesaId,
    };
    let resp = await axios.post("/admin/pausar_partida", data, null);
    console.log("respuesta ", resp);
    mostrar_mensaje("Partida", resp.data.message);
    reloadPage();
}

function validar_respuesta(data) {
    if (data.code === 200 && data.status === "success") {
        console.log("fue exitoso");
        return true;
    }
    console.log("no fue exitoso");
    return false;
}

function mostrar_mensaje(titulo, texto) {
    Swal.fire({
        title: titulo,
        text: texto,
        icon: "info",
    });
}

onMounted(async () => {
    console.log(props.ronda_disponible);
    console.log(props.partida);
    cargarDatos();
    await getBotes(props.partida.id);
     await mostrar_cartas_comunitarias();
     
});

function mostrar_cartas_comunitarias(){
    console.log("cxargandoo cartas ",props.ronda_disponible);
    console.log("cxargandoo cartas ");
if(props.ronda_disponible==1 && props.partida.estado_partida != 'en_espera'   ){
    
         getCartasComunitarias(props.partida.id);
 }


  
                               

}
const cargarDatos = () => {
    cartasComunitarias.value = props.cartas_comunitarias || [];
    console.log("Community cards loaded:", cartasComunitarias.value);
};

const getBotes = async (partidaID) => {
    console.log(partidaID);

    let data = {
        partida_id: partidaID,
    }
    let resp = await axios.post("/admin/get_botes", data);
    console.log("respuesta ", resp.data);
    botesPartida.value = resp.data;

}
const getGanador = async (partidaId) => {
    console.log(props.mesa.id);
    let data = {
        partida_id: partidaId,
        mesaId: props.mesa.id,
    };

    let resp = await axios.post("/admin/get_ganador", data);
    console.log("respuesta ", resp);

    if (resp.data.code == 200) {
        reloadPage();
        ronda_finalizada.value = true;
    }
    console.log("respuesta ", resp.data.ganador.user_id);
    let mensaje = el
    ganador
    es: el
    jugador
    con
    id: $
    {
        resp.data.ganador.user_id
    }
    mostrar_mensaje("Partida", mensaje);
};

const getCartasComunitarias = async (partidaId) => {
    console.log(props.partida);
    let data = {
        partidaId: partidaId,
    };
    let resp = await axios.post(
        "/admin/get_cartas_comunitarias_finalizadas",
        data
    );
    console.log("respuesta getCartasComunitarias ", resp);
    cartasComunitarias.value = resp.data.cartas_comunitarias;
     if( !(props.ronda_disponible==1 && props.partida.estado_partida != 'en_espera' )  ){
      mostrar_mensaje("Partida", resp.data.message);
    }
   
};

const rondaNueva = async () => {
    Swal.fire({
        title: "¿Está seguro que deseas iniciar una ronda nueva?",
        text: "",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Si",
        cancelButtonText: "No",
    }).then((result) => {
        if (result.isConfirmed) {
            console.log(result);
            accion_post_iniciar_ronda_nueva(props.mesa.id);
        }
    });
}
const designarGanador = async (userId) => {
    let title_sw = "Estas seguro de designarle como ganador?";
    let resp = await Sweetpage_message.accion_con_confirmation(title_sw);
    if (resp) {
        // router.post(route('partida.designarGanador'), {
        let resp = await axios.post("/admin/designarGanador", {
            partidaId: props.partida.id,
            userId: userId,
        });
        console.log("res", resp);
        if (resp.data.code == 200) {
            showSweetMessage(true);
            reloadPage();
            ronda_finalizada.value = true;
        } else {
            showSweetMessage(false, resp.data.message);
        }
    }
};
</script>
<template>
    <AppLayout title="Mesa silla">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Mesa - Silla
            </h2>
        </template>
        <div class="card">
            <div class="card-header bg-default">
                <div class="form-row">
                    <div class="col-md-6">
                        <h3 class="card-title">{{ "Sillas de la mesa " }}</h3>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p class="m-0">
                            <b>Cod. Mesa:</b> {{ props.mesa.codigo }}
                        </p>
                        <p class="m-0">
                            <b>Descripción Mesa:</b>
                            {{ props.mesa.descripcion }}
                        </p>
                        <p class="m-0">
                            <b>Max. jugadores:</b>
                            {{ props.mesa.max_jugadores }}
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="fw-500 mb-1 text-uppercase">
                            <strong> Partida de la mesa </strong>
                        </p>
                        <p class="m-0">
                            <b>Codigo:</b> {{ props.partida.codigo }}
                        </p>
                        <p class="m-0">
                            <b>Estado partida:</b>
                            {{ props.partida.estado_partida }}
                        </p>
                        <p class="m-0">
                            <b>Monto total bote:</b>
                            {{ props.partida.monto_total_bote }}
                        </p>
                        <p class="m-0">
                            <b>Tiempo turno:</b>
                            {{ props.partida.tiempo_turno }} seg.
                        </p>
                    </div>
                </div>
                <hr/>
                <div class="row border border-2 mb-4 p-2">
                    <div class="col-12 mb-2">
                        <h3 class="text-center text-uppercase">
                            Control del juego de la partida
                        </h3>
                    </div>
                    <div class="col-md-4 mb-3">
                        <PrimaryButton
                            type="buttom"
                            @click="
                                show_pregunta_iniciar_partida(props.mesa.id)
                            "
                            v-if="props.jugadores_partida.length > 1"
                        >
                            Iniciar Partida
                        </PrimaryButton>
                        <PrimaryButton
                            type="buttom"
                            @click="show_pregunta_pausar_partida(props.mesa.id)"
                            v-if="props.partida.estado_partida != 'en_espera'"
                        >
                            <span
                                v-if="
                                    props.partida.estado_partida === 'en_curso'
                                "
                            >Pausar Partida</span
                            >
                            <span
                                v-if="
                                    props.partida.estado_partida === 'en_pausa'
                                "
                            >Continuar Partida</span
                            >
                        </PrimaryButton>
                    </div>

                    <div
                        class="col-md-8"
                        v-if="props.partida.estado_partida != 'en_espera'"
                    >
                        <PrimaryButton type="buttom" @click="submitPreflop()">
                            Cartas Preflop
                        </PrimaryButton>

                        <div
                            class="border border-3 p-2 d-flex flex-wrap"
                            v-if="props.ronda_disponible > 1"
                        >
                            <PrimaryButton
                                type="buttom"
                                @click="
                                    submitCartasComunitarias(2, 'flop', false)
                                "
                                v-if="2 <= props.ronda_disponible"
                            >
                                Mostrar Carta comunitaria Flop
                            </PrimaryButton>
                            <PrimaryButton
                                type="buttom"
                                @click="
                                    submitCartasComunitarias(3, 'turn', false)
                                "
                                v-if="3 <= props.ronda_disponible"
                            >
                                Mostrar Carta comunitaria Turn
                            </PrimaryButton>
                            <PrimaryButton
                                type="buttom"
                                @click="
                                    submitCartasComunitarias(4, 'river', false)
                                "
                                v-if="4 <= props.ronda_disponible"
                            >
                                Mostrar Carta comunitaria River
                            </PrimaryButton>
                            <button
                                class="btn btn-danger"
                                type="buttom"
                                @click="
                                    submitCartasComunitarias(4, 'river', true)
                                "
                                v-if="5 <= props.ronda_disponible"
                            >
                                Finalizar ronda
                            </button>
                        </div>
                        <div class="border border-3 p-2" v-else>
                            <button class="btn btn-success" type="buttom" @click="getGanador(props.partida.id)">
                                Ver Ganador
                            </button>
                            <button
                                class="btn btn-info mx-1"
                                type="buttom"
                                @click="getCartasComunitarias(props.partida.id)"
                            >
                                Ver cartas comunitarias
                            </button>
                            <button
                                class="btn btn-danger"
                                type="buttom"
                                @click="rondaNueva()"
                            >
                                Iniciar Ronda Nueva
                            </button>

                            <p>Las rondas ya fueron finalizadas</p>

                            <div class="border border-3 p-2" v-if="botesPartida && botesPartida.length">
                                <!-- GOOD  –  bote is in scope for *all* inner elements -->
                                <div v-for="bote in botesPartida" :key="bote.pot_id" class="border p-3 mb-3">

                                    <div class="d-flex justify-content-between mb-2">
                                        <h5 class="m-0">Bote: {{ bote.amount }}</h5>
                                        <button class="btn btn-primary btn-sm"
                                                @click="verGanadorBote(bote.pot_id, props.partida.id)">
                                            Ver ganador
                                        </button>
                                    </div>

                                    <div v-for="player in bote.eligible_players"
                                         :key="player.user_id"
                                         class="border rounded p-2 mb-1">

                                        <div class="d-flex justify-content-between mb-1">
                                            <span>{{ player.name }}</span>
                                            <button class="btn btn-success btn-sm"
                                                    @click="determinarGanadorBote(player.user_id, bote.pot_id)">
                                                Determinar ganador
                                            </button>
                                        </div>

                                        <!-- player cards -->
                                        <div class="d-flex gap-1"
                                             v-if="lookupPlayerCards(player.user_id).length">
                                            <div v-for="c in lookupPlayerCards(player.user_id)"
                                                 :key="c.valor + c.palo"
                                                 class="card border border-2 text-center"
                                                 style="width:4rem">
                                                <div class="card-body p-1">
                                                    <small class="fw-bold">{{ c.valor }}</small><br>
                                                    <small>{{ suitSymbol(c.palo) }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
                <div class="row border border-2 mb-3">
                    <div class="col-12 mb-2">
                        <h3 class="text-center text-uppercase">
                            JUGADORES EN JUEGO
                        </h3>
                    </div>
                    <div class="col-md-12">
                        <!-- <p class="fw-500"> <strong> Jugadores de la partida </strong> </p> -->
                        <div
                            class="d-flex justify-content-center gap-2 mb-4 flex-wrap"
                        >
                            <div
                                class="card"
                                style="width: 14rem"
                                v-for="(item, index) in jugadores_partida"
                                :key="index"
                            >
                                <div class="card-header p-1 text-center">
                                    <i class="fas fa-user fs-3"></i>
                                    <i
                                        class="fas fa-award mx-1"
                                        v-if="item.detalle.es_ganador"
                                    ></i>
                                </div>
                                <div class="card-body p-2">
                                    <h5 class="card-title mb-1">
                                        {{ item.username }}
                                    </h5>

                                    <b>Rol: </b>
                                    <small
                                        class=""
                                        v-if="item.detalle.is_dealer"
                                    >Dealer
                                    </small>
                                    <small v-if="item.detalle.is_small_blind">
                                        Small blind</small
                                    >
                                    <small v-if="item.detalle.is_big_blind">
                                        Big Blind</small
                                    >

                                    <p class="m-0">
                                        <b>Es ganador: </b>
                                        <span v-if="item.detalle.es_ganador"
                                        >Si</span
                                        >
                                        <span v-else>No</span>
                                    </p>
                                    <p class="m-0">
                                        <b>Posición: </b
                                        >{{
                                            item.detalle
                                                .posicion_jugador_en_silla
                                        }}
                                    </p>
                                    <div class="flex">
                                        <span class="me-2 fs-6"
                                        ><b> Apuesta:</b>
                                        </span>
                                        <span
                                            class="badge bg-primary rounded-pill"
                                        >{{ item.detalle.apuesta }}</span
                                        >
                                    </div>
                                </div>
                                <div class="card-footer p-2">
                                    <span class="me-2 fs-6"><b>Cartas:</b></span>
                                    <div class="d-flex justify-content-center gap-2">
                                        <div
                                            class="playing-card"
                                            v-for="(itemcarta, index) in item.detalle.cartas"
                                            :key="index"
                                        >
                                            <div class="card-value">{{ itemcarta.valor }}</div>
                                            <div class="card-suit" :data-suit="suitSymbol(itemcarta.palo)">{{ suitSymbol(itemcarta.palo) }}</div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-center mt-1" v-if="props.ronda_disponible == 1">
                                        <button class="btn btn-sm btn-success py-1" @click="designarGanador(item.id)">
                                            Winner
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- <pre>
                            {{ jugadores_partida }}
                        </pre>  -->
                    </div>
                </div>
                <div class="row border border-2 mb-3">
                    <div class="col-12 mb-2">
                        <h3 class="text-center text-uppercase">
                            Cartas comunitarias
                        </h3>
                    </div>
                    <div class="col-md-12 mb-3">
                        <div class="d-flex justify-content-center gap-2">
                            <div
                                class="playing-card community"
                                v-for="(item, index) in cartasComunitarias"
                                :key="index"
                            >
                                <div class="card-value">{{ item.valor }}</div>
                                <div class="card-suit" :data-suit="suitSymbol(item.palo)">{{ suitSymbol(item.palo) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <CancelButton :href="route('mesa.index')">
                    Cancelar
                </CancelButton>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* require('@vueform/multiselect/themes/default.css'); */
.contador {
    width: 2rem;
}

.input-file {
    width: 100%;
}

.btn-cancelar {
    margin-left: 3px;
}

.carta_palo_jugador {
    font-size: 13px;
}

.item_jugador {
    width: 15rem;
}

.playing-card {
    width: 60px;
    height: 90px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    font-weight: 600;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s;
}

.playing-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.playing-card.community {
    width: 80px;
    height: 120px;
    font-size: 1.25rem;
    background: #f8fafc;
    border: 2px solid #e2e8f0;
}

.card-value {
    font-size: 1.25rem;
    color: #2d3748;
    margin-bottom: 0.25rem;
}

.card-suit {
    font-size: 1.5rem;
    line-height: 1;
}

.card-suit[data-suit="♥"],
.card-suit[data-suit="♦"] {
    color: #e53e3e;
}

.card-suit[data-suit="♠"],
.card-suit[data-suit="♣"] {
    color: #2d3748;
}
</style>
