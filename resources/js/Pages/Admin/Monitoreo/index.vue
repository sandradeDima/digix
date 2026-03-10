<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({
  lista: Object,
  title: String,
});
</script>

<template>
  <AppLayout title="Monitoreo">
    <div class="p-4 bg-slate-950 min-h-screen">
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        
        <!-- <div v-for="mesa in lista.data" :key="mesa.id" 
             class="bg-slate-900 rounded-2xl border border-slate-700 shadow-2xl overflow-hidden">
          
          <div class="px-4 py-2 bg-slate-800 flex justify-between items-center border-b border-slate-700">
            <div>
              <h3 class="text-white font-bold text-lg flex items-center gap-2">
                <span class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></span>
                {{ mesa.id }} 
                <span class="text-slate-400 text-xs font-normal">| {{ mesa.modalidad }}</span>
              </h3>
            </div>
            <div class="text-right">
              <span class="text-yellow-500 font-mono font-bold text-sm">${{ mesa.small_blind }}/${{ mesa.big_blind }}</span>
            </div>
          </div>

          <div class="p-6 bg-gradient-to-b from-emerald-800 to-emerald-950 relative">
            
            <div class="absolute inset-4 border-[12px] border-slate-900/50 rounded-[100px] pointer-events-none"></div>

            <div class="relative flex flex-col items-center justify-center min-h-[200px]">
              
              <div class="flex gap-12 mb-4">
                 <div v-for="j in mesa.partida_actual?.jugadores?.slice(0, 3)" :key="j.id" class="flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full border-2 border-slate-800 bg-slate-700 overflow-hidden shadow-lg" :class="{'border-yellow-400': j.es_turno}">
                        <img :src="j.avatar" class="w-full h-full object-cover">
                    </div>
                    <span class="text-[10px] text-white font-bold mt-1 bg-black/50 px-2 rounded">{{ j.username }}</span>
                 </div>
              </div>

              <div class="flex flex-col items-center bg-black/20 p-4 rounded-3xl border border-white/5">
                <div class="flex gap-2 mb-3">
                  <div v-for="n in 5" :key="n" 
                       class="w-8 h-12 bg-white rounded flex items-center justify-center text-xs font-bold shadow-[0_4px_0_0_rgba(0,0,0,0.2)]">
                    <span class="text-slate-400">?</span>
                  </div>
                </div>
                <div class="text-yellow-400 font-black text-xl tracking-tighter drop-shadow-md">
                   POT: ${{ mesa.bote_total || 0 }}
                </div>
              </div>

              <div class="flex gap-12 mt-4">
                 <div v-for="j in mesa.partida_actual?.jugadores?.slice(3, 6)" :key="j.id" class="flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full border-2 border-slate-800 bg-slate-700 overflow-hidden shadow-lg" :class="{'border-yellow-400': j.es_turno}">
                        <img :src="j.avatar" class="w-full h-full object-cover">
                    </div>
                    <span class="text-[10px] text-white font-bold mt-1 bg-black/50 px-2 rounded">{{ j.username }}</span>
                 </div>
              </div>

            </div>
          </div>

          <div class="bg-slate-800 p-3 flex justify-between items-center">
            <div class="flex gap-4 text-xs">
                <span class="text-slate-400 uppercase font-bold">Ronda: <b class="text-white">{{ mesa.ronda_actual }}</b></span>
                <span class="text-slate-400 uppercase font-bold">Jugadores: <b class="text-white">{{ mesa.partida_actual?.jugadores?.length }}/9</b></span>
            </div>
            <div class="flex gap-2">
                <Link  class="px-4 py-1.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-lg transition">
                    MONITOREAR
                </Link>
                <button class="px-4 py-1.5 bg-slate-700 hover:bg-red-600 text-white text-xs font-bold rounded-lg transition uppercase">
                    Pausar
                </button>
            </div>
          </div>
        </div> -->

      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
/* Efecto de profundidad para el tapete */
.bg-gradient-to-b {
  background: radial-gradient(circle, #065f46 0%, #064e3b 100%);
}
</style>