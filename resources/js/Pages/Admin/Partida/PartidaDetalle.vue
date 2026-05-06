<script setup>
import TableFilter from "@/Components/TableComponent.vue";
import { ref, computed, onMounted } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import ButtonGeneral from "@/Components/ButtonGeneral.vue";
import axios from "axios";
import PokerTableCompleto from "@/Components/Poker/PokerTableCompleto.vue";
import { formatearMoneda } from '@/Pages/Utils/formatNumber';
import ModalCartas from './Partials/ModalCartas.vue';
import CancelButton from "@/Components/CancelButton.vue";
const title = "Vista general de partida";

const props = defineProps({
  data: Object,
  mesa: Object,
  partida:Object
});


const localPartida = ref(props.data?.partida || props.data?.original?.data?.partida || null);
const localPartidaMesa = ref(props.data?.mesa || null);
const localMesa = ref(props.mesa || props.data?.mesa || null);



const partida = computed(() => localPartida.value);
const mesa = computed(() => localMesa.value);
const partidaMesa = computed(() => localPartidaMesa.value);

const boteTotal = computed(() => partidaMesa.value?.bote_total ?? 0);
const smallBlind = computed(() => mesa.value?.small_blind ?? 0);
const bigBlind = computed(() => mesa.value?.big_blind ?? 0);
const rondaActual = computed(() => mesa.value?.ronda_actual ?? '');
const maxJugadores = computed(() => mesa.value?.cantidad_sillas ?? 10);

const showShowdown = ref(false);

const jugadorActivoId = computed(() => partida.value?.turno_actual ?? null);
const activePlayerPos = computed(() => {
  const activo = jugadoresMapeados.value.find(j => j.es_turno);
  return activo ? activo.posicion_silla : null;
});

const mesaSeats = computed(() => {
  const max = mesa.value?.cantidad_sillas ?? 10;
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

const cartas_comunitarias = computed(() => {
  const cc = partida.value?.cartas_comunitarias;
  if (!cc?.ronda_actual) return [];

  // 1. Definimos el orden lógico de las fases del juego
  const fases = ['flop', 'turn', 'river'];

  // 2. Encontramos hasta qué punto debemos "cortar" el array de fases
  const indiceRonda = fases.indexOf(cc.ronda_actual);

  // Si la ronda no existe en nuestro esquema, devolvemos vacío o solo el flop por seguridad
  if (indiceRonda === -1) return [];

  // 3. Construimos el array final de forma funcional
  return fases
    .slice(0, indiceRonda + 1)      // Tomamos solo las fases hasta la actual
    .flatMap(fase => cc[fase] ?? []) // Extraemos las cartas y aplanamos el array
    .filter(Boolean);               // Limpiamos posibles valores nulos
});

const jugadoresMapeados = computed(() => {
  if (!partida.value?.jugadores) return [];

  return partida.value.jugadores.map(j => ({
    id: j.id,
    nombre: j.name,
    username: j.username,
    saldo: j.saldo,
    email: j.email,
    apuesta_actual: j.apuesta_ronda,
    apuesta_partida: j.apuesta_partida,
    accion_jugador: j.accion_jugador,
    estado_jugador: j.estado_jugador,
    es_turno: j.es_turno,
    is_dealer: j.is_dealer,
    is_small_blind: j.is_small_blind,
    is_big_blind: j.is_big_blind,
    posicion_silla: parseInt(j.posicion_silla),
    isFolded: j.estado_jugador === 'Folded' || j.estado_jugador === 'finalizada',
    cartas: (j.cartas_privadas ?? []).map(c => ({
      valor: c.valor,
      palo: c.palo
    }))
  }));
});

const jugadoresParaShowdown = computed(() => {
  const jList = partida.value?.jugadores || partidaData.value.partida.jugadores || [];
  const gList = partida.value?.ganadores || partidaData.value.partida.ganadores || [];
  
  const showdownPlayers = jList.filter(j => j.cartas_privadas && j.cartas_privadas.length > 0 && j.estado_jugador !== 'retirado');
  
  return showdownPlayers.map(j => {
    const wins = gList.filter(g => g.user_id === j.id);
    const es_ganador = wins.length > 0;
    const premio_total = wins.reduce((acc, curr) => acc + curr.monto_ganado, 0);
    const descripciones = [...new Set(wins.map(w => w.jugada.replace(/_/g, ' ').toUpperCase()))].join(', ');
    
    return {
      ...j,
      es_ganador,
      premio_total,
      descripcion_jugada: es_ganador ? descripciones : 'Perdedor / Muck',
    };
  });
});

const pozosTotales = computed(() => {
  return partida.value?.pozos || [];
});

const ganadoresFinales = computed(() => {
  const ganadores = partida.value?.ganadores || [];
  const jugadores = partida.value?.jugadores || [];
  
  return ganadores.map(g => {
    const j = jugadores.find(jug => jug.id === g.user_id);
    return {
      ...g,
      jugador_nombre: j ? (j.username || j.name) : 'Jugador desconocido',
      jugador_avatar: j && j.avatar ? j.avatar : '/images/default_user.jpg',
      cartas_finales: g.cartas_finales || [],
      jugada_formateada: g.jugada ? g.jugada.replace(/_/g, ' ').toUpperCase() : 'Ninguna'
    };
  });
});

onMounted(() => {

  console.log("data",props.data);
  console.log("mesa",props.mesa);
});


// Procesa el array rondas_apuestas del JSON dinámico
const accionesPorRonda = computed(() => {
  const rondas = partida.value?.rondas_apuestas || [];
  const mapa = { Preflop: [], Flop: [], Turn: [], River: [] };

  rondas.forEach(ronda => {
    const calle = ronda.nombre.charAt(0).toUpperCase() + ronda.nombre.slice(1).toLowerCase();
    
    if (mapa[calle]) {
      mapa[calle] = (ronda.jugadores || []).map(j => {
        // Formatear el texto visual
        const accionTexto = j.accion_jugador 
          ? j.accion_jugador.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
          : 'Check';

        return {
          player: j.username,
          amount: j.monto,
          // IMPORTANTE: El type debe ser el nombre de la clase CSS (ej: "small_blind")
          type: j.accion_jugador ? j.accion_jugador.toLowerCase() : 'check',
          label: accionTexto,
          time: '--:--',
          avatar: j.avatar,
        };
      });
    }
  });
  return mapa;
});

// Reemplaza tu función helper para usar la data real
function actionsForStreet(streetName) {
  return accionesPorRonda.value[streetName] || [];
}

const communityCardsForStreet = computed(() => {
  const cc = partida.value?.cartas_comunitarias;
  if (!cc) return [];

  const currentStreet = activeStreet.value.toLowerCase(); // 'preflop', 'flop', etc.
  let cards = [];

  // Acumulamos las cartas según la calle seleccionada en la navegación
  if (currentStreet === 'preflop') return [];
  
  if (['flop', 'turn', 'river'].includes(currentStreet)) {
    cards = [...(cc.flop || [])];
  }
  
  if (['turn', 'river'].includes(currentStreet)) {
    cards = [...cards, ...(cc.turn || [])];
  }
  
  if (currentStreet === 'river') {
    cards = [...cards, ...(cc.river || [])];
  }

  return cards;
});



// CAMBIO: variables para seleccionar mano y calle activa (navegación paso a paso)
const streets = ["Preflop", "Flop", "Turn", "River"];
const activeStreetIndex = ref(0);
const activeStreet = computed(() => streets[activeStreetIndex.value]);


// CAMBIO: funciones para navegar por calles
function nextStreet() {
  if (activeStreetIndex.value < streets.length - 1) activeStreetIndex.value++;
}
function prevStreet() {
  if (activeStreetIndex.value > 0) activeStreetIndex.value--;
}


// helper para el color de la carta según el palo
function getCardSuitColor(palo) {
  return palo === 'diamantes' || palo === 'corazones' ? 'red' : 'black';
}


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
        <h3 class="font-bold">Detalle Partida</h3>
      </section>

      <div class="hand-details-grid">


        <section class="hand-summary w-full ">
          <p class="mb-2">
            <strong class="dato-label">Mesa:</strong> {{mesa.descripcion }} | 
            <strong class="dato-label">Codigo partida:</strong> {{ props.partida.codigo }} | 
            <strong class="dato-label">Modalidad:</strong> {{ props.mesa.modalidad }} | 
            <strong class="dato-label">Estado Partida:</strong> {{ props.partida.estado_partida }}
          </p>

          <p class="mb-2">
            <strong class="dato-label">Bote:</strong>$ {{ formatearMoneda(partidaMesa.bote_total ?? 0) }} 
            <!-- <strong class="dato-label">Ganador:</strong>  -->
            <!-- <ul>
              <li v-for="ganador in partida.ganadores" :key="ganador.id">
                {{ ganador.nombre }} - {{ formatearMoneda(ganador.apuesta_partida) }}
              </li>
            </ul> -->
          </p>
        </section>

        <section class="player-positions mb-6">

          <div class="mesa-poker">
            <PokerTableCompleto 
              :asientos="mesaSeats"
              :cartas-comunitarias="cartas_comunitarias"
              :pot="boteTotal"
              :active-player-id="jugadorActivoId"
              :max-jugadores="maxJugadores"
            />
            

          </div>

        </section>

        <section class="street-navigation">
          <h4 class="font-bold">Ronda: {{ activeStreet }}</h4>
          <div class="street-control">
            <ButtonGeneral :disabled="activeStreetIndex === 0" @click="prevStreet"><i class="fa fa-arrow-left"></i> </ButtonGeneral>
            
            <div class="street-indicator">
              <span v-for="(street, index) in streets" :key="street"
                :class="{ 'active-street': index <= activeStreetIndex }">
                {{ street }}
              </span>
            </div>
            <ButtonGeneral :disabled="activeStreetIndex === streets.length - 1" @click="nextStreet"><i class="fa fa-arrow-right"></i> </ButtonGeneral>
          </div>

        <div class="comunitarias-board">
        <h5>Visualización del tablero</h5>
        <div class="cartas">
          <div v-for="carta in communityCardsForStreet" :key="carta.valor + carta.palo"
            class="carta large" :class="getCardSuitColor(carta.palo)">
            {{ carta.valor }} <span class="palo" v-html="paloSymbol(carta.palo)"></span>
          </div>

          <template v-if="communityCardsForStreet.length < 5">
            <div v-for="n in (5 - communityCardsForStreet.length)" :key="'hidden-'+n" class="carta large back">
              ?
            </div>
          </template>
        </div>
      </div>
        </section>

        <section class="actions-timeline">
          <h4 class="font-bold">Acciones en {{ activeStreet }}</h4>
          <ol class="timeline-list">
            <li v-for="(action, index) in actionsForStreet(activeStreet)" :key="index" class="timeline-item">
              <span class="action-player">
              <img :src="action.avatar || '/images/default_user.jpg'" class="action-avatar" />
                {{ action.player }}
              </span>
              
              
              <span :class="['action-type', action.type.toLowerCase()]">
                {{ action.label }}
              </span>

              <span class="action-amount" v-if="action.amount >= 0">
                ${{ formatearMoneda(action.amount) }}
              </span>
            </li>

            <li v-if="actionsForStreet(activeStreet).length === 0" class="no-actions">
              No hay registros para esta calle.
            </li>
          </ol>
        </section>


        <section class="street-pozos">

          <h4 class="font-bold">Resultados Finales</h4>

          <div class="my-2">
            <ButtonGeneral 
              @click="showShowdown = true" 
              class="flex items-center font-bold text-sm shadow-md"
            >
              <i class="fa fa-eye"></i>
              VER SHOWDOWN FINAL
          </ButtonGeneral>
          </div>
          <div class="pozos-info">
  
            <h5 class="font-bold">Pozos Totales</h5>
            <ul>
              <li v-for="pozo in pozosTotales" :key="pozo.pot_id">
                <span class="chip-icon">💰</span>
                <strong>{{ (pozo.tipo || 'main').toUpperCase() }}</strong>: {{ pozo.monto }} fichas
              </li>
              <li v-if="pozosTotales.length === 0" class="text-gray-500 text-sm">No hay pozos registrados.</li>
            </ul>
          </div>
 
        </section>

        <section class="street-results">
        <div class="ganadores-info">
              <h5 class="font-bold">Distribución de Ganancias</h5>
              <ul class="winners-list" v-if="ganadoresFinales.length > 0">
                <li v-for="ganador in ganadoresFinales" :key="ganador.pot_id + '-' + ganador.user_id">
                  <span class="winner-pot">Pot {{ ganador.pot_id }}</span>
                  <span class="winner-name">
                    <img
                      :src="ganador.jugador_avatar"
                      alt="avatar"
                      class="action-avatar"
                    />
                    {{ ganador.jugador_nombre }}
                  </span>
                  <span class="winner-amount">Ganancia: $ {{ formatearMoneda(ganador.monto_ganado) }}</span>
                  <div class="winning-hand">
                    <span class="hand-description">{{ ganador.jugada_formateada }}</span>
                    <div class="cartas-finales" v-if="ganador.cartas_finales && ganador.cartas_finales.length">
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
              <div v-else class="text-gray-500 text-sm">Aún no hay ganadores o la información no está disponible.</div>
            </div>

        </section>

      </div>

      <ModalCartas 
        :show="showShowdown"
        :cartas-comunitarias="cartas_comunitarias"
        :jugadores-finales="jugadoresParaShowdown"
        @close="showShowdown = false"
      />

      <div class="mt-4">
        <hr class="mb-4">
        <CancelButton :href="route('partida.listar')">
            <i class="fas fa-reply"></i> &nbsp; Salir
        </CancelButton>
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
.dato-label {
  font-weight: 900;    /* El máximo grosor */
  color: #111827;      /* Un gris casi negro (gray-900) */
  margin-right: 2px;
}

.hand-details-grid {
  display: grid;
  grid-template-areas:
    "summary summary"
    "players players"
    "navigation timeline"
    "pozos results";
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
  /* padding-bottom: 1rem; */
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
  font-size: 0.8rem;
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
  justify-content: space-between;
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

/* 1. Modifica la clase base para que tenga un fondo por defecto */
.action-type {
  font-size: 0.7rem;
  font-weight: 800;
  padding: 3px 8px;
  border-radius: 4px;
  color: white; /* Texto siempre blanco */
  background-color: #9ca3af; /* Gris claro por defecto para acciones desconocidas */
  min-width: 75px;
  text-align: center;
  text-transform: uppercase;
  display: inline-block;
}

/* 2. Colores específicos (Asegúrate de que coincidan con los nombres del JSON) */
.action-type.bet,
.action-type.raise {
  background-color: #f97316; /* Naranja */
}

.action-type.call {
  background-color: #10b981; /* Verde */
}

.action-type.check {
  background-color: #6b7280; /* Gris oscuro */
}

.action-type.fold {
  background-color: #ef4444; /* Rojo */
}

.action-type.small_blind,
.action-type.big_blind {
  background-color: #8b5cf6; /* Morado para las ciegas */
}

.action-type.show,
.action-type.win {
  background-color: #3b82f6; /* Azul */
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
  align-items: right;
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