<script setup>
import { computed } from 'vue';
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
  }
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
          v-for="seat in asientos" 
          :key="seat.posicion"
          class="seat-position"
          :class="`seat-${seat.posicion}-of-${maxJugadores}`"
        >
          <PlayerSeat 
            v-if="seat.jugador"
            :jugador="seat.jugador" 
            :is-current-turn="activePlayerId === seat.jugador.id"
            :seat-index="seat.posicion"
          />
          <EmptySeat 
            v-else 
            :posicion="seat.posicion" 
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
  transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

/* 
   Layout Ovalado Premium
   Se definen posiciones específicas para diferentes configuraciones de mesa (2, 3, 5, 6, 9)
*/

/* --- Mesa de 5 o 6 (Mesa Corta) --- */
.seat-1-of-6, .seat-1-of-5 { bottom: 0; left: 50%; transform: translate(-50%, 40%); }
.seat-2-of-6, .seat-2-of-5 { left: 0; top: 70%; transform: translate(-45%, -50%); }
.seat-3-of-6, .seat-3-of-5 { left: 0; top: 30%; transform: translate(-45%, -50%); }
.seat-4-of-6, .seat-4-of-5 { top: 0; left: 50%; transform: translate(-50%, -60%); }
.seat-5-of-6, .seat-5-of-5 { right: 0; top: 30%; transform: translate(45%, -50%); }
.seat-6-of-6 { right: 0; top: 70%; transform: translate(45%, -50%); }

/* --- Mesa de 2 o 3 (Heads up / Short Handed) --- */
.seat-1-of-3, .seat-1-of-2 { bottom: 0; left: 50%; transform: translate(-50%, 40%); }
.seat-2-of-3 { left: 0; top: 40%; transform: translate(-45%, -50%); }
.seat-3-of-3, .seat-2-of-2 { right: 0; top: 40%; transform: translate(45%, -50%); }

/* --- Mesa de 9 (Full Ring) --- */
.seat-1-of-9 { bottom: 0; left: 50%; transform: translate(-50%, 40%); }
.seat-2-of-9 { bottom: 15%; left: 10%; transform: translate(-50%, 50%); }
.seat-3-of-9 { left: 0; top: 50%; transform: translate(-45%, -50%); }
.seat-4-of-9 { top: 15%; left: 10%; transform: translate(-50%, -50%); }
.seat-5-of-9 { top: 0; left: 50%; transform: translate(-50%, -60%); }
.seat-6-of-9 { top: 15%; right: 10%; transform: translate(50%, -50%); }
.seat-7-of-9 { right: 0; top: 50%; transform: translate(45%, -50%); }
.seat-8-of-9 { bottom: 15%; right: 10%; transform: translate(50%, 50%); }
.seat-9-of-9 { bottom: 0; right: 25%; transform: translate(50%, 40%); }

/* Tablet Positioning Adjustments */
@media (max-width: 768px) {
  .seat-1-of-6, .seat-1-of-3, .seat-1-of-9 { bottom: 5%; }
}
</style>
