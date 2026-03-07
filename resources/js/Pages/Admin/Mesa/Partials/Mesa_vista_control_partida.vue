<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { ref } from "vue";
import PokerTable from "@/Components/Poker/PokerTable.vue";
import CancelButton from "@/Components/CancelButton.vue";

// Mock Data
const players = ref([
  { 
    id: 1, name: "Player 1", balance: 75, currentBet: 5, status: "Active", 
    cards: [{ rank: "A", suit: "hearts" }, { rank: "A", suit: "clubs" }],
    isDealer: true 
  },
  { 
    id: 2, name: "Player 2", balance: 110, currentBet: 10, status: "Thinking", 
    cards: [{ rank: "9", suit: "hearts" }, { rank: "K", suit: "diamonds" }] 
  },
  { 
    id: 3, name: "Player 3", balance: 92, currentBet: 0, status: "Folded", 
    cards: [{ rank: "2", suit: "spades" }, { rank: "7", suit: "hearts" }],
    isFolded: true
  },
  { 
    id: 4, name: "Player 4", balance: 125, currentBet: 25, status: "All-in", 
    cards: [{ rank: "Q", suit: "diamonds" }, { rank: "Q", suit: "clubs" }] 
  },
  { 
    id: 5, name: "Player 5", balance: 48, currentBet: 0, status: "Check", 
    cards: [{ rank: "10", suit: "spades" }, { rank: "2", suit: "clubs" }] 
  },
  { 
    id: 6, name: "Player 6", balance: 67, currentBet: 10, status: "Active", 
    cards: [{ rank: "J", suit: "clubs" }, { rank: "5", suit: "diamonds" }] 
  }
]);

const communityCards = ref([
  { rank: "10", suit: "diamonds" },
  { rank: "J", suit: "diamonds" },
  { rank: "Q", suit: "spades" },
  { rank: "2", suit: "diamonds" },
  { rank: "6", suit: "hearts" }
]);

const pot = ref(545);
const activePlayerId = ref(2);

</script>

<template>
  <AppLayout title="Vista Gráfica - Mesa de Poker">
    <template #header>
      <h2 class="font-semibold text-lg md:text-xl text-white leading-tight text-black">Mesa de Poker en Vivo</h2>
    </template>

    <div class="min-h-[calc(100vh-60px)] bg-[#0f172a]   p-4 md:p-8 font-sans overflow-x-hidden">
      <!-- Header Info -->
      <div class="max-w-5xl mx-auto mb-6 md:mb-8 flex flex-col sm:flex-row justify-between items-center gap-4">
        <div class="text-center sm:text-left">
          <h1 class="text-2xl md:text-3xl font-black tracking-tighter m-0  text-black">CASINO <span class="text-black">DIGIX</span></h1>
          <p class="text-xs md:text-sm text-slate-400 m-0  text-black">Texas Hold'em - No Limit</p>
        </div>
        
        <div class="flex gap-3 md:gap-4">
          <div class="bg-slate-800 border border-slate-700 rounded-lg py-2 px-4 min-w-[100px] text-center">
            <p class="text-[10px] uppercase text-slate-500 font-bold m-0 text-black">Ciegas</p>
            <p class="text-lg md:text-xl font-mono m-0 text-black">$5 / $10</p>
          </div>
          <div class="bg-slate-800 border border-slate-700 rounded-lg py-2 px-4 min-w-[100px] text-center">
            <p class="text-[10px] uppercase text-slate-500 font-bold m-0 text-black">Mano #</p>
            <p class="text-lg md:text-xl font-mono m-0 text-black">1,248</p>
          </div>
        </div>
      </div>  

      <!-- The Poker Table Area -->
      <div class="py-6 px-2 md:px-0 mb-8 overflow-visible flex justify-center items-center">
        <div class="w-full max-w-4xl relative">
          <PokerTable 
            :players="players"
            :community-cards="communityCards"
            :pot="pot"
            :active-player-id="activePlayerId"
          />
        </div>
      </div>

      <!-- Controls & Actions -->
      <div class="max-w-5xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Game Log -->
        <div class="bg-black backdrop-blur-xl rounded-2xl border border-white/10 p-4 h-40">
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

        <!-- Player Actions -->
        <div class="bg-black backdrop-blur-xl rounded-2xl border border-white/10 p-4 flex flex-col justify-between">
          <h3 class="text-[10px] font-black text-slate-400 uppercase mb-3 px-2">Acciones Rápidas</h3>
          <div class="grid grid-cols-2 gap-2">
            <button class="border border-red-600/30 bg-red-600/10 hover:bg-red-600/20 text-red-500 py-3 rounded-lg text-xs font-bold transition-colors">RETIRARSE</button>
            <button class="border border-white/10 bg-slate-700/20 hover:bg-slate-700/40 text-slate-300 py-3 rounded-lg text-xs font-bold transition-colors">PASAR</button>
            <button class="col-span-2 bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg text-xs font-bold shadow-lg shadow-indigo-600/20 transition-colors">IGUALAR $10</button>
          </div>
        </div>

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

