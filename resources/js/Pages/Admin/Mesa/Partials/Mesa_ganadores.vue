<script setup>
import { computed, reactive, onMounted } from "vue";
const props = defineProps({
 
  detallesMesa: Object,
  partidaActual: Object,

  
});
 
const asientosBase = [
  {
    lado: "left",
    panelPosClass: "top-[3.5%] left-[2.5%] sm:top-[7%] sm:left-[10%]",
    fichasPos: { top: "33%", left: "30%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[3.5%] right-[2.5%] sm:top-[7%] sm:right-[10%]",
    fichasPos: { top: "33%", right: "30%" },
  },
  {
    lado: "right",
    panelPosClass: "bottom-[3.5%] right-[2.5%] sm:bottom-[7%] sm:right-[10%]",
    fichasPos: { bottom: "33%", right: "30%" },
  },
  {
    lado: "left",
    panelPosClass: "bottom-[3.5%] left-[2.5%] sm:bottom-[7%] sm:left-[10%]",
    fichasPos: { bottom: "33%", left: "30%" },
  },
];

function formatSaldo(saldo) {
  if (saldo == null || saldo === "") return "$0";
  if (typeof saldo === "string") return saldo.startsWith("$") ? saldo : `$${saldo}`;
  return `$${saldo}`;
}

function formatMonto(monto) {
  const numero = Number(monto) || 0;
  return Number.isInteger(numero) ? `${numero}` : numero.toFixed(2);
}

const asientos = computed(() => {
  const jugadores = Array.isArray(props.partidaActual?.jugadores)
    ? props.partidaActual.jugadores
    : [];

  return jugadores.map((jugador, index) => {
    const seat = asientosBase[index % asientosBase.length];
    return {
      id: jugador?.id ?? index + 1,
      nombre: jugador?.username ?? jugador?.name ?? `Player ${index + 1}`,
      saldo: formatSaldo(jugador?.saldo),
      esTurno: Number(jugador?.es_turno) === 1,
      lado: seat.lado,
      panelPosClass: seat.panelPosClass,
      fichasPos: seat.fichasPos,
    };
  });
});

const pozos = computed(() => {
  const listaPozos = Array.isArray(props.partidaActual?.pozos)
    ? props.partidaActual.pozos
    : [];

  return listaPozos.map((pozo, index) => {
    const jugadoresElegibles = Array.isArray(pozo?.jugadores_elegibles)
      ? pozo.jugadores_elegibles
      : [];

    const nombresJugadores = jugadoresElegibles
      .map((jugador) => jugador?.name)
      .filter(Boolean)
      .join(" | ");

    const monto = pozo?.monto ?? 0;
    const nombresElegibles = jugadoresElegibles
      .map((jugador) => jugador?.name)
      .filter(Boolean);
    const detalle = nombresJugadores
      ? `${nombresJugadores} - $${monto}`
      : `$${monto}`;

    return {
      id: pozo?.pot_id ?? index + 1,
      titulo: `Pozo ${index + 1}`,
      detalle,
      monto,
      jugadoresElegibles: nombresElegibles,
    };
  });
});

const splitThreshold = 60;
const splitModeByPozo = reactive({});
const gestureStates = new Map();

function getGestureState(pozoId) {
  if (!gestureStates.has(pozoId)) {
    gestureStates.set(pozoId, {
      pointers: new Map(),
      initialDistance: null,
      splitLocked: false,
    });
  }

  return gestureStates.get(pozoId);
}

function getDistance(pointA, pointB) {
  const dx = pointA.x - pointB.x;
  const dy = pointA.y - pointB.y;
  return Math.hypot(dx, dy);
}

function getPozoCloneCount(pozo) {
  const totalElegibles = Array.isArray(pozo?.jugadoresElegibles)
    ? pozo.jugadoresElegibles.length
    : 0;
  return Math.max(1, totalElegibles);
}

function hasJugadoresElegibles(pozo) {
  return Array.isArray(pozo?.jugadoresElegibles) && pozo.jugadoresElegibles.length > 0;
}

function triggerSplit(pozo) {
  if (!pozo?.id) return;
  if (!hasJugadoresElegibles(pozo)) return;
  splitModeByPozo[pozo.id] = true;
}

function showOriginal(pozoId) {
  splitModeByPozo[pozoId] = false;
}

function togglePozoCard(pozo, card) {
  if (card?.isClone) {
    showOriginal(pozo?.id);
    return;
  }
  triggerSplit(pozo);
}

function triggerSplitById(pozoId) {
  const pozo = pozos.value.find((item) => item.id === pozoId);
  if (!pozo) return;
  triggerSplit(pozo);
}

function onPointerDown(pozoId, event) {
  const state = getGestureState(pozoId);
  state.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

  if (state.pointers.size === 2) {
    const [pointA, pointB] = Array.from(state.pointers.values());
    state.initialDistance = getDistance(pointA, pointB);
  }

  event.currentTarget?.setPointerCapture?.(event.pointerId);
}

function onPointerMove(pozoId, event) {
  const state = getGestureState(pozoId);
  if (!state.pointers.has(event.pointerId)) return;

  state.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
  if (state.pointers.size !== 2) return;

  const [pointA, pointB] = Array.from(state.pointers.values());
  const currentDistance = getDistance(pointA, pointB);

  if (state.initialDistance == null) {
    state.initialDistance = currentDistance;
    return;
  }

  const expandedDistance = currentDistance - state.initialDistance;
  if (expandedDistance >= splitThreshold && !state.splitLocked) {
    triggerSplitById(pozoId);
    state.splitLocked = true;
  }
}

function onPointerUp(pozoId, event) {
  const state = getGestureState(pozoId);
  state.pointers.delete(event.pointerId);
  event.currentTarget?.releasePointerCapture?.(event.pointerId);

  if (state.pointers.size < 2) {
    state.initialDistance = null;
  }

  // Desbloquea cuando termina el gesto completo para evitar disparos repetidos.
  if (state.pointers.size === 0) {
    state.splitLocked = false;
  }
}

function getPozoCards(pozo) {
  const pozoId = pozo?.id;
  if (!pozoId) return [];

  const isSplit = Boolean(splitModeByPozo[pozoId]);
  if (!isSplit) {
    return [
      {
        key: `${pozoId}-original`,
        index: 0,
        total: 1,
        isClone: false,
      },
    ];
  }

  const instances = getPozoCloneCount(pozo);
  return Array.from({ length: instances }, (_, index) => ({
    key: `${pozoId}-clone-${index}`,
    index,
    total: instances,
    isClone: true,
  }));
}

function getPozoDetalle(pozo, card) {
  if (!card?.isClone) return pozo?.detalle ?? "";

  const jugadoresElegibles = Array.isArray(pozo?.jugadoresElegibles)
    ? pozo.jugadoresElegibles
    : [];

  if (jugadoresElegibles.length === 0) return pozo?.detalle ?? "";

  const montoDividido = (Number(pozo?.monto) || 0) / jugadoresElegibles.length;
  const cloneIndex = Math.max(0, card?.index ?? 0);
  const nombreJugador = jugadoresElegibles[cloneIndex % jugadoresElegibles.length];

  return `${nombreJugador} - $${formatMonto(montoDividido)}`;
}

function getSplitOffset(index, total) {
  if (total <= 1) return "0px";
  const center = (total - 1) / 2;
  const delta = index - center;
  return `calc(${delta} * clamp(14px, 4vw, 28px))`;
}

onMounted(() => {
  console.log("partidaActual 2", props.partidaActual);
  console.log("detallesMesa 2", props.detallesMesa);
  
  
});
</script>

<template>
  <div class="mt-4">
    <h2 class="mb-4 text-xl font-semibold text-slate-800">Ganadores</h2>

    <section class="rounded-xl bg-zinc-200/90 p-2.5 sm:p-5">
      <div
        class="relative mx-auto min-h-[520px] w-full max-w-[1020px] overflow-hidden rounded-2xl aspect-[5/6] sm:min-h-[420px] sm:aspect-[4/3] md:min-h-[360px] md:aspect-[16/10]"
      >
        <div
          class="absolute inset-[4%] rounded-[999px] bg-gradient-to-b from-zinc-900 via-zinc-800 to-zinc-950 p-[8px] shadow-[0_16px_35px_rgba(0,0,0,0.5)] sm:inset-[5%] sm:p-[10px]"
        >
          <div
            class="relative h-full w-full overflow-hidden rounded-[999px] border border-emerald-300/35 bg-gradient-to-br from-emerald-900 via-emerald-800 to-emerald-900"
          >
            <div class="absolute inset-[12%] rounded-[999px] border border-emerald-300/25"></div>
          </div>
        </div>

        <article
          v-for="asiento in asientos"
          :key="asiento.id"
          class="absolute z-30"
          :class="asiento.panelPosClass"
        >
          <div class="relative">
            <div
              class="flex h-[50px] min-w-[98px] items-center rounded-md border text-white shadow-md transition-all duration-300 sm:h-[58px] sm:min-w-[136px]"
              :class="[
                asiento.lado === 'right' ? 'justify-end pr-2.5 sm:pr-3' : 'justify-start pl-2.5 sm:pl-3',
                asiento.esTurno
                  ? 'animate-turn-glow border-emerald-300 bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-700 shadow-[0_0_0_2px_rgba(16,185,129,0.35),0_0_20px_rgba(16,185,129,0.55)]'
                  : 'border-zinc-700 bg-zinc-900',
              ]"
            >
              <div :class="[asiento.lado === 'right' ? 'text-right' : 'text-left']" class="leading-tight pt-2  ">
                <p class="m-0 text-[9px] font-semibold sm:text-[11px]" :class="asiento.esTurno ? 'text-emerald-50' : 'text-zinc-100'">
                  {{ asiento.nombre }}
                </p>
                <!-----<p v-if="asiento.esTurno" class="m-0 text-[7px] font-black uppercase tracking-[0.08em] text-emerald-100 sm:text-[8px]">
                  EN TURNO
                </p> -->
                <p class="m-0 text-base font-black tracking-tight sm:text-xl">{{ asiento.saldo }}</p>
              </div>
            </div>
            <div
              v-if="asiento.esTurno"
              class="absolute -top-2 left-1/2 -translate-x-1/2 rounded-full border border-emerald-300/70 bg-emerald-600 px-2 py-[1px] text-[7px] font-black uppercase tracking-[0.09em] text-white shadow-[0_0_12px_rgba(16,185,129,0.8)] sm:text-[8px]"
            >
              Turno
            </div>

            <div
              class="absolute top-1/2 h-7 w-7 -translate-y-1/2 rounded-full border-2 shadow transition-all duration-300 sm:h-10 sm:w-10"
              :class="[
                asiento.lado === 'right' ? '-left-3.5 sm:-left-4' : '-right-3.5 sm:-right-4',
                asiento.esTurno
                  ? 'animate-turn-chip border-emerald-300 bg-emerald-700 shadow-[0_0_15px_rgba(16,185,129,0.85)]'
                  : 'border-zinc-700 bg-zinc-800',
              ]"
            >
              <div class="relative flex h-full w-full items-center justify-center rounded-full" :class="asiento.esTurno ? 'bg-emerald-600' : 'bg-zinc-700'">
                <div
                  class="absolute top-[5px] h-2.5 w-2.5 rounded-full border sm:top-[7px] sm:h-3.5 sm:w-3.5"
                  :class="asiento.esTurno ? 'border-emerald-100' : 'border-zinc-300'"
                ></div>
                <div
                  class="absolute bottom-[4px] h-2 w-4 rounded-full border sm:bottom-[6px] sm:h-2.5 sm:w-5"
                  :class="asiento.esTurno ? 'border-emerald-100' : 'border-zinc-300'"
                ></div>
              </div>
            </div>
          </div>
        </article>

        <div
          v-for="asiento in asientos"
          :key="`fichas-${asiento.id}`"
          class="absolute z-20 flex items-end gap-1"
          :style="asiento.fichasPos"
        >
        <!----
          <span class="h-4 w-4 rounded-full border border-zinc-700 bg-zinc-50"></span>
          <span class="h-5 w-5 rounded-full border border-indigo-700 bg-indigo-400"></span>
          <span class="h-6 w-6 rounded-full border border-amber-700 bg-amber-400"></span> -->
        </div>
             
        <div class="absolute inset-0 z-20 flex items-center justify-center px-2 sm:px-3">
          <div class="w-full max-w-[740px] pt-14 pb-14 sm:pt-8 sm:pb-8">


        

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 sm:gap-5">
              <div
                v-for="pozo in pozos"
                :key="pozo.id"
                class="group relative rounded-xl border border-white/45 bg-gradient-to-br from-white/55 via-white/35 to-white/20 p-2 shadow-[0_16px_30px_rgba(0,0,0,0.3)] backdrop-blur-md sm:rounded-2xl sm:p-2.5"
                @pointerdown="onPointerDown(pozo.id, $event)"
                @pointermove="onPointerMove(pozo.id, $event)"
                @pointerup="onPointerUp(pozo.id, $event)"
                @pointercancel="onPointerUp(pozo.id, $event)"
              >
                <div
                  class="flex min-h-[96px] items-center justify-center overflow-visible rounded-lg border border-white/70 bg-white/35 px-1 py-1.5 touch-none select-none sm:min-h-[130px] sm:rounded-xl sm:px-1.5 sm:py-2"
                >
                  <div
                    v-for="card in getPozoCards(pozo)"
                    :key="card.key"
                    class="relative transition-transform duration-300 ease-out translate-x-[var(--split-x)]"
                    :style="{ '--split-x': getSplitOffset(card.index, card.total) }"
                  >
                    <div
                      class="split-in w-[5.75rem] overflow-hidden rounded-lg border text-center shadow-[0_12px_24px_rgba(0,0,0,0.28)] sm:w-36 sm:rounded-xl"
                      :class="
                        card.isClone
                          ? 'border-cyan-200/90 bg-gradient-to-b from-cyan-50 via-white to-sky-100 ring-1 ring-cyan-200/70'
                          : 'border-white/80 bg-gradient-to-b from-white via-zinc-50 to-zinc-100 ring-1 ring-white/60'
                      "
                    >
                      <p
                        class="px-1 py-1 text-[9px] font-bold uppercase tracking-[0.07em] text-white sm:py-1.5 sm:text-xs sm:tracking-[0.1em]"
                        :class="card.isClone ? 'bg-gradient-to-r from-cyan-700 to-sky-700' : 'bg-zinc-900'"
                      >
                        {{ pozo.titulo }}
                        <span class="ml-1 opacity-90">{{ card.isClone ? `Ganador ${card.index + 1}` : "Original" }}</span>
                      </p>
                      <p class="px-1.5 pb-1 pt-1.5 text-[10px] font-semibold text-zinc-800 sm:px-2 sm:pt-2 sm:text-sm">{{ getPozoDetalle(pozo, card) }}</p>
                      <div class="px-1.5 pb-1.5 pt-1 sm:px-2 sm:pb-2">
                        <button
                          v-if="card.isClone || hasJugadoresElegibles(pozo)"
                          type="button"
                          class="w-full rounded-md border py-0.5 text-[9px] font-bold uppercase tracking-[0.07em] transition hover:brightness-95 active:scale-[0.99] sm:py-1 sm:text-xs sm:tracking-[0.08em]"
                          :class="
                            card.isClone
                              ? 'border-cyan-300 bg-cyan-50 text-cyan-700'
                              : 'border-emerald-300 bg-emerald-50 text-emerald-700'
                          "
                          @pointerdown.stop.prevent="togglePozoCard(pozo, card)"
                          @click.stop="togglePozoCard(pozo, card)"
                        >
                          {{ card.isClone ? "Ver Original" : "SPLIT" }}
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
                <p class="mt-1.5 text-center text-[9px] font-semibold uppercase tracking-[0.06em] text-zinc-700/90 sm:mt-2 sm:text-[10px] sm:tracking-[0.08em]">
                  Separa dos dedos sobre la tarjeta para ver. 
                </p>
              </div>
            </div>

            
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
@keyframes splitCardIn {
  0% {
    opacity: 0;
    transform: scale(0.86);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes turnGlow {
  0%,
  100% {
    filter: brightness(1);
  }
  50% {
    filter: brightness(1.14);
  }
}

@keyframes turnChipPulse {
  0%,
  100% {
    transform: translateY(-50%) scale(1);
  }
  50% {
    transform: translateY(-50%) scale(1.08);
  }
}

.split-in {
  animation: splitCardIn 280ms cubic-bezier(0.22, 1, 0.36, 1);
}

.animate-turn-glow {
  animation: turnGlow 1.3s ease-in-out infinite;
}

.animate-turn-chip {
  animation: turnChipPulse 1.05s ease-in-out infinite;
}
</style>
