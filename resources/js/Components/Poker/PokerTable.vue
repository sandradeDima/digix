<script setup>
import { computed, ref, watch } from 'vue';
import PlayerSeat from './PlayerSeat.vue';
import EmptySeat from './EmptySeat.vue';
import Card from './Card.vue';
import ChipStack from './ChipStack.vue';

const props = defineProps({
  asientos: {
    type: Array,
    required: true
  },
  cartasComunitarias: {
    type: Array,
    default: () => []
  },
  pot: {
    type: Number,
    default: 0
  },
  activePlayerId: {
    type: Number,
    default: null
  },
  maxJugadores: {
    type: Number,
    default: 10
  },
  showdown: {
    type: Boolean,
    default: false
  },
  winnerSeatIds: {
    type: Array,
    default: () => []
  },
  winnerAnimationKey: {
    type: String,
    default: ''
  }
});

const transferChips = ref([]);
const lastVisiblePot = ref(0);

watch(
  () => props.pot,
  (value) => {
    const amount = Number(value ?? 0);
    if (amount > 0) {
      lastVisiblePot.value = amount;
    }
  },
  { immediate: true }
);

/**
 * Lógica de Posicionamiento Oval Matemático
 * Calcula las coordenadas (x, y) para cada asiento basándose en el total de jugadores.
 */
const asientosConEstilo = computed(() => {
  const n = props.maxJugadores;
  return props.asientos.map((seat, index) => {
    // Ajuste de ángulo: 
    // - Las matemáticas (sin/cos) empiezan en 3 o'clock.
    // - Queremos que la posición 1 esté en 6 o'clock (centro inferior).
    // - El ángulo se calcula en radianes. PI/2 es 90 grados (abajo).
    const angle = ((index / n) * 2 * Math.PI) + (Math.PI / 2);
    
    // Radios de la elipse (en porcentaje del contenedor)
    // rx: radio horizontal, ry: radio vertical
    // Los valores 42 y 40 dejan margen para que los asientos no se salgan.
    const rx = 42; 
    const ry = 40;

    const x = 50 + rx * Math.cos(angle);
    const y = 50 + ry * Math.sin(angle);
    const dx = 50 - x;
    const dy = 50 - y;
    const magnitude = Math.hypot(dx, dy) || 1;
    const betDistance = 68;
    const betOffsetX = (dx / magnitude) * betDistance;
    const betOffsetY = (dy / magnitude) * betDistance;

    return {
      ...seat,
      estilo: {
        left: `${x}%`,
        top: `${y}%`,
        transform: 'translate(-50%, -50%)'
      },
      betStyle: {
        '--bet-offset-x': `${betOffsetX.toFixed(2)}px`,
        '--bet-offset-y': `${betOffsetY.toFixed(2)}px`,
      },
    };
  });
});

const winnerSeatSet = computed(
  () =>
    new Set(
      (Array.isArray(props.winnerSeatIds) ? props.winnerSeatIds : [])
        .map((seat) => Number(seat))
        .filter((seat) => Number.isInteger(seat) && seat > 0)
    )
);

const shouldRevealCards = (seat) => {
  const jugador = seat?.jugador;
  if (!props.showdown || !jugador) return false;
  if (!Array.isArray(jugador.cartas) || jugador.cartas.length === 0) return false;
  const estado = String(jugador.estado_jugador ?? "").toLowerCase().trim();
  if (["retirado", "folded", "sala_espera"].includes(estado)) return false;
  return true;
};

const isWinnerSeat = (seat) => winnerSeatSet.value.has(Number(seat?.posicion ?? 0));

const clearTransferChips = () => {
  transferChips.value = [];
};

const startPotToWinnerAnimation = () => {
  const targetSeatIds = [...winnerSeatSet.value];
  if (!targetSeatIds.length) return;

  const seatById = new Map(
    asientosConEstilo.value.map((seat) => [Number(seat.posicion), seat])
  );

  const estimatedPot = Math.max(0, Number(lastVisiblePot.value || props.pot || 0));
  const chipsPerWinner = Math.min(7, Math.max(3, Math.round(estimatedPot / 120)));
  const now = Date.now();
  const chips = [];

  targetSeatIds.forEach((seatId, winnerIndex) => {
    const seat = seatById.get(Number(seatId));
    if (!seat || !seat.estilo?.left || !seat.estilo?.top) return;

    for (let i = 0; i < chipsPerWinner; i++) {
      const delay = winnerIndex * 130 + i * 75;
      const duration = 820 + Math.floor(Math.random() * 200);
      const jitterX = (Math.random() - 0.5) * 18;
      const jitterY = (Math.random() - 0.5) * 18;
      chips.push({
        id: `${now}-${seatId}-${i}`,
        toLeft: seat.estilo.left,
        toTop: seat.estilo.top,
        delay,
        duration,
        jitterX,
        jitterY,
      });
    }
  });

  if (!chips.length) return;
  transferChips.value = chips;
  const totalMs = Math.max(...chips.map((chip) => chip.delay + chip.duration)) + 280;
  window.setTimeout(clearTransferChips, totalMs);
};

watch(
  () => props.winnerAnimationKey,
  (newKey, oldKey) => {
    if (!newKey || newKey === oldKey) return;
    if (!props.showdown) return;
    startPotToWinnerAnimation();
  }
);
</script>

<template>
  <div class="table-wrapper">
    <!-- The Felt (Oval Table) -->
    <div class="poker-table">
      <!-- Table Texture -->
      <div class="table-texture"></div>

      <!-- Inner Border -->
      <div class="table-inner-border"></div>

      <!-- Center Area -->
      <div class="center-area">
        <!-- Pot -->
        <div v-if="pot > 0" class="pot-container">
          <ChipStack :amount="pot" color="#10b981" size="md" />
          <span class="pot-label">Pot: ${{ pot }}</span>
        </div>

        <!-- Community Cards -->
        <div class="community-cards-row">
          <Card 
            v-for="(carta, idx) in cartasComunitarias" 
            :key="idx"
            :valor="carta.valor"
            :palo="carta.palo"
            size="md"
            class="community-card-anim"
          />
          <!-- Placeholders -->
          <div 
            v-for="i in Math.max(0, 5 - cartasComunitarias.length)" 
            :key="'empty-'+i"
            class="card-placeholder"
          ></div>
        </div>
      </div>

      <!-- Players Positioning -->
      <div class="players-container">
        <div 
          v-for="seat in asientosConEstilo" 
          :key="seat.posicion"
          class="seat-position"
          :style="seat.estilo"
        >
          <PlayerSeat 
            v-if="seat.jugador"
            :jugador="seat.jugador" 
            :is-current-turn="activePlayerId === seat.jugador.id"
            :bet-style="seat.betStyle"
            :show-cards="shouldRevealCards(seat)"
            :is-winner="isWinnerSeat(seat)"
          />
          <EmptySeat 
            v-else 
            :posicion="seat.posicion"
           
          />
        </div>
      </div>

      <div class="pot-transfer-layer" aria-hidden="true">
        <div
          v-for="chip in transferChips"
          :key="chip.id"
          class="transfer-chip"
          :style="{
            '--to-left': chip.toLeft,
            '--to-top': chip.toTop,
            '--delay': `${chip.delay}ms`,
            '--duration': `${chip.duration}ms`,
            '--jitter-x': `${chip.jitterX}px`,
            '--jitter-y': `${chip.jitterY}px`,
          }"
        ></div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.table-wrapper {
  position: relative;
  width: 100%;
  max-width: 900px;
  aspect-ratio: 16 / 9;
  margin: 0 auto;
  perspective: 1000px;
  user-select: none;
}

.poker-table {
  position: absolute;
  inset: 0;
  background-color: #064e3b;
  border-radius: 200px;
  border: 12px solid #78350f;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8), inset 0 0 100px rgba(0, 0, 0, 0.5);
  overflow: visible;
}

/* Mobile specific table adjustments */
@media (max-width: 768px) {
  .table-wrapper {
    aspect-ratio: 4 / 3; /* More square-ish for tablets/mobiles */
    max-width: 500px;
  }
  .poker-table { 
    border-radius: 120px; 
    border-width: 8px; 
  }
}

@media (max-width: 480px) {
  .table-wrapper {
    aspect-ratio: 1 / 1.1; /* Vertical-ish for phones */
    max-width: 320px;
  }
  .poker-table { 
    border-radius: 80px; 
    border-width: 6px; 
  }
}

.table-texture {
  position: absolute;
  inset: 0;
  border-radius: 190px;
  opacity: 0.1;
  pointer-events: none;
  background-image: radial-gradient(circle, #fff 1px, transparent 1px);
  background-size: 20px 20px;
}

@media (max-width: 768px) { .table-texture { border-radius: 110px; } }
@media (max-width: 480px) { .table-texture { border-radius: 70px; } }

.table-inner-border {
  position: absolute;
  inset: 16px;
  border-radius: 180px;
  border: 1px solid rgba(52, 211, 153, 0.2);
  pointer-events: none;
}

@media (max-width: 768px) { .table-inner-border { border-radius: 100px; inset: 10px; } }
@media (max-width: 480px) { .table-inner-border { border-radius: 60px; inset: 8px; } }

.center-area {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  pointer-events: none;
  z-index: 5;
}

.pot-container {
  margin-bottom: 24px;
  display: flex;
  flex-direction: column;
  align-items: center;
}

@media (max-width: 768px) { .pot-container { margin-bottom: 12px; transform: scale(0.85); } }

.pot-label {
  margin-top: 4px;
  padding: 4px 12px;
  background-color: rgba(0, 0, 0, 0.4);
  border-radius: 9999px;
  color: white;
  font-size: 11px;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

.community-cards-row {
  display: flex;
  gap: 8px;
  pointer-events: auto;
}

@media (max-width: 768px) { .community-cards-row { gap: 4px; transform: scale(0.8); } }
@media (max-width: 480px) { .community-cards-row { transform: scale(0.65); } }

.card-placeholder {
  width: 56px;
  height: 80px;
  border: 2px solid rgba(52, 211, 153, 0.1);
  border-radius: 8px;
  background-color: rgba(0, 0, 0, 0.1);
}

.community-card-anim {
  animation: cardFadeIn 0.5s ease-out forwards;
}

@keyframes cardFadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

.players-container {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.pot-transfer-layer {
  position: absolute;
  inset: 0;
  z-index: 30;
  pointer-events: none;
  overflow: visible;
}

.transfer-chip {
  position: absolute;
  left: 50%;
  top: 50%;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  border: 2px solid rgba(255, 255, 255, 0.72);
  box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.18), 0 4px 12px rgba(0, 0, 0, 0.35);
  background:
    radial-gradient(circle at 30% 30%, rgba(255,255,255,0.9) 0 2px, transparent 3px),
    radial-gradient(circle at center, #10b981 0 48%, #065f46 52% 100%);
  transform: translate(-50%, -50%);
  opacity: 0;
  animation: chipToWinner var(--duration, 900ms) cubic-bezier(0.16, 1, 0.3, 1) var(--delay, 0ms) forwards;
}

@keyframes chipToWinner {
  0% {
    left: 50%;
    top: 50%;
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.35);
  }
  15% {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1.02);
  }
  100% {
    left: calc(var(--to-left, 50%) + var(--jitter-x, 0px));
    top: calc(var(--to-top, 50%) + var(--jitter-y, 0px));
    opacity: 0;
    transform: translate(-50%, -50%) scale(0.85);
  }
}

.seat-position {
  position: absolute;
  pointer-events: auto;
  transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
  z-index: 10;
}

/* Tablet & Mobile Adjustments for the whole table if needed */
@media (max-width: 768px) {
  .seat-position {
    transform: translate(-50%, -50%) scale(0.9) !important;
  }
}

@media (max-width: 480px) {
  .seat-position {
    transform: translate(-50%, -50%) scale(0.75) !important;
  }
}
</style>
