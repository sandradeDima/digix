<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { computed } from "vue";
import PokerTable from "@/Components/Poker/PokerTable.vue";
import CancelButton from "@/Components/CancelButton.vue";
import { onMounted } from 'vue'
const props = defineProps({
  data: Object,
  mesa:Object
});


onMounted(() => {
  console.log("mounted");
    console.log("llegaron datos",props.mesa)
})

// ─── Acceso directo a las entidades principales ───
const partida = computed(() => props.data?.partida || props.data?.original?.data?.partida || null);
const mesa = computed(() => props.mesa || props.data?.mesa || null);

// ─── Jugadores: mapeo backend → UI ───
const jugadoresMapeados = computed(() => {
  if (!partida.value?.jugadores) return [];

  return partida.value.jugadores.map(j => ({
    id: j.id,
    nombre: j.name,
    saldo: j.saldo,
    apuesta_actual: j.apuesta_ronda,
    estado_jugador: j.estado_jugador,
    isDealer: j.is_dealer,
    es_turno: j.es_turno,
    posicion_silla: parseInt(j.posicion_silla),
    isFolded: j.estado_jugador === 'Folded' || j.estado_jugador === 'finalizada',
    cartas: (j.cartas_privadas ?? []).map(c => ({
      valor: c.valor,
      palo: c.palo
    }))
  }));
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
  if (!cc) return [];

  const ronda = cc.ronda_actual;
  let cartas = [...(cc.flop ?? [])];

  if (ronda === 'turn' || ronda === 'river') {
    cartas = [...cartas, ...(cc.turn ?? [])];
  }

  if (ronda === 'river') {
    cartas = [...cartas, ...(cc.river ?? [])];
  }

  return cartas;
});

// ─── Datos de la mesa ───
const boteTotal = computed(() => mesa.value?.bote_total ?? 0);
const smallBlind = computed(() => mesa.value?.small_blind ?? 0);
const bigBlind = computed(() => mesa.value?.big_blind ?? 0);
const rondaActual = computed(() => mesa.value?.ronda_actual ?? '');
const maxJugadores = computed(() => mesa.value?.max_jugadores ?? 10);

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
          <h1 class="text-2xl md:text-3xl font-black tracking-tighter m-0  text-black">CASINO <span class="text-black">DIGIX</span></h1>
          <!----<p class="text-xs md:text-sm text-slate-400 m-0  text-black">Texas Hold'em - No Limit</p>  -->
        </div>
          <!---- 
        <div class="flex gap-3 md:gap-4">
          <div class="bg-slate-800 border border-slate-700 rounded-lg py-2 px-4 min-w-[100px] text-center">
            <p class="text-[10px] uppercase text-slate-500 font-bold m-0 text-black">Ciegas</p>
            <p class="text-lg md:text-xl font-mono m-0 text-black">$5 / $10</p>
          </div>
          <div class="bg-slate-800 border border-slate-700 rounded-lg py-2 px-4 min-w-[100px] text-center">
            <p class="text-[10px] uppercase text-slate-500 font-bold m-0 text-black">Mano #</p>
            <p class="text-lg md:text-xl font-mono m-0 text-black">1,248</p>
          </div>
        </div>--->  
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
          />
        </div>
      </div>

      <!-- Controls & Actions -->
      <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Game Log -->
      <!----  <div class="bg-black backdrop-blur-xl rounded-2xl border border-white/10 p-4 h-40">
          <h3 class="text-[10px] font-black text-slate-400 uppercase mb-3 px-2">Historial de Turnos</h3>
          <ul class="list-none p-0 m-0 h-[calc(100%-30px)] overflow-y-auto custom-scrollbar">
            <li class="flex justify-between py-1 px-2 text-xs text-slate-300">
              <span class="font-bold">Player 4</span> 
              <span>All-in $25</span>
            </li>
            <li class="flex justify-between py-1 px-2 text-xs text-slate-300">
              <span class="font-bold">Player 3</span> 
              <span>Folded</span>
            </li>
            <li class="flex justify-between py-1 px-2 text-xs text-slate-300">
              <span class="font-bold">Player 2</span> 
              <span>Bet $10</span>
            </li>
            <li class="flex justify-between py-1 px-2 text-xs text-indigo-400">
              <span class="font-bold uppercase">SISTEMA</span> 
              <span>Flop repartido</span>
            </li>
          </ul>
        </div>
      -->

        <!-- Player Actions -->
      <!----  <div class="bg-black backdrop-blur-xl rounded-2xl border border-white/10 p-4 flex flex-col justify-between">
          <h3 class="text-[10px] font-black text-slate-400 uppercase mb-3 px-2">Acciones Rápidas</h3>
          <div class="grid grid-cols-2 gap-2">
            <button class="border border-red-600/30 bg-red-600/10 hover:bg-red-600/20 text-red-500 py-3 rounded-lg text-xs font-bold transition-colors">RETIRARSE</button>
            <button class="border border-white/10 bg-slate-700/20 hover:bg-slate-700/40 text-slate-300 py-3 rounded-lg text-xs font-bold transition-colors">PASAR</button>
            <button class="col-span-2 bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg text-xs font-bold shadow-lg shadow-indigo-600/20 transition-colors">IGUALAR $10</button>
          </div>
        </div> --->

        <!-- Exit Action -->
        <div class="flex items-center justify-center">
          <CancelButton :href="route('mesa.listar')" class="w-full flex items-center justify-center gap-2 py-4 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-xl font-bold transition-all">
            <i class="fas fa-arrow-left"></i> VOLVER AL MENÚ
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

