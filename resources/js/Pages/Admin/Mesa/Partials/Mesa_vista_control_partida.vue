<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { ref, computed, onMounted, onUnmounted } from "vue";
import PokerTable from "@/Components/Poker/PokerTable.vue";
import CancelButton from "@/Components/CancelButton.vue";

const props = defineProps({
  data: Object,
  mesa: Object
});

const SHOWDOWN_STATES = new Set(["esperando_ganador", "finalizada"]);

// ─── Estado Reactivo Local para Tiempo Real ───
const localPartida = ref(props.data?.partida || props.data?.original?.data?.partida || null);
const localMesa = ref(props.mesa || props.data?.mesa || null);

onMounted(() => {

  console.log("data",props.data);
  if (localMesa.value?.id) {
    // Suscribirse al canal de la mesa
    console.log(`channel-mesa-${localMesa.value.id}`);
    window.Echo.channel(`channel-mesa-${localMesa.value.id}`)
      .listen('.actualizar-juego', (e) => {
        console.log("Real-time update received:", e);
        
        // Actualizamos los datos de la partida
        if (e.partida) {
          localPartida.value = {
            ...e.partida,
            // Priorizamos los arrays que vienen sueltos en el evento si existen
            jugadores: e.jugadores || e.partida.jugadores,
            cartas_comunitarias: e.cartas_comunitarias || e.partida.cartas_comunitarias
          };
        }

        // Si el evento actualiza la mesa (ej. el bote)
        if (e.mesa) {
          localMesa.value = e.mesa;
        }
      })
      .listen('.match_updated', (e) => {
        if (!e || !e.snapshot) return;

        const snapshot = e.snapshot;

        if (snapshot.partida) {
          localPartida.value = {
            ...(localPartida.value || {}),
            ...snapshot.partida,
            // Mantener hidratación explícita para compatibilidad visual del dealer
            jugadores: snapshot.partida.jugadores ?? localPartida.value?.jugadores,
            cartas_comunitarias:
              snapshot.partida.cartas_comunitarias ?? localPartida.value?.cartas_comunitarias,
            pozos: snapshot.partida.pozos ?? localPartida.value?.pozos,
            ganadores: snapshot.partida.ganadores ?? localPartida.value?.ganadores,
          };
        }

        if (snapshot.mesa) {
          localMesa.value = {
            ...(localMesa.value || {}),
            ...snapshot.mesa,
          };
        }
      });
  }
});

onUnmounted(() => {
  if (localMesa.value?.id) {
    window.Echo.leave(`channel-mesa-${localMesa.value.id}`);
  }
});

// ─── Acceso directo a las entidades principales (usando refs ahora) ───
const partida = computed(() => localPartida.value);
const mesa = computed(() => localMesa.value);

// ─── Jugadores: mapeo backend → UI ───
const jugadoresMapeados = computed(() => {
  const jugadoresActivos = partida.value?.jugadores ?? [];
  const jugadoresEspera = partida.value?.jugadores_espera ?? [];
  const idsActivos = new Set(jugadoresActivos.map(j => j.id));
  const jugadores = [
    ...jugadoresActivos,
    ...jugadoresEspera.filter(j => !idsActivos.has(j.id))
  ];

  if (!jugadores.length) return [];

  return jugadores.map(j => {
    const estadoJugador = String(j.estado_jugador ?? "").toLowerCase().trim();
    return {
      id: j.id,
      nombre: j.name,
      saldo: j.saldo,
      apuesta_actual: j.apuesta_ronda,
      apuesta_partida: j.apuesta_partida,
      accion_jugador: j.accion_jugador,
      estado_jugador: j.estado_jugador,
      isDealer: j.is_dealer,
      es_turno: j.es_turno,
      posicion_silla: parseInt(j.posicion_silla),
      isFolded: ["folded", "retirado", "finalizada"].includes(estadoJugador),
      cartas: (j.cartas_privadas ?? []).map(c => ({
        valor: c.valor,
        palo: c.palo
      }))
    };
  });
});

// ─── Lógica de Asientos (mesaSeats): El núcleo del requerimiento ───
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

// ─── Cartas comunitarias: mostrar según ronda actual ───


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

const estadoPartidaNormalizado = computed(() =>
  String(partida.value?.estado_partida ?? "").toLowerCase().trim()
);

const showdownActivo = computed(() =>
  SHOWDOWN_STATES.has(estadoPartidaNormalizado.value)
);

const winnerUserIds = computed(() => {
  const ganadores = Array.isArray(partida.value?.ganadores)
    ? partida.value.ganadores
    : [];
  return [
    ...new Set(
      ganadores
        .map((g) => Number(g?.user_id ?? 0))
        .filter((id) => Number.isInteger(id) && id > 0)
    ),
  ];
});

const winnerSeatIds = computed(() => {
  if (!winnerUserIds.value.length || !jugadoresMapeados.value.length) return [];
  const seatByPlayerId = new Map(
    jugadoresMapeados.value.map((j) => [Number(j.id), Number(j.posicion_silla)])
  );
  return winnerUserIds.value
    .map((userId) => seatByPlayerId.get(userId))
    .filter((seat) => Number.isInteger(seat) && seat > 0);
});

const winnerAnimationKey = computed(() => {
  if (!showdownActivo.value || !winnerUserIds.value.length) return "";
  const idsKey = [...winnerUserIds.value].sort((a, b) => a - b).join("-");
  const partidaId = Number(partida.value?.id ?? 0);
  return `${partidaId}:${estadoPartidaNormalizado.value}:${idsKey}`;
});

/*
const cartas_comunitarias = computed(() => {
  const cc = partida.value?.cartas_comunitarias;
  if (!cc) return [];

 
  const ronda = cc.ronda_actual;
  let cartas = [...(cc.flop ?? [])];

  cartas = [...cartas, ...(cc.turn ?? [])];
  cartas = [...cartas, ...(cc.river ?? [])];

  
 
  return cartas;
});
*/
// ─── Datos de la mesa ───
const boteTotal = computed(() => mesa.value?.bote_total ?? 0);
const smallBlind = computed(() => mesa.value?.small_blind ?? 0);
const bigBlind = computed(() => mesa.value?.big_blind ?? 0);
const rondaActual = computed(() => mesa.value?.ronda_actual ?? '');
const maxJugadores = computed(() => mesa.value?.max_jugadores ?? 10);
const jugadoresEnEspera = computed(() =>
  jugadoresMapeados.value.filter((j) => (j.estado_jugador || '').toLowerCase() === 'sala_espera')
);

// ─── Turno activo ───
const jugadorActivoId = computed(() => partida.value?.turno_actual ?? null);
const activePlayerPos = computed(() => {
  const activo = jugadoresMapeados.value.find(j => j.es_turno);
  return activo ? activo.posicion_silla : null;
});



</script>

<template>
  <AppLayout title="Vista Gráfica - Mesa de Poker">
    <template #header>
      <h2 class="font-semibold text-lg md:text-xl text-white leading-tight text-black">Mesa de Poker en Vivo</h2>
    </template>

    <div class="min-h-[calc(100vh-60px)] bg-[#0f172a]   p-4 md:p-8 font-sans overflow-x-hidden">
      <!-- Header Info -->
   <div class="max-w-5xl mx-auto mb-2 md:mb-8 flex flex-col sm:flex-row justify-between items-center gap-4">
        <div class="text-center sm:text-left">
          <h1 class="text-2xl md:text-3xl font-black tracking-tighter m-0  text-white">CASINO <span class="text-white">DIGIX</span></h1>
          <p class="mt-2 text-sm md:text-base font-semibold text-white">
            Jugadores: <span class="font-black">{{ jugadoresMapeados.length }}</span> / <span class="font-black">{{ maxJugadores }}</span>
            <span v-if="jugadoresEnEspera.length > 0" class="ml-3">
              En espera: <span class="font-black">{{ jugadoresEnEspera.length }}</span>
            </span>
          </p>
        </div>
          
      </div> 

      <!-- The Poker Table Area -->
      <div class="py-6 mt-1 px-2 md:px-0 mb-8 overflow-visible flex justify-center items-center">
        <div class="w-full max-w-4xl relative">
          <PokerTable 
            :asientos="mesaSeats"
            :cartas-comunitarias="cartas_comunitarias"
            :pot="boteTotal"
            :active-player-id="jugadorActivoId"
            :max-jugadores="maxJugadores"
            :showdown="showdownActivo"
            :winner-seat-ids="winnerSeatIds"
            :winner-animation-key="winnerAnimationKey"
          />
        </div>
      </div>

      <!-- Controls & Actions -->
      <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
     
   
        <!-- Exit Action -->
        <div class="flex items-center justify-center">
          <CancelButton :href="route('mesa.listar')" class="w-full flex items-center justify-center gap-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-xl font-bold transition-all">
            <i class="fas fa-arrow-left"></i> Volver al listado
          </CancelButton>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 2px; }

/* Mobile optimization for table scaling if needed on very small screens */
@media (max-width: 480px) {
  .py-12 { padding-top: 2rem; padding-bottom: 2rem; }
}
</style>
