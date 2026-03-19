<script setup>
import { ref, computed } from 'vue';
import { JsonViewer } from "@anilkumarthakur/vue3-json-viewer";
import "@anilkumarthakur/vue3-json-viewer/styles.css";

const props = defineProps({
  partidas: {
    type: Object,
    default: () => ({
      data: [],
      current_page: 1,
      last_page: 1,
      total: 0,
      links: []
    }),
  },
});

const emit = defineEmits(['cambiarPagina']);

// ── Modal ─────────────────────────────────────────────────────
const mostrarModal = ref(false);
const partidaSeleccionada = ref(null);

const abrirDetalle = (item) => {
  partidaSeleccionada.value = item;
  mostrarModal.value = true;
};

const cerrarModal = () => {
  mostrarModal.value = false;
  setTimeout(() => { partidaSeleccionada.value = null; }, 300);
};

// ── Helpers ───────────────────────────────────────────────────
const formatFecha = (fecha) => {
  if (!fecha) return '---';
  return new Date(fecha).toLocaleString('es-ES', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  });
};

const formatMonto = (monto) => {
  return new Intl.NumberFormat('es-CL', {
    style: 'currency', currency: 'CLP', minimumFractionDigits: 0
  }).format(monto || 0);
};

const cambiarPagina = (url) => {
  if (url) emit('cambiarPagina', url);
};

// ── Estado ────────────────────────────────────────────────────
const getEstadoBg = (estado) => {
  switch (estado?.toLowerCase()) {
    case 'activa':     return 'bg-emerald-50';
    case 'finalizada': return 'bg-red-50';
    case 'pausada':    return 'bg-amber-50';
    default:           return 'bg-gray-100';
  }
};
const getEstadoDot = (estado) => {
  switch (estado?.toLowerCase()) {
    case 'activa':     return '#059669';
    case 'finalizada': return '#DC2626';
    case 'pausada':    return '#D97706';
    default:           return '#9CA3AF';
  }
};
const getEstadoText = (estado) => {
  switch (estado?.toLowerCase()) {
    case 'activa':     return 'text-emerald-600';
    case 'finalizada': return 'text-red-600';
    case 'pausada':    return 'text-amber-600';
    default:           return 'text-gray-500';
  }
};

// ── Cartas ────────────────────────────────────────────────────
const getCartasPreview = (detalle) => {
  const cartas = [];
  if (detalle?.cartas_comunitarias) {
    const cc = detalle.cartas_comunitarias;
    if (Array.isArray(cc.flop))  cartas.push(...cc.flop);
    if (Array.isArray(cc.turn))  cartas.push(...cc.turn);
    if (Array.isArray(cc.river)) cartas.push(...cc.river);
    if (cartas.length === 0) {
      if (cc.flop1) cartas.push(cc.flop1);
      if (cc.flop2) cartas.push(cc.flop2);
      if (cc.flop3) cartas.push(cc.flop3);
      if (cc.turn)  cartas.push(cc.turn);
      if (cc.river) cartas.push(cc.river);
    }
  }
  return cartas;
};
const getCardColor = (card) => {
  if (!card) return 'text-gray-400';
  const suit = (typeof card === 'object' ? (card.palo || '') : card).toLowerCase();
  if (suit.includes('h') || suit.includes('d')) return 'text-red-600';
  return 'text-gray-900';
};
const formatCard = (card) => {
  if (!card) return '';
  if (typeof card === 'object') return (card.valor || '') + (card.palo || '');
  return card;
};
const getSuitSymbol = (card) => {
  if (!card) return '';
  const suit = (typeof card === 'object' ? (card.palo || '') : card).toLowerCase();
  if (suit.includes('h')) return '♥';
  if (suit.includes('d')) return '♦';
  if (suit.includes('c')) return '♣';
  if (suit.includes('s')) return '♠';
  return '';
};

// ── Paginación: filtrar solo los links numéricos ──────────────
const paginaLinks = computed(() => {
  if (!props.partidas?.links) return [];
  return props.partidas.links.filter((link) => {
    // Excluir prev y next (« Previous, Next »)
    return link.label !== '&laquo; Previous' && link.label !== 'Next &raquo;';
  });
});
const prevLink = computed(() => {
  return props.partidas?.links?.[0] || null;
});
const nextLink = computed(() => {
  const links = props.partidas?.links;
  return links?.[links.length - 1] || null;
});
</script>

<template>
  <div class="flex flex-col">
    <div class="overflow-x-auto pb-4">
      <div class="block">
        <div class="overflow-x-auto w-full border rounded-lg border-gray-300">
          <!-- ═══ TABLA ═══ -->
          <table class="w-full rounded-xl">
            <thead>
              <tr class="bg-gray-50">
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize"> Partida </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize"> Código </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize min-w-[150px]"> Mesa &amp; Ronda </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize"> Estado </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize"> Monto Bote </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize min-w-[200px]"> Cartas Comunitarias </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize min-w-[150px]"> Fecha </th>
                <th scope="col" class="p-5 text-left whitespace-nowrap text-sm leading-6 font-semibold text-gray-900 capitalize"> Acciones </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-300">
              <tr
                v-for="item in partidas?.data"
                :key="item.id"
                class="bg-white transition-all duration-500 hover:bg-gray-50"
              >
                <!-- Partida -->
                <td class="p-5 whitespace-nowrap text-sm leading-6 font-medium text-gray-900">
                  Partida #{{ item.id }}
                </td>

                <!-- Código -->
                <td class="p-5 whitespace-nowrap text-sm leading-6 font-medium text-gray-900">
                  {{ item.codigo }}
                </td>

                <!-- Mesa & Ronda -->
                <td class="px-5 py-3">
                  <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center shrink-0">
                      <span class="font-semibold text-xs text-indigo-600">M-{{ item.mesa_id }}</span>
                    </div>
                    <div>
                      <p class="font-normal text-sm text-gray-900">Mesa {{ item.mesa_id }}</p>
                      <p class="font-normal text-xs leading-5 text-gray-400">{{ item.ronda_actual || 'Esperando...' }}</p>
                    </div>
                  </div>
                </td>

                <!-- Estado (estilo pill de tabla.txt) -->
                <td class="p-5 whitespace-nowrap text-sm leading-6 font-medium text-gray-900">
                  <div :class="['py-1.5 px-2.5 rounded-full flex justify-center w-24 items-center gap-1', getEstadoBg(item.estado_partida)]">
                    <svg width="5" height="6" viewBox="0 0 5 6" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <circle cx="2.5" cy="3" r="2.5" :fill="getEstadoDot(item.estado_partida)"></circle>
                    </svg>
                    <span :class="['font-medium text-xs capitalize', getEstadoText(item.estado_partida)]">{{ item.estado_partida }}</span>
                  </div>
                </td>

                <!-- Monto Bote -->
                <td class="p-5 whitespace-nowrap text-sm leading-6 font-semibold text-emerald-600">
                  {{ formatMonto(item.monto_total_bote) }}
                </td>

                <!-- Cartas Comunitarias -->
                <td class="p-5 whitespace-nowrap">
                  <div class="flex items-center gap-1">
                    <template v-if="getCartasPreview(item.detalle_partida).length">
                      <div
                        v-for="(card, idx) in getCartasPreview(item.detalle_partida)"
                        :key="idx"
                        :class="['w-8 h-11 rounded-md bg-white border border-gray-300 flex flex-col items-center justify-center text-[10px] font-bold shadow-sm', getCardColor(card)]"
                      >
                        <span class="leading-none">{{ formatCard(card) }}</span>
                        <span class="text-[8px] leading-none opacity-50">{{ getSuitSymbol(card) }}</span>
                      </div>
                    </template>
                    <span v-else class="font-normal text-xs text-gray-400 italic">Sin cartas</span>
                  </div>
                </td>

                <!-- Fecha -->
                <td class="p-5 whitespace-nowrap">
                  <p class="font-normal text-sm text-gray-900">{{ formatFecha(item.fecha_hora_iniciado) }}</p>
                  <p v-if="item.fecha_hora_finalizado" class="font-normal text-xs leading-5 text-gray-400">{{ formatFecha(item.fecha_hora_finalizado) }}</p>
                </td>

                <!-- Acciones -->
                <td class="p-5">
                  <div class="flex items-center gap-0.5">
                    <button
                      @click="abrirDetalle(item)"
                      class="p-2 rounded-full bg-white border border-gray-200 group transition-all duration-500 hover:bg-indigo-600 flex items-center"
                      title="Ver detalle"
                    >
                      <svg class="cursor-pointer w-5 h-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path class="fill-indigo-500 group-hover:fill-white" d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Empty State -->
          <div v-if="!partidas?.data?.length" class="py-16 text-center bg-white">
            <p class="font-medium text-sm text-gray-500">No se encontraron partidas asociadas a este perfil.</p>
          </div>
        </div>

        <!-- ═══ PAGINACIÓN ═══ -->
        <div v-if="partidas?.last_page > 1" class="flex items-center justify-center py-4 gap-6">
          <!-- Anterior -->
          <button
            @click="cambiarPagina(prevLink?.url)"
            :disabled="!prevLink?.url"
            :class="[
              'flex items-center gap-2 px-3 py-2 text-gray-600 font-medium text-sm hover:text-gray-900 transition-all duration-300',
              !prevLink?.url ? 'opacity-30 cursor-not-allowed' : 'cursor-pointer'
            ]"
          >
            <svg width="20" height="20" viewBox="0 0 21 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M13.0002 14.9999L8 9.99967L13.0032 4.99652" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path>
            </svg>
            Anterior
          </button>

          <!-- Números de página -->
          <div class="flex items-center gap-2">
            <button
              v-for="link in paginaLinks"
              :key="link.label"
              @click="cambiarPagina(link.url)"
              :disabled="!link.url && !link.active"
              v-html="link.label"
              :class="[
                'min-w-[40px] h-10 px-3 text-sm font-medium rounded-full transition-all duration-500',
                link.active
                  ? 'bg-indigo-600 text-white'
                  : 'text-gray-600 bg-gray-50 hover:bg-indigo-600 hover:text-white',
                !link.url && !link.active ? 'opacity-30 cursor-not-allowed' : 'cursor-pointer'
              ]"
            ></button>
          </div>

          <!-- Siguiente -->
          <button
            @click="cambiarPagina(nextLink?.url)"
            :disabled="!nextLink?.url"
            :class="[
              'flex items-center gap-2 px-3 py-2 text-gray-600 font-medium text-sm hover:text-gray-900 transition-all duration-300',
              !nextLink?.url ? 'opacity-30 cursor-not-allowed' : 'cursor-pointer'
            ]"
          >
            Siguiente
            <svg width="20" height="20" viewBox="0 0 21 20" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M8.00295 4.99646L13.0032 9.99666L8 14.9998" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         MODAL DETALLE PARTIDA
         ══════════════════════════════════════════════════════════ -->
    <Transition name="fade">
      <div v-if="mostrarModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="cerrarModal"></div>

        <Transition name="scale">
          <div v-if="mostrarModal" class="relative bg-white w-full max-w-4xl max-h-[90vh] rounded-lg shadow-2xl overflow-hidden flex flex-col border border-gray-300">

            <!-- Header -->
            <div class="px-6 py-5 bg-gray-50 border-b border-gray-200 flex items-center justify-between shrink-0">
              <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-indigo-50 flex items-center justify-center">
                  <span class="font-bold text-lg text-indigo-600">#{{ partidaSeleccionada?.id }}</span>
                </div>
                <div>
                  <h3 class="font-semibold text-lg text-gray-900">Detalle Partida #{{ partidaSeleccionada?.id }}</h3>
                  <div class="flex items-center gap-2 mt-0.5">
                    <span class="font-normal text-xs text-gray-400">{{ partidaSeleccionada?.codigo }}</span>
                    <span class="w-1 h-1 rounded-full bg-gray-300"></span>
                    <div :class="['py-0.5 px-2 rounded-full flex items-center gap-1', getEstadoBg(partidaSeleccionada?.estado_partida)]">
                      <svg width="5" height="6" viewBox="0 0 5 6" fill="none"><circle cx="2.5" cy="3" r="2.5" :fill="getEstadoDot(partidaSeleccionada?.estado_partida)"></circle></svg>
                      <span :class="['font-medium text-xs capitalize', getEstadoText(partidaSeleccionada?.estado_partida)]">{{ partidaSeleccionada?.estado_partida }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <button @click="cerrarModal" class="p-2 rounded-full bg-white border border-gray-200 group transition-all duration-500 hover:bg-red-600 flex items-center" title="Cerrar">
                <svg class="w-5 h-5 text-gray-500 group-hover:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>

            <!-- Body -->
            <div class="flex-grow overflow-y-auto p-6 bg-white custom-scrollbar">

              <!-- Stats -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
                  <p class="font-normal text-xs text-gray-400 uppercase tracking-wide mb-2">Mesa</p>
                  <span class="font-bold text-xl text-gray-900">M-{{ partidaSeleccionada?.mesa_id }}</span>
                  <span class="ml-2 font-medium text-xs text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full capitalize">{{ partidaSeleccionada?.ronda_actual || 'N/A' }}</span>
                </div>
                <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
                  <p class="font-normal text-xs text-gray-400 uppercase tracking-wide mb-2">Jugadores</p>
                  <span class="font-bold text-xl text-gray-900">{{ partidaSeleccionada?.detalle_partida?.jugadores?.length || 0 }}</span>
                </div>
                <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
                  <p class="font-normal text-xs text-gray-400 uppercase tracking-wide mb-2">Bote Total</p>
                  <span class="font-bold text-xl text-emerald-600">{{ formatMonto(partidaSeleccionada?.monto_total_bote) }}</span>
                </div>
              </div>

              <!-- Cartas -->
              <div v-if="getCartasPreview(partidaSeleccionada?.detalle_partida).length" class="mb-6">
                <p class="font-normal text-xs text-gray-400 uppercase tracking-wide mb-3">Cartas Comunitarias</p>
                <div class="flex gap-2 overflow-x-auto pb-2">
                  <div
                    v-for="(card, idx) in getCartasPreview(partidaSeleccionada?.detalle_partida)"
                    :key="idx"
                    :class="['w-12 h-16 rounded-lg bg-white border border-gray-300 flex flex-col items-center justify-center text-sm font-bold shadow-sm', getCardColor(card)]"
                  >
                    <span class="leading-none">{{ formatCard(card) }}</span>
                    <span class="text-xs opacity-40 mt-0.5">{{ getSuitSymbol(card) }}</span>
                  </div>
                </div>
              </div>

              <!-- JSON -->
              <div>
                <p class="font-normal text-xs text-gray-400 uppercase tracking-wide mb-3">Detalle Completo (JSON)</p>
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200 overflow-hidden min-h-[300px]">
                  <JsonViewer :value="partidaSeleccionada?.detalle_partida" :expand-depth="3" copyable boxed sort theme="light" />
                </div>
              </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-end shrink-0">
              <button @click="cerrarModal" class="py-2.5 px-6 font-medium text-sm text-white bg-indigo-600 rounded-full transition-all duration-500 hover:bg-indigo-700">
                Cerrar
              </button>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.scale-enter-active, .scale-leave-active { transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1); }
.scale-enter-from, .scale-leave-to { opacity: 0; transform: scale(0.95) translateY(20px); }

:deep(.jv-container) { font-family: 'JetBrains Mono', 'Fira Code', ui-monospace, monospace !important; background: transparent !important; padding: 0 !important; }
:deep(.jv-node) { font-size: 13px !important; }
:deep(.jv-key) { color: #6366f1 !important; font-weight: 600 !important; }
:deep(.jv-string) { color: #10b981 !important; }
:deep(.jv-number) { color: #f59e0b !important; font-weight: 700 !important; }
</style>