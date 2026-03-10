<script setup>
import { computed } from 'vue';
import PlayerSeat from './PlayerSeat.vue';
import Card from './Card.vue';
import ChipStack from './ChipStack.vue';

const props = defineProps({
  jugadores: {
    type: Array,
    default: () => []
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
  }
});

const jugadoresPosicionados = computed(() => {
  return props.jugadores.slice(0, 6).map((p, i) => ({
    ...p,
    seatClass: `seat-${i}`
  }));
});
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
          v-for="(jugador, idx) in jugadoresPosicionados" 
          :key="jugador.id"
          class="seat-position"
          :class="jugador.seatClass"
        >
          <PlayerSeat 
            :jugador="jugador" 
            :is-current-turn="activePlayerId === jugador.id"
            :seat-index="idx"
          />
        </div>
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

.seat-position {
  position: absolute;
  pointer-events: auto;
  transition: all 0.7s ease;
}

/* Base Positioning (Desktop) */
.seat-0 { bottom: 0; left: 50%; transform: translate(-50%, 50%); }
.seat-1 { left: 0; top: 66%; transform: translate(-50%, -50%); }
.seat-2 { left: 0; top: 33%; transform: translate(-50%, -50%); }
.seat-3 { top: 0; left: 50%; transform: translate(-50%, -50%); }
.seat-4 { right: 0; top: 33%; transform: translate(50%, -50%); }
.seat-5 { right: 0; top: 66%; transform: translate(50%, -50%); }

/* Tablet Positioning Adjustments */
@media (max-width: 768px) {
  .seat-0 { bottom: 5%; }
  .seat-1 { left: 5%; top: 70%; }
  .seat-2 { left: 5%; top: 30%; }
  .seat-3 { top: 5%; }
  .seat-4 { right: 5%; top: 30%; }
  .seat-5 { right: 5%; top: 70%; }
}

/* Mobile Positioning Adjustments (more vertical layout) */
@media (max-width: 480px) {
  .seat-0 { bottom: 2%; }
  .seat-1 { left: 10%; top: 75%; }
  .seat-2 { left: 10%; top: 25%; }
  .seat-3 { top: 2%; }
  .seat-4 { right: 10%; top: 25%; }
  .seat-5 { right: 10%; top: 75%; }
}
</style>
