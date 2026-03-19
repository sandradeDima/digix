<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { ref, computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import ButtonGeneral from "@/Components/ButtonGeneral.vue";
import axios from "axios";
import PokerTableCompleto from "@/Components/Poker/PokerTableCompleto.vue";
const title = "Vista general de partida";

const props = defineProps({
  data: Object,
  mesa: Object
});


const localPartida = ref(props.data?.partida || props.data?.original?.data?.partida || null);
const localMesa = ref(props.mesa || props.data?.mesa || null);


const partida = computed(() => localPartida.value);
const mesa = computed(() => localMesa.value);

const mesaSeats = computed(() => {
  const max = mesa.value?.max_jugadores ?? 10;
  const seats = [];

  for (let i = 1; i <= max; i++) {
    const jugadorEnSilla = jugadoresMapeados.value.find(p => p.posicion_silla === i);
    
    seats.push({
      posicion: i,
      jugador: jugadorEnSilla || null // null representa silla vacía
    });
  }
  return seats;
});



const partidaData = ref({
  mesa: {
    id: 12,
    mesa_id: "mesa_12",
    estado: "activa",
    modalidad: "texas_holdem",
    small_blind: 10,
    big_blind: 20,
    ronda_actual: "river",
    bote_total: 1200,
  },
  partida: {
    id: 101,
    mesa_id: 12,
    ronda_actual: "river",
    jugadores: [
      {
        id: 1,
        name: "diego",
        username: "curie_master",
        email: "diego@curie.com",
        saldo: 0,
        avatar: "https://tse3.mm.bing.net/th/id/OIP.WyMp4X4bFKCw2Ns3M1DrXQHaJH?rs=1&pid=ImgDetMain&o=7&rm=3",
        estado_jugador: "eliminado",
        posicion_silla: 0,
        is_dealer: false,
        is_small_blind: false,
        is_big_blind: true,
        apuesta_ronda: 0,
        apuesta_partida: 600,
        cartas_privadas: [
          { valor: "A", palo: "diamantes" },
          { valor: "A", palo: "trébol" },
        ],
        es_turno: true,
        time_banks_restantes: 0,
      },
      {
        id: 2,
        name: "ana",
        username: "ana_poker",
        email: "ana@curie.com",
        saldo: 1800,
        avatar: "https://img.freepik.com/premium-vector/faceless-business-woman-vector_844724-14469.jpg",
        estado_jugador: "activo",
        posicion_silla: 1,
        is_dealer: true,
        is_small_blind: true,
        is_big_blind: false,
        apuesta_ronda: 300,
        apuesta_partida: 900,
        cartas_privadas: [
          { valor: "K", palo: "corazones" },
          { valor: "K", palo: "picas" },
        ],
        es_turno: false,
        time_banks_restantes: 2,
      },
      {
        id: 3,
        name: "omar",
        username: "omar_bluff",
        email: "omar@curie.com",
        saldo: 0,
        avatar: "https://tse3.mm.bing.net/th/id/OIP.WyMp4X4bFKCw2Ns3M1DrXQHaJH?rs=1&pid=ImgDetMain&o=7&rm=3",
        estado_jugador: "all_in",
        posicion_silla: 2,
        is_dealer: false,
        is_small_blind: false,
        is_big_blind: false,
        apuesta_ronda: 0,
        apuesta_partida: 300,
        cartas_privadas: [
          { valor: "Q", palo: "corazones" },
          { valor: "J", palo: "corazones" },
        ],
        es_turno: false,
        time_banks_restantes: 0,
      },
    ],
    cartas_comunitarias: {
      ronda_actual: "river",
      flop: [
        { valor: "2", palo: "corazones" },
        { valor: "K", palo: "picas" },
        { valor: "A", palo: "diamantes" },
      ],
      turn: [{ valor: "Q", palo: "trébol" }],
      river: [{ valor: "J", palo: "diamantes" }],
    },
    pozos: [
      {
        pot_id: 1,
        tipo: "main",
        monto: 900,
        estado: "cerrado",
      },
      {
        pot_id: 2,
        tipo: "side",
        monto: 300,
        estado: "cerrado",
      },
    ],
    ganadores: [
      {
        pot_id: 1,
        user_id: 2,
        monto_ganado: 900,
        jugada: "trio_de_reyes",
        cartas_finales: [
          { valor: "K", palo: "corazones" },
          { valor: "K", palo: "picas" },
          { valor: "K", palo: "trébol" },
          { valor: "2", palo: "corazones" },
          { valor: "J", palo: "diamantes" },
        ],
      },
      {
        pot_id: 2,
        user_id: 2,
        monto_ganado: 300,
        jugada: "trio_de_reyes",
        cartas_finales: [
          { valor: "K", palo: "corazones" },
          { valor: "K", palo: "picas" },
          { valor: "K", palo: "trébol" },
          { valor: "Q", palo: "trébol" },
          { valor: "J", palo: "diamantes" },
        ],
      },
    ],
    turno_actual: {
      jugador_id: null,
      fase: "finalizada",
      acciones_permitidas: [],
    },
  },
});


const manos = ref([
  {
    id: 101,
    hero: "diego",
    winner: "ana",
    pot: 1200,
    duration: "2m 31s",
    board: [
      // usamos la info de cartas comunitarias de partidaData por compatibilidad visual
      ...partidaData.value.partida.cartas_comunitarias.flop,
      ...partidaData.value.partida.cartas_comunitarias.turn,
      ...partidaData.value.partida.cartas_comunitarias.river,
    ],
    players: partidaData.value.partida.jugadores.map((j) => ({
      id: j.id,
      name: j.name,
      username: j.username, // agregado para mostrar username
      avatar: j.avatar,
      seat: j.posicion_silla,
      state: j.estado_jugador,
      hole: j.cartas_privadas,
      is_dealer: j.is_dealer,
      is_sb: j.is_small_blind,
      is_bb: j.is_big_blind,
      apuesta_ronda: j.apuesta_ronda,
      apuesta_partida: j.apuesta_partida,
      es_turno: j.es_turno,
    })),
    // acciones por calle
    actions: {
      Preflop: [
        { time: "00:05", player: "diego", seat: "S0", type: "raise", amount: 300, info: "Raise a 300" },
        { time: "00:07", player: "ana", seat: "S1", type: "call", amount: 300, info: "Call" },
        { time: "00:09", player: "omar", seat: "S2", type: "call", amount: 300, info: "Call" },
      ],
      Flop: [
        { time: "00:35", player: "diego", seat: "S0", type: "check", info: "Checked" },
        { time: "00:38", player: "ana", seat: "S1", type: "bet", amount: 500, info: "Bet 500" },
        { time: "00:40", player: "omar", seat: "S2", type: "fold", info: "Fold" },
      ],
      Turn: [
        { time: "01:02", player: "diego", seat: "S0", type: "call", amount: 500, info: "Call" },
        { time: "01:05", player: "ana", seat: "S1", type: "bet", amount: 800, info: "Bet 800" },
      ],
      River: [
        { time: "01:45", player: "ana", seat: "S1", type: "bet", amount: 150, info: "Small bet" },
        { time: "01:48", player: "diego", seat: "S0", type: "fold", info: "Fold" },
        { time: "01:50", player: "ana", seat: "S1", type: "show", info: "Muestra K K" },
      ],
    },
  },
  // Mano ejemplo adicional
  {
    id: 100,
    hero: "sofia",
    winner: "sofia",
    pot: 650,
    duration: "1m 10s",
    board: [{ valor: "A", palo: "corazones" }, { valor: "Q", palo: "diamantes" }, { valor: "7", palo: "espadas" }],
    players: [
      { id: 10, name: "marcos", username: "marcos_joker", avatar: "/avatars/marcos.png", seat: 1, state: "activo", hole: [{ valor: "K", palo: "diamantes" }, { valor: "J", palo: "diamantes" }] },
      { id: 11, name: "sofia", username: "sofia_ace", avatar: "/avatars/sofia.png", seat: 2, state: "activo", hole: [{ valor: "A", palo: "picas" }, { valor: "Q", palo: "picas" }] },
    ],
    actions: {
      Preflop: [{ time: "00:03", player: "marcos", seat: "S1", type: "call", amount: 100, info: "Call 100" }],
      Flop: [{ time: "00:25", player: "sofia", seat: "S2", type: "bet", amount: 300, info: "Bet 300" }],
      Turn: [],
      River: [],
    },
  },
]);

// CAMBIO: variables para seleccionar mano y calle activa (navegación paso a paso)
const selectedHandId = ref(manos.value[0].id);
const streets = ["Preflop", "Flop", "Turn", "River"];
const activeStreetIndex = ref(0);
const activeStreet = computed(() => streets[activeStreetIndex.value]);

const selectedHand = computed(() => manos.value.find((m) => m.id === selectedHandId.value) || manos.value[0]);

function selectHand(id) {
  selectedHandId.value = id;
  activeStreetIndex.value = 0; // volver a inicio (Preflop) al seleccionar mano
}

// CAMBIO: funciones para navegar por calles
function nextStreet() {
  if (activeStreetIndex.value < streets.length - 1) activeStreetIndex.value++;
}
function prevStreet() {
  if (activeStreetIndex.value > 0) activeStreetIndex.value--;
}

// helper para obtener acciones por calle
function actionsForStreet(streetName) {
  return selectedHand.value.actions?.[streetName] || [];
}

// helper para obtener la información completa de un jugador de la mano seleccionada
function getPlayerInfo(playerName) {
  return selectedHand.value.players.find(p => p.name === playerName);
}

// helper para el color de la carta según el palo
function getCardSuitColor(palo) {
  return palo === 'diamantes' || palo === 'corazones' ? 'red' : 'black';
}

// helper para mostrar las cartas comunitarias hasta la calle activa
const communityCardsForStreet = computed(() => {
  const cards = [];
  const allCards = selectedHand.value.board;
  const currentStreet = activeStreet.value;
  
  if (currentStreet === 'Preflop') {
    return [];
  }
  
  // Asumiendo que las cartas del board están en orden Flop (3) -> Turn (1) -> River (1)
  if (currentStreet === 'Flop') {
    return allCards.slice(0, 3);
  }
  
  if (currentStreet === 'Turn') {
    return allCards.slice(0, 4);
  }
  
  if (currentStreet === 'River') {
    return allCards.slice(0, 5);
  }
  
  return [];
});

</script>


<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        {{ title }}
      </h2>
    </template>

    <div class="card poker-history-container">
      <section class="hand-selector">
        <h3>Detalle Partida</h3>
      </section>

      <div class="hand-details-grid">
        <section class="hand-summary">
          <h4>Codigo de Partida: {{ selectedHand.id }}</h4>
          <p>
            Ganador: {{ selectedHand.winner }} | Bote: {{ selectedHand.pot }} | Duración:
            {{ selectedHand.duration }}
          </p>
        </section>

        <section class="player-positions">
          <h4>Jugadores en la Partida</h4>

          <div class="mesa-poker">

            <PokerTableCompleto 
              :asientos="selectedHand.players"
              :cartas-comunitarias="selectedHand.board"
              :pot="selectedHand.pot"
              :active-player-id="selectedHand.hero"
              :max-jugadores="selectedHand.players.length"
            />
            

          </div>



          <div class="jugadores-grid">
            <div
              v-for="player in selectedHand.players"
              :key="player.id"
              class="jugador-card"
              :class="{
                hero: player.name === selectedHand.hero,
                dealer: player.is_dealer,
                folded: player.state === 'fold',
                allin: player.state === 'all_in',
              }"
            >
              <img :src="player.avatar" alt="avatar" class="avatar" />
              <div class="player-info">
                <h5>{{ player.name }}</h5>
                <p class="username">@{{ player.username }}</p>
                <p class="state">{{ player.state }}</p>

                <div class="roles">
                  <span v-if="player.is_dealer" class="role-chip dealer-chip">D</span>
                  <span v-if="player.is_small_blind" class="role-chip sb-chip">SB</span>
                  <span v-if="player.is_big_blind" class="role-chip bb-chip">BB</span>
                </div>

                <div class="cartas">
                  <div
                    v-for="(carta, index) in player.hole"
                    :key="index"
                    class="carta"
                    :class="getCardSuitColor(carta.palo)"
                  >
                    {{ carta.valor }}
                    <span class="palo" v-html="paloSymbol(carta.palo)"></span>
                  </div>
                </div>
                <p class="bets">Apuesta total: {{ player.apuesta_partida }}</p>
              </div>
            </div>
          </div>
        </section>

        <section class="street-navigation">
          <h4>Ronda de Apuestas: {{ activeStreet }}</h4>
          <div class="street-control">
            <ButtonGeneral text="&lt; Anterior" :disabled="activeStreetIndex === 0" @click="prevStreet" >&lt;</ButtonGeneral>
            <div class="street-indicator">
              <span
                v-for="(street, index) in streets"
                :key="street"
                :class="{ 'active-street': index <= activeStreetIndex }"
              >
                {{ street }}
              </span>
            </div>
            <ButtonGeneral
              text="Siguiente &gt;"
              :disabled="activeStreetIndex === streets.length - 1 || actionsForStreet(streets[activeStreetIndex + 1]).length === 0"
              @click="nextStreet"
              
            >&gt;</ButtonGeneral>
          </div>

          <div class="comunitarias-board">
            <h5> Board</h5>
            <div class="cartas">
              <div
                v-for="carta in communityCardsForStreet"
                :key="carta.valor + carta.palo"
                class="carta large"
                :class="getCardSuitColor(carta.palo)"
              >
                {{ carta.valor }}
                <span class="palo" v-html="paloSymbol(carta.palo)"></span>
              </div>
              <template v-if="communityCardsForStreet.length < 5" >
                <div
                  v-for="n in 5 - communityCardsForStreet.length"
                  :key="n"
                  class="carta large back"
                >
                  ?
                </div>

              </template>
              
            </div>
          </div>
        </section>

        <section class="actions-timeline">
          <h4>Acciones en {{ activeStreet }}</h4>
          <ol class="timeline-list">
            <li v-for="(action, index) in actionsForStreet(activeStreet)" :key="index" class="timeline-item">
              <span class="time">{{ action.time }}</span>
              <span class="action-player">
                <img
                  :src="getPlayerInfo(action.player)?.avatar"
                  alt="avatar"
                  class="action-avatar"
                  v-if="getPlayerInfo(action.player)"
                />
                {{ action.player }}
              </span>
              <span :class="['action-type', action.type.toLowerCase()]"
                >{{ action.type.toUpperCase() }}</span
              >
              <span class="action-amount" v-if="action.amount">{{ action.amount }}</span>
              <span class="action-info">{{ action.info }}</span>
            </li>
            <li v-if="actionsForStreet(activeStreet).length === 0" class="no-actions">
              No hubo acciones en esta calle.
            </li>
          </ol>
        </section>

        <section class="final-results">
          <h4>Resultados Finales (Mano {{ selectedHand.id }})</h4>
          <div class="pozos-info">
            <h5>Pozos Totales</h5>
            <ul>
              <li v-for="pozo in partidaData.partida.pozos" :key="pozo.pot_id">
                <span class="chip-icon">💰</span>
                <strong>{{ pozo.tipo.toUpperCase() }}</strong>: {{ pozo.monto }} fichas
              </li>
            </ul>
          </div>

          <div class="ganadores-info">
            <h5>Distribución de Ganancias</h5>
            <ul class="winners-list">
              <li v-for="ganador in partidaData.partida.ganadores" :key="ganador.pot_id">
                <span class="winner-pot">Pot {{ ganador.pot_id }}</span>
                <span class="winner-name">
                  <img
                    :src="getPlayerInfo(partidaData.partida.jugadores.find(j => j.id === ganador.user_id).name)?.avatar"
                    alt="avatar"
                    class="action-avatar"
                  />
                  {{ partidaData.partida.jugadores.find(j => j.id === ganador.user_id)?.name }}
                </span>
                <span class="winner-amount">Gana: {{ ganador.monto_ganado }}</span>
                <div class="winning-hand">
                  <span class="hand-description">{{ ganador.jugada }}</span>
                  <div class="cartas-finales">
                    <div
                      v-for="(carta, index) in ganador.cartas_finales"
                      :key="index"
                      class="carta small"
                      :class="getCardSuitColor(carta.palo)"
                    >
                      {{ carta.valor }}
                      <span class="palo" v-html="paloSymbol(carta.palo)"></span>
                    </div>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </section>
      </div>
      
      </div>
  </AppLayout>
</template>

<script>
// Helper para símbolos de palo (para mejor visualización)
function paloSymbol(palo) {
  switch (palo) {
    case "corazones":
      return "&#9829;"; // ♥
    case "diamantes":
      return "&#9830;"; // ♦
    case "trébol":
      return "&#9827;"; // ♣
    case "picas":
      return "&#9824;"; // ♠
    default:
      return "";
  }
}
</script>

<style scoped>
/* Contenedor general */
.card {
  background: #fff;
  padding: 1.5rem;
  border-radius: 1rem;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.poker-history-container {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

/* --- Selección de Mano --- */
.hand-selector {
  border-bottom: 1px solid #e5e7eb;
  padding-bottom: 1rem;
}

.hand-buttons {
  display: flex;
  gap: 0.5rem;
  margin-top: 0.5rem;
}

.active-hand {
  background-color: #3b82f6 !important;
  color: white !important;
  border-color: #2563eb !important;
}

/* --- Diseño de Detalle de Mano --- */
.hand-details-grid {
  display: grid;
  grid-template-areas:
    "summary summary"
    "players players"
    "navigation timeline"
    "results results";
  gap: 2rem;
}

@media (min-width: 1024px) {
  .hand-details-grid {
    grid-template-areas:
      "summary summary"
      "players players"
      "navigation timeline"
      "results results";
    grid-template-columns: 1fr 1fr;
  }
}

.hand-summary {
  grid-area: summary;
  padding-bottom: 1rem;
  border-bottom: 1px solid #f3f4f6;
}

/* --- Jugadores (Mesa de Póker) --- */
.player-positions {
  grid-area: players;
}

.jugadores-grid {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 1.5rem;
  margin-top: 1rem;
}

.jugador-card {
  background: #f9fafb;
  border: 2px solid #e5e7eb;
  border-radius: 0.75rem;
  padding: 1rem 0.5rem;
  width: 150px;
  text-align: center;
  transition: all 0.2s ease;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.jugador-card.hero {
  border-color: #10b981; /* Es el "Hero" de la mano */
  box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
}

.jugador-card.dealer {
  background-color: #eff6ff; /* Resaltar al dealer */
}

.jugador-card.folded {
  opacity: 0.5;
  filter: grayscale(100%);
}

.jugador-card.allin {
  border-color: #f59e0b;
  background-color: #fffbeb;
  box-shadow: 0 0 8px rgba(245, 158, 11, 0.5);
}

.avatar {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  margin-bottom: 0.5rem;
  border: 2px solid #d1d5db;
}

.player-info h5 {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
}

.username {
  font-size: 0.75rem;
  color: #6b7280;
  margin-bottom: 0.3rem;
}

.state {
  text-transform: uppercase;
  font-size: 0.75rem;
  font-weight: 700;
  color: #374151;
  margin-bottom: 0.5rem;
}

.roles {
  display: flex;
  justify-content: center;
  gap: 0.3rem;
  margin-top: 0.3rem;
}

.role-chip {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 5px;
  border-radius: 4px;
  color: white;
}

.dealer-chip {
  background-color: #10b981; /* Green */
}
.sb-chip {
  background-color: #3b82f6; /* Blue */
}
.bb-chip {
  background-color: #ef4444; /* Red */
}

.cartas {
  display: flex;
  justify-content: center;
  gap: 0.2rem;
  margin-top: 0.5rem;
}

.carta {
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 0.2rem 0.4rem;
  font-weight: 600;
  font-size: 0.8rem;
  line-height: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}

.carta.large {
  font-size: 1.2rem;
  padding: 0.5rem 0.7rem;
}

.carta.small {
  font-size: 0.7rem;
  padding: 0.1rem 0.3rem;
}

.carta .palo {
  margin-left: 2px;
  font-size: 0.7em;
  line-height: 1;
}

/* Colores de Palo */
.carta.red {
  color: #ef4444; /* Rojo para Corazones/Diamantes */
}

.carta.black {
  color: #1f2937; /* Negro para Picas/Trébol */
}

.carta.back {
  background-color: #3b82f6;
  color: white;
  border: 1px solid #2563eb;
}

.bets {
  font-size: 0.8rem;
  color: #4b5563;
  margin-top: 0.5rem;
}

/* --- Navegación de Calles y Board --- */
.street-navigation {
  grid-area: navigation;
  border: 1px solid #e5e7eb;
  padding: 1rem;
  border-radius: 0.75rem;
}

.street-control {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 1rem 0;
}

.street-indicator {
  display: flex;
  gap: 0.5rem;
  font-weight: 600;
  color: #9ca3af;
}

.street-indicator span {
  padding: 0.2rem 0.5rem;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.street-indicator span.active-street {
  background-color: #d1fae5; /* Verde claro */
  color: #065f46; /* Verde oscuro */
}

.comunitarias-board {
  margin-top: 1rem;
  border-top: 1px solid #f3f4f6;
  padding-top: 1rem;
  text-align: center;
}

.comunitarias-board .cartas {
  gap: 0.5rem;
}

/* --- Historial de Acciones (Timeline) --- */
.actions-timeline {
  grid-area: timeline;
  border: 1px solid #e5e7eb;
  padding: 1rem;
  border-radius: 0.75rem;
}

.timeline-list {
  list-style: none;
  padding: 0;
  margin-top: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.timeline-item {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  padding: 0.5rem;
  border-left: 3px solid #d1d5db;
}

.timeline-item:hover {
  background-color: #f9fafb;
}

.time {
  font-size: 0.75rem;
  color: #9ca3af;
  min-width: 40px;
}

.action-player {
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.3rem;
  min-width: 80px;
}

.action-avatar {
  width: 20px;
  height: 20px;
  border-radius: 50%;
}

.action-type {
  font-size: 0.8rem;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 4px;
  color: white;
  min-width: 60px;
  text-align: center;
}

/* Colores de Acciones */
.action-type.bet,
.action-type.raise {
  background-color: #f97316; /* Naranja */
}
.action-type.call {
  background-color: #10b981; /* Verde */
}
.action-type.check {
  background-color: #6b7280; /* Gris */
}
.action-type.fold {
  background-color: #ef4444; /* Rojo */
}
.action-type.show {
  background-color: #3b82f6; /* Azul */
}

.action-amount {
  font-weight: 700;
  color: #1f2937;
  min-width: 40px;
}

.action-info {
  font-size: 0.85rem;
  color: #4b5563;
  flex-grow: 1;
  text-align: right;
}

.no-actions {
  color: #9ca3af;
  font-style: italic;
  padding: 0.5rem;
}

/* --- Resultados Finales --- */
.final-results {
  grid-area: results;
  display: flex;
  gap: 2rem;
}

.pozos-info,
.ganadores-info {
  flex: 1;
}

.pozos-info ul,
.ganadores-info .winners-list {
  list-style: none;
  padding: 0;
  margin-top: 0.8rem;
}

.pozos-info li {
  padding: 0.4rem 0;
  border-bottom: 1px dashed #f3f4f6;
  font-size: 0.95rem;
}

.chip-icon {
  margin-right: 0.5rem;
}

.winners-list li {
  border: 1px solid #d1d5db;
  border-radius: 0.5rem;
  padding: 0.75rem;
  margin-bottom: 0.75rem;
  background-color: #f9fafb;
}

.winner-pot {
  display: block;
  font-size: 0.8rem;
  color: #6b7280;
  margin-bottom: 0.5rem;
}

.winner-name {
  font-size: 1.1rem;
  color: #065f46;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.winner-amount {
  font-size: 1rem;
  color: #10b981;
  font-weight: 700;
}

.winning-hand {
  margin-top: 0.5rem;
  border-top: 1px solid #e5e7eb;
  padding-top: 0.5rem;
}

.hand-description {
  font-style: italic;
  color: #4b5563;
  margin-right: 1rem;
}

.cartas-finales {
  display: flex;
  flex-wrap: wrap;
  gap: 0.3rem;
  margin-top: 0.5rem;
}
</style>