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
import { ref, reactive, onMounted, computed } from "vue";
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
  estado_ronda_finalizada: Boolean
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
  for (let item of props.device_relacionado) {
    checkedListDevice.value.push(item.id);
  }
};

const lookupPlayerCards = (userId) => {
  const jp = props.jugadores_partida.find((j) => j.id === userId);
  return jp?.detalle?.cartas ?? [];
};
const suitSymbol = (palo) => {
  const map = {
    picas: "♠", // spades
    corazones: "♥", // hearts
    diamantes: "♦", // diamonds
    treboles: "♣", // clubs
  };
  return map[palo] ?? palo;
};

const getSuitColor = (palo) => {
  const redSuits = ['corazones', 'diamantes'];
  return redSuits.includes(palo) ? 'red-suit' : 'black-suit';
};

const submitPreflop = () => {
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
  return axios
    .post(route("partida.get_cartas_comunitarias"), {
      mesa_id: props.mesa.id,
      partida_id: props.partida.id,
      ronda_nombre: nombRonda,
      nro_ronda: nroRonda,
      estadoFinal: estadoFinal,
    })
    .then((response) => {
      let resp = response.data;
      if (resp.code === 200 && resp.ronda !== null) {
        ronda.value = response.data.ronda;
        if (nroRonda != 4 && nombRonda != "river") {
          cartasComunitarias.value = response.data.ronda.cartas_comunitarias;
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
async function show_pregunta_iniciar_partida(mesaId) {

  let title_sw = "¿Está seguro de iniciar la partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
    action_post_inciar_partida(mesaId);
  }
}
async function verGanadorBote(potID, partidaID) {
  const { data } = await axios.post("/admin/determinar_ganador_bote", {
    pot_id: potID,
    partida_id: partidaID,
  });

  const winnerRows = data.winner.rankings.filter((r) => r.place === 1);
  const winnerIds = winnerRows.map((r) => r.player_id);

  const winnersInfo = winnerIds
    .map((id) => props.jugadores_partida.find((j) => j.id === id))
    .filter(Boolean);

  const winnerLines = winnersInfo
    .map((w) => {
      const row = winnerRows.find((r) => r.player_id === w.id);
      const cardsPretty = row.main_cards
        .map((c) => `${c.valor} ${suitSymbol(c.palo)}`)
        .join(" – ");
      return `
      <strong>${w.username}</strong> (id ${w.id})<br>
      <em>${row.hand_name}</em><br>
      ${cardsPretty}
    `;
    })
    .join("<hr>");

  Swal.fire({
    title: `Ganador(es) del bote #${potID}`,
    html: winnerLines,
    icon: "success",
    confirmButtonColor: "green",
    cancelButtonColor: "darkgray",
    showCancelButton: true,
    confirmButtonText: "Asignar ganador",
    cancelButtonText: "Volver",
  }).then((res) => {
    if (res.isConfirmed) winnersInfo.forEach((w) => asignarGanadorBote(potID, w.id));
  });
}


async function show_pregunta_pausar_partida(mesaId) {

  let title_sw = "¿Está seguro de pausar la partida?";
  let text_sw = "Podras reanudar la partida cuando quieras.";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw,text_sw);
  if (resp) {
    action_post_pausar_partida(mesaId);
  }

}

async function accion_post_iniciar_ronda_nueva(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  try {
    let resp = await axios.post("/admin/iniciar_partida_nueva", data, null);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function accion_post_finalizar_partida() {
  let data = {
    mesa_id: props.mesa.id,
  };
  try {
    let resp = await axios.post("/admin/finalizar_partida", data);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function action_post_inciar_partida(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  console.log("iniciando partida");
  try {
    let resp = await axios.post("/admin/iniciar_partida", data, null);

    console.log("res",resp);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function action_post_pausar_partida(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  let resp = await axios.post("/admin/pausar_partida", data, null);
  mostrar_mensaje("Partida", resp.data.message);
  reloadPage();
}

function validar_respuesta(data) {
  if (data.code === 200 && data.status === "success") {
    return true;
  }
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
  cargarDatos();
  if(validarPartida.value){
    await getBotes(props.partida.id);
    await mostrar_cartas_comunitarias();
  }
  
  
});

function mostrar_cartas_comunitarias() {
  if (props.ronda_disponible == 1 && props.partida.estado_partida != "esperando_inicio") {
    getCartasComunitarias(props.partida.id);
  }
}
const cargarDatos = () => {
  cartasComunitarias.value = props.cartas_comunitarias || [];
};

const getBotes = async (partidaID) => {
  let data = {
    partida_id: partidaID,
  };
  let resp = await axios.post("/admin/get_botes", data);
  botesPartida.value = resp.data;
};
const getGanador = async (partidaId) => {
  let data = {
    partida_id: partidaId,
    mesaId: props.mesa.id,
  };

  let resp = await axios.post("/admin/get_ganador", data);

  if (resp.data.code == 200) {
    reloadPage();
    ronda_finalizada.value = true;
  }
  let mensaje = el;
  ganador;
  es: el;
  jugador;
  con;
  id: $;
  {
    resp.data.ganador.user_id;
  }
  mostrar_mensaje("Partida", mensaje);
};

const getCartasComunitarias = async (partidaId) => {
  try {
    console.log(partidaId);
      let data = {
        partidaId: partidaId,
      };
      let resp = await axios.post("/admin/get_cartas_comunitarias_finalizadas", data);
      console.log("res comu",resp);
      let conDato= resp.data.cartas_comunitarias.length;
      if(resp.data.code == 200){
        console.log("conDato",conDato);
        cartasComunitarias.value = resp.data.cartas_comunitarias;
        if(conDato == 0){
          console.log("conDatoingresa",conDato);
          Sweetpage_message.show_message_alert(true, "No existen cartas comunitarias, aún no se ha finalizado la ronda");
        }
        else{
          Sweetpage_message.show_message_alert(true, resp.data.message);
        }
      }
      // if (!(props.ronda_disponible == 1 && props.partida.estado_partida != "esperando_inicio")) {
      //   mostrar_mensaje("Partida", resp.data.message);
      // }  
  } catch (error) {
    console.log(error);
  }
  
};
const asignarGanadorBote = async (potId, userId) => {
  console.log(potId, userId);
  let data = {
    partida_id: props.partida.id,
    pot_id: potId,
    user_id: userId,
    mesa_id: props.mesa.id,
  };
  let resp = await axios.post("/admin/asignar_ganador_bote", data);
  console.log(resp);
  if (resp.data.code == 200) {
    Swal.fire({
    title: `El jugador con Id: ${userId}, ha sido asignado ganador del bote: ${potId}`,
    icon: "success",
    showCancelButton: false,
    confirmButtonColor: "#3085d6",
    confirmButtonText: "Volver",
  });
  reloadPage();
    // ronda_finalizada.value = true;
  } else {
    showSweetMessage(false, resp.data.message);
  }
};

const rondaNueva = async () => {

  let title_sw = "¿Está seguro que deseas iniciar una nueva partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
     accion_post_iniciar_ronda_nueva(props.mesa.id);
  }

};
const finalizarPartida = async () => {

  let title_sw = "¿Está seguro que deseas finalizar la partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
    accion_post_finalizar_partida(props.mesa.id);
  }


};
const asignarGanador = async (item) => {
  let title_sw = item.detalle.es_ganador 
    ? "¿Estás seguro de quitarle el trofeo a este jugador?" 
    : "¿Estás seguro de designarle como ganador?";

  let resp = await Sweetpage_message.accion_message_confirmation(title_sw,'Podrás revertir esto!');
  if (resp) {

    let resp = await axios.post("/admin/asignar_ganador", {
      partida_id: props.partida.id,
      jugador_id: item.detalle.user_id,
      accion: item.detalle.es_ganador ? 'quitar' : 'asignar'
    });
    console.log("resp asig",resp);
    console.log(resp.data.code);
    if (resp.data.code == 200) {
      showSweetMessage(true);
      reloadPage();
      ronda_finalizada.value = true;
    } else {
      showSweetMessage(false, resp.data.message);
    }
  }
};

const stringToColor = (str) => {
  let hash = 0;
  for (let i = 0; i < str.length; i++) {
    hash = str.charCodeAt(i) + ((hash << 5) - hash);
  }
  const color = `hsl(${hash % 360}, 70%, 60%)`;
  return color;
};

const getInitials = (name) => {
  return name
    .split(" ")
    .map((part) => part[0])
    .join("")
    .toUpperCase();
};

const validarPartida = computed(() => {
  return props.partida !== null
})

/* */
</script>
<template>
  <AppLayout title="Mesa silla">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Control del Juego</h2>
    </template>

    <div class="card">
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
        <div class="d-flex justify-content-between">
          <div><h3 class="card-title">Control del Juego</h3></div>
        </div>
      </div>
      <div class="card-body" style="padding: 0px !important">

        <div class="poker-room">
          <!-- Panel izquierdo - Información de Mesa -->
          <div class="left-panel">
            <div class="side-panel">
              <div class="panel-header"><i class="fas fa-table"></i> Mesa</div>
              <div class="panel-content">
                <div class="info-item">
                  <span class="label">Código:</span>
                  <span class="value highlight">{{ props.mesa.codigo }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Descripción:</span>
                  <span class="value highlight">{{ props.mesa.descripcion }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Max. Jugadores:</span>
                  <span class="value highlight">{{ props.mesa.max_jugadores }}</span>
                </div>
              </div>
            </div>
            <div class="side-panel mt-2">
              <div class="panel-header"><i class="fas fa-table"></i> Partida</div>
              <div class="panel-content" v-if="validarPartida">
                <div class="info-item">
                  <span class="label">Automático:</span>
                  <input
                    class="form-check-input"
                    type="checkbox"
                    id="flexSwitchCheckDefault"
                    checked
                    disabled
                  />
                </div>

                <div class="info-item">
                  <span class="label">Código:</span>
                  <span class="value highlight">{{ props.partida.codigo }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Estado:</span>
                  <span class="value highlight">{{ props.partida.estado_partida }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Monto Total Bote:</span>
                  <span class="value highlight">{{
                    props.partida.monto_total_bote
                  }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Tiempo Turno:</span>
                  <span class="value highlight">{{ props.partida.tiempo_turno }}</span>
                </div>

              </div>
            </div>
            <div class="side-panel mt-2">
              <div class="panel-header">
                <i class="fas fa-table"></i> Control del Juego
              </div>
              <div class="panel-content">
                <div class="action-buttons">
                  <PrimaryButton
                  
                    type="buttom"
                    @click="show_pregunta_iniciar_partida(props.mesa.id)"
                    
                  >
                    Iniciar Partida
                  </PrimaryButton>

                  <PrimaryButton
                    type="buttom"
                    @click="reloadPage"
                    title="Actualizar jugadores"
                    class="d-flex gap-2 justify-content-center align-items-center"
                  >
                  <i class="fas fa-sync-alt"></i>  Actualizar
                  </PrimaryButton>

                  <PrimaryButton
                    style="background: orange"
                    type="buttom"
                    @click="show_pregunta_pausar_partida(props.mesa.id)"
                    v-if="validarPartida && props.partida.estado_partida != 'esperando_inicio'"
                  >
                    <span v-if="props.partida.estado_partida === 'activa'"
                      >Pausar Partida</span
                    >
                    <span v-if="props.partida.estado_partida === 'pausada'"
                      >Continuar Partida</span
                    >
                  </PrimaryButton>
                  <div class="d-flex flex-column gap-2" v-if="validarPartida && props.partida?.estado_partida != 'esperando_inicio'">
                    <!-- <PrimaryButton
                      type="buttom"
                      class="btn btn-info"
                      @click="submitPreflop()"
                    >
                      Cartas Preflop
                    </PrimaryButton> -->

                    <div class="d-flex flex-column gap-2" v-if="props.ronda_disponible > 1">
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(2, 'flop', false)"
                        v-if="2 <= props.ronda_disponible"
                      >
                        Mostrar Carta comunitaria Flop
                      </PrimaryButton>
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(3, 'turn', false)"
                        v-if="3 <= props.ronda_disponible"
                      >
                        Mostrar Carta comunitaria Turn
                      </PrimaryButton>
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(4, 'river', false)"
                        v-if="4 <= props.ronda_disponible"
                      >
                        Mostrar Carta comunitaria River
                      </PrimaryButton>
                      <button
                        class="btn btn-danger"
                        type="buttom"
                        @click="submitCartasComunitarias(4, 'river', true)"
                        v-if="5 <= props.ronda_disponible"
                      >
                        Finalizar ronda
                      </button>
                    </div>
                    <div class="d-flex flex-column gap-2" v-else>
                      <!-- <PrimaryButton
                        class="btn btn-info"
                        type="buttom"
                        @click="getGanador(props.partida.id)"
                      >
                        Ver Ganador
                      </PrimaryButton> -->
                      <PrimaryButton
                        class="btn btn-info mx-1"
                        type="buttom"
                        @click="getCartasComunitarias(props.partida.id)"
                      >
                        Ver cartas comunitarias
                      </PrimaryButton>
                      <PrimaryButton type="buttom" @click="rondaNueva()">
                        Iniciar Nueva Partida
                      </PrimaryButton>
                      <PrimaryButton type="buttom" @click="finalizarPartida()">
                        Finalizar Partida
                      </PrimaryButton>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
           <!-- <div style="background-color: #1f2937;">
              <pre class="text-white">
              {{jugadores_partida}}
              <br>
              Ronda Disponible: {{ ronda_disponible }}
              <br>
              {{ cartas_comunitarias }}
            </pre>
           </div> -->
          
          <!-- Mesa central ovalada con jugadores -->
          <div class="table-container">
            <div class="oval-table">
              <!-- Contenedor principal de jugadores -->
              <div class="community-cards">
                <div
                  class="player-center-card"
                  v-for="(item, index) in jugadores_partida"
                  :key="index"
                >
                  <div class="row">
                    <div class="col-auto">
                      <div
                        class="player-center-avatar"
                        :style="{ backgroundColor: stringToColor(item.username) }"
                      >
                        {{ getInitials(item.name) }}
                      </div>
                    </div>
                    <div class="col align-content-center">
                      <div class="d-flex align-items-center">
                        {{ item.name }}
                        <i
                          v-if="item.detalle.es_ganador"
                          class="fas fa-crown text-warning ms-2"
                          title="Ganador"
                        ></i>
                      </div>
                    </div>
                  </div>
                  <div class="row m-0">
                    <div class="col-auto">
                      <div>
                        <span class="label">Rol:</span>
                        <small class="value highlight ms-1" v-if="item.detalle.is_dealer"
                          >Dealer
                        </small>
                        <small
                          class="value highlight ms-1"
                          v-if="item.detalle.is_small_blind"
                        >
                          Small blind</small
                        >
                        <small
                          class="value highlight ms-1"
                          v-if="item.detalle.is_big_blind"
                        >
                          Big Blind</small
                        >
                      </div>
                      <div>
                        <span class="label">Es ganador:</span>
                        <span class="value highlight ms-1" v-if="item.detalle.es_ganador"
                          >Si</span
                        >
                        <span class="value highlight ms-1" v-else>No</span>
                      </div>
                      <div>
                        <span class="label">Posición:</span>
                        <span class="value highlight ms-1">{{
                          item.detalle.posicion_jugador_en_silla
                        }}</span>
                      </div>
                      <div>
                        <span class="label">Apuesta:</span>
                        <span class="value highlight ms-1">{{
                          item.detalle.apuesta
                        }}</span>
                      </div>
                    </div>
                    <div class="col-auto">
                      <div>
                        <div class="d-flex justify-content-center gap-2">
                          <div
                            class="playing-card"
                            v-for="(itemcarta, index) in item.detalle.cartas"
                            :key="index"
                          >
                            <div class="card-value">{{ itemcarta.valor }}</div>
                            <div
                              class="card-suit"
                              :data-suit="suitSymbol(itemcarta.palo)"
                            >
                              {{ suitSymbol(itemcarta.palo) }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div
                    class="d-flex justify-content-center mt-1"
                    v-if="props.estado_ronda_finalizada"
                  >
                    <button
                    :class="[
                        'btn btn-sm py-1 text-white', 
                        item.detalle.es_ganador ? 'btn-danger' : 'btn-success'
                      ]"
                      @click="asignarGanador(item)"
                    >
                    <i :class="['fas', item.detalle.es_ganador ? 'fa-times' : 'fa-trophy']"></i>
                    {{ item.detalle.es_ganador ? 'Quitar Ganador' : 'Winner' }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Cartas comunitarias debajo de los jugadores -->
              <div class="community-cards-below" v-if="cartasComunitarias.length > 0">
                <div class="info-item">
                  <span class="label">Cartas Comunitarias:</span>
                </div>
                <div class="community-cards" >
                  <div
                    class="playing-card community"
                    v-for="(item, index) in cartasComunitarias"
                    :key="index"
                  >
                    <div class="card-value">{{ item.valor }}</div>
                    <div class="card-suit" :data-suit="suitSymbol(item.palo)">
                      {{ suitSymbol(item.palo) }}
                    </div>
                  </div>
                </div>
              </div>

              
              <div
                v-if="botesPartida && botesPartida.length && props.ronda_disponible <= 1"
              >
                <!-- GOOD  –  bote is in scope for *all* inner elements -->
                <div
                  v-for="bote in botesPartida"
                  :key="bote.pot_id"
                  class="community-cards-below"
                >
                  <div class="pot-header text-white">
                    <div class="pot-title">
                      <span class="pot-label">Bote:</span>
                      <span class="pot-amount">{{ bote.amount }}</span>
                    </div>

                    <div class="pot-actions">
                      <!-- Show Ver Ganador button only if no winner assigned -->
                      <button
                        v-if="!bote.ganador"
                        class="btn btn-info btn-sm btn-view-winner"
                        @click="verGanadorBote(bote.pot_id, props.partida.id)"
                      >
                        <i class="fas fa-eye mx-1 text-white"></i>
                        Ver ganador
                      </button>

                      <!-- Show winner message if winner is assigned -->
                      <span v-else class="winner-chip">
                        <i class="fas fa-trophy me-1"></i>
                        ¡Ganador del bote!
                        <span v-if="bote.ganador" class="winner-name">{{ bote.ganador.name }}</span>
                      </span>
                    </div>
                  </div>
                  <div class="community-cards">
                    <div v-for="player in bote.elegible_players" :key="player.user_id">
                      <div class="d-flex justify-content-between">
                        <span>{{ player.name }}</span>
                      </div>

                      <!-- player cards -->
                      <div
                        class="player-cards-container mb-2"
                        v-if="lookupPlayerCards(player.user_id).length"
                      >
                        <div
                          v-for="c in lookupPlayerCards(player.user_id)"
                          :key="c.valor + c.palo"
                          class="playing-card"
                          :class="getSuitColor(c.palo)"
                        >
                          <div class="card-content">
                            <div class="card-value">{{ c.valor }}</div>
                            <div class="card-suit">{{ suitSymbol(c.palo) }}</div>
                          </div>
                        </div>
                      </div>

                      <!-- Button area - always reserve space for consistent height -->
                      <div class="player-actions">
                        <button
                          v-if="!bote.ganador"
                          class="btn btn-success btn-sm text-white"
                          @click="asignarGanadorBote(bote.pot_id, player.user_id)"
                        >
                          <i class="fas fa-thumbs-up mx-1"></i> Determinar ganador
                        </button>
                        <!-- Empty space placeholder when winner is assigned -->
                        <div v-else class="button-placeholder"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <CancelButton :href="route('mesa.listar')">
            <i class="fas fa-reply"></i> &nbsp; Salir
          </CancelButton>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.contador {
  width: 2rem;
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
  /* width: 80px; */
  /* height: 120px; */
  font-size: 1.25rem;
  background: #f8fafc;
  border: 2px solid #e2e8f0;
}

.card-value {
  font-size: 20px;
  color: #2d3748;
  font-weight: 800;
  /* margin-bottom: 0.25rem; */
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

/* Layout principal */
.poker-room {
  display: grid;
  grid-template-columns: 20% 1fr;
  height: 100%;
  gap: 15px;
  padding: 20px;
  box-sizing: border-box;
  color: white;
  font-family: "Arial", sans-serif;
}

/* Paneles laterales */
.side-panel {
  background: rgba(0, 40, 20, 0.8);
  border-radius: 10px;
  border: 1px solid rgba(212, 175, 55, 0.3);
  box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.panel-header {
  background: rgba(0, 80, 40, 0.9);
  /* color: #d4af37; */
  padding: 12px 15px;
  font-size: 1.1rem;
  font-weight: bold;
  border-bottom: 1px solid rgba(212, 175, 55, 0.2);
  display: flex;
  align-items: center;
  gap: 10px;
}

.panel-content {
  padding: 15px;
  flex-grow: 1;
  display: flex;
  flex-direction: column;
}

/* Información de mesa */
.info-item {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
  padding-bottom: 12px;
  border-bottom: 1px dashed rgba(255, 255, 255, 0.1);
  flex-wrap:wrap;
}

.label {
  color: #d4af37;
  font-weight: bold;
}

.value {
  color: white;
}

.highlight {
  color: white;
  font-weight: bold;
  text-shadow: 0 0 5px rgba(255, 204, 0, 0.5);
}

/* Botones de acción */
.action-buttons {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 15px;
  width: 100%;
}

.poker-btn {
  padding: 10px;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s;
}

.poker-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.poker-btn:active {
  transform: translateY(0);
}

.fold {
  background: #dc3545;
  color: white;
}

.call {
  background: #28a745;
  color: white;
}

.raise {
  background: #ffc107;
  color: #212529;
}

/* Mesa central */
.table-container {
  position: relative;
  width: 100%;
  height: 100%;
  /* display: flex; */
  justify-content: center;
  align-items: center;
}

.oval-table {
  position: relative;
  width: 100%;
  height: 100%;
  background: #0b4b34;
  border-radius: 20px;
  border: 15px solid #1a3a2a;
  box-shadow: inset 0 0 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 0, 0, 0.8);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  padding: 20px;
}

/* Contenedor de jugadores en el centro */
.players-center-container {
  display: flex;
  /* grid-template-columns: repeat(3, 1fr); */
  gap: 15px;
  width: 90%;
  margin: 0 auto;
}

.player-center-card {
  background: rgba(0, 60, 30, 0.7);
  border-radius: 10px;
  padding: 15px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  position: relative;
  border: 2px solid transparent;
  transition: all 0.3s ease;
  /* width: 250px; */
}

.player-center-card.active {
  border-color: #d4af37;
  box-shadow: 0 0 15px rgba(212, 175, 55, 0.5);
  transform: translateY(-5px);
}

.player-center-card.folded {
  opacity: 0.6;
}

.player-center-card.self {
  border-color: #17a2b8;
}

.player-center-avatar {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  color: white;
  position: relative;
}

.dealer-chip {
  position: absolute;
  bottom: -5px;
  right: -5px;
  width: 20px;
  height: 20px;
  background: white;
  color: black;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: bold;
}

.player-center-info {
  text-align: center;
}

.player-center-name {
  font-weight: bold;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 120px;
}

.player-center-stats {
  display: flex;
  gap: 10px;
  margin-top: 5px;
}

.player-center-chips {
  color: #d4af37;
  font-weight: bold;
}

.player-center-bet {
  background: #d4af37;
  color: #0a3a2a;
  border-radius: 15px;
  padding: 2px 8px;
  font-size: 0.8rem;
  font-weight: bold;
}

.player-center-cards {
  display: flex;
  gap: 5px;
  margin-top: 5px;
}

.player-center-status {
  position: absolute;
  top: 5px;
  right: 5px;
  display: flex;
  flex-direction: column;
  align-items: center;
  font-size: 0.8rem;
}

.player-center-status i {
  font-size: 1rem;
}

.text-success {
  color: #28a745;
}

.text-danger {
  color: #dc3545;
}

.text-warning {
  color: #ffc107;
}

/* Cartas comunitarias */
.community-cards-below {
  margin-top: 30px;
  background: rgba(0, 40, 20, 0.8);
  border-radius: 10px;
  padding: 15px;
  /* width: 80%; */
  border: 1px solid rgba(212, 175, 55, 0.3);
}

.section-title {
  color: #d4af37;
  margin-bottom: 10px;
  font-size: 1.1rem;
  text-shadow: 0 0 5px rgba(0, 0, 0, 0.7);
}

.community-cards {
  display: flex;
  justify-content: center;
  gap: 10px;
}

.poker-card {
  width: 50px;
  height: 70px;
  background: white;
  border-radius: 5px;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 1.2rem;
  font-weight: bold;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
  position: relative;
  color: #333;
}

.poker-card:before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  border-radius: 5px;
  border: 1px solid rgba(0, 0, 0, 0.2);
}

.poker-card[class*="♥"],
.poker-card[class*="♦"] {
  color: #d40000;
}

.mini-card {
  width: 30px;
  height: 45px;
  font-size: 0.9rem;
  line-height: 45px;
}

/* Modal para subir apuesta */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.raise-modal {
  background: linear-gradient(to bottom, #0a3a2a, #062318);
  border: 1px solid #d4af37;
  border-radius: 10px;
  padding: 20px;
  width: 350px;
  max-width: 90%;
  box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
}

.raise-modal h3 {
  margin-top: 0;
  color: #d4af37;
  text-align: center;
}

.raise-options {
  margin: 20px 0;
}

.slider-container {
  margin-bottom: 20px;
}

.slider-container input[type="range"] {
  width: 100%;
  margin-bottom: 5px;
}

.slider-values {
  display: flex;
  justify-content: space-between;
  font-size: 0.8rem;
  color: #d4af37;
}

.raise-amount {
  display: flex;
  justify-content: space-between;
  margin-bottom: 15px;
  font-size: 1.1rem;
}

.raise-amount .label {
  color: white;
}

.raise-amount .value {
  color: #ffcc00;
  font-weight: bold;
}

.quick-buttons {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
}

.quick-buttons button {
  flex: 1;
  padding: 8px;
  background: rgba(212, 175, 55, 0.2);
  border: 1px solid #d4af37;
  border-radius: 5px;
  color: #d4af37;
  cursor: pointer;
  transition: all 0.2s;
}

.quick-buttons button:hover {
  background: rgba(212, 175, 55, 0.4);
}

.modal-actions {
  display: flex;
  gap: 10px;
}

.modal-actions button {
  flex: 1;
  padding: 10px;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  cursor: pointer;
}

.cancel-btn {
  background: #6c757d;
  color: white;
}

.confirm-btn {
  background: #d4af37;
  color: #0a3a2a;
}

/* Animaciones */
@keyframes pulse {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
  }
}

/* Responsividad */
@media (max-width: 1200px) {
  .poker-room {
    grid-template-rows: auto 1fr auto;
  }

  .players-center-container {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .poker-room {
    grid-template-columns: 1fr;
    grid-template-rows: auto 1fr auto;
  }

  .side-panel {
    width: 100%;
  }

  .players-center-container {
    grid-template-columns: 1fr;
  }

  .oval-table {
    width: 100%;
    height: 100%;
  }

  .table-container {
    order: 1;
  }
}

/* Player cards styling */
.player-cards-container {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.playing-card {
  width: 60px;
  height: 84px;
  border-radius: 8px;
  border: 2px solid #333;
  background: linear-gradient(145deg, #ffffff, #f8f9fa);
  box-shadow: 0 3px 6px rgba(0, 0, 0, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  font-weight: bold;
  transition: transform 0.2s ease;
}

.playing-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 12px rgba(0, 0, 0, 0.3);
}

.card-content {
  text-align: center;
  line-height: 1;
}

.card-value {
  font-size: 14px;
  font-weight: bold;
  margin-bottom: 4px;
}

.card-suit {
  font-size: 16px;
  line-height: 1;
}

.red-suit {
  color: #dc3545;
}

.black-suit {
  color: #212529;
}

/* Winner badge styling */
.badge.bg-success {
  background: linear-gradient(135deg, #28a745, #20c997) !important;
  box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

.badge.bg-warning {
  background: linear-gradient(135deg, #ffc107, #ffdb4d) !important;
  box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
  border: 1px solid #f0ad4e;
}

/* Player section separation */
.player-card {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  padding: 15px;
  backdrop-filter: blur(5px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
}

.player-card:hover {
  background: rgba(255, 255, 255, 0.08);
  border-color: rgba(255, 255, 255, 0.2);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.player-card + .player-card {
  border-top: 2px solid rgba(212, 175, 55, 0.3);
  margin-top: 20px;
}

/* Player header styling for consistent heights */
.player-header { display: grid; grid-template-rows: 20px 24px; align-items: start; }
.player-name { font-size: 1.05rem; line-height: 20px; font-weight: 600; }
.winner-badge, .winner-placeholder { height: 24px; display: flex; align-items: center; }
.winner-placeholder { visibility: hidden; }
.player-card { display: flex; flex-direction: column; }

.player-cards-container {
  flex: 1;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: flex-start;
}

/* Ensure both player boxes align and match heights naturally */
.players-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  align-items: stretch; /* stretch cards to same height */
}

.players-grid .player-card {
  height: 100%;
}

/* When using the two-column grid, don't add vertical separation rules */
.players-grid .player-card + .player-card {
  border-top: none;
  margin-top: 0;
}

/* Button area styling for consistent heights */
.player-actions {
  min-height: 35px;
  display: flex;
  align-items: flex-start;
  margin-top: 10px;
}

.button-placeholder {
  height: 31px; /* Same height as btn-sm */
  width: 100%;
}
</style>
