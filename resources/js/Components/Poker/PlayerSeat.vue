<script setup>
import Card from './Card.vue';
import PokerChip from './PokerChip.vue';
import { computed } from 'vue';

const props = defineProps({
  jugador: {
    type: Object,
    required: true
  },
  isCurrentTurn: {
    type: Boolean,
    default: false
  },
  /** Índice del asiento (0-5) para posicionar la ficha hacia el centro */
  seatIndex: {
    type: Number,
    default: 0
  }
});

const avatarColor = computed(() => {
  const colors = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'];
  return colors[props.jugador.id % colors.length];
});

const initials = computed(() => {
  return props.jugador.nombre
    .split(' ')
    .map(n => n[0])
    .join('')
    .toUpperCase();
});
</script>

<template>
  <div class="player-seat-container">
    <!-- Active Turn Glow -->
    <div v-if="isCurrentTurn" class="turn-glow"></div>

    <!-- Player Card -->
    <div 
      class="player-box"
      :class="{ 'active': isCurrentTurn }"
    >
      <!-- Avatar -->
      <div 
        class="avatar"
        :style="{ backgroundColor: avatarColor }"
      >
        <span v-if="!jugador.avatar">{{ initials }}</span>
        <img v-else :src="jugador.avatar" class="avatar-img" />
      </div>

      <!-- Info -->
      <div class="player-info">
        <p class="player-name">{{ jugador.nombre }}</p>
        <p class="player-balance">${{ jugador.saldo }}</p>
      </div>

      <!-- Dealer Button -->
      <!----<div v-if="jugador.isDealer" class="dealer-btn">
        <span>D</span>
      </div>  -->
      <div v-if="jugador.es_turno" class="dealer-btn">
        <span>T</span>
      </div>

      <!-- Status -->
      <div v-if="jugador.estado" class="status-badge">
        {{ jugador.estado }}
      </div>
    </div>

    <!-- Cards Layout :face-down="true"   para ocultar las cartas    -->
    <div class="player-cards">
      <Card 
        v-for="(carta, idx) in jugador.cartas" 
        :key="idx"
        :valor="carta.valor"
        :palo="carta.palo"
        :face-down="true"   
        size="sm"
        class="hole-card"
        :class="idx === 0 ? 'card-left' : 'card-right'"
      />
    </div>

    <!-- Current Bet — Ficha de poker sobre la mesa -->
    <div
      class="bet-marker"
      :class="`bet-seat-${seatIndex}`"
    >
      <PokerChip
        :amount="jugador.apuesta_actual"
        :is-folded="jugador.isFolded"
        size="sm"
      />
    </div>
  </div>
</template>

<style scoped>
.player-seat-container {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
}

.player-box {
  position: relative;
  z-index: 10;
  width: 120px;
  background-color: rgba(17, 24, 39, 0.95);
  border: 2px solid #374151;
  border-radius: 12px;
  padding: 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
  transition: all 0.3s ease;
}

@media (max-width: 768px) {
  .player-box { width: 90px; padding: 4px; border-radius: 8px; }
}

@media (max-width: 480px) {
  .player-box { width: 70px; padding: 2px; border-width: 1px; }
}

.player-box.active {
  border-color: #f59e0b;
  transform: scale(1.05);
}

.turn-glow {
  position: absolute;
  inset: -16px;
  background-color: rgba(245, 158, 11, 0.15);
  border-radius: 50%;
  filter: blur(20px);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { transform: scale(1); opacity: 0.5; }
  50% { transform: scale(1.1); opacity: 0.8; }
  100% { transform: scale(1); opacity: 0.5; }
}

.avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: bold;
  font-size: 16px;
  margin-bottom: 4px;
  border: 2px solid #4b5563;
  overflow: hidden;
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
}

@media (max-width: 768px) {
  .avatar { width: 32px; height: 32px; font-size: 12px; }
}

@media (max-width: 480px) {
  .avatar { width: 24px; height: 24px; font-size: 10px; border-width: 1px; }
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.player-info {
  text-align: center;
  width: 100%;
}

.player-name {
  color: white;
  font-size: 11px;
  font-weight: bold;
  margin: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

@media (max-width: 480px) {
  .player-name { font-size: 9px; }
}

.player-balance {
  color: #34d399;
  font-size: 10px;
  font-family: monospace;
  margin: 0;
}

@media (max-width: 480px) {
  .player-balance { font-size: 8px; }
}

.dealer-btn {
  position: absolute;
  top: -8px;
  right: -8px;
  width: 24px;
  height: 24px;
  background-color: white;
  border-radius: 50%;
  border: 1px solid #d1d5db;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
  z-index: 20;
}

@media (max-width: 768px) {
  .dealer-btn { width: 18px; height: 18px; top: -6px; right: -6px; }
  .dealer-btn span { font-size: 8px; }
}

.dealer-btn span {
  font-size: 10px;
  font-weight: 900;
  color: #1f2937;
}

.status-badge {
  margin-top: 4px;
  padding: 2px 6px;
  background-color: #1f2937;
  border-radius: 4px;
  font-size: 8px;
  font-weight: 800;
  color: #9ca3af;
  text-transform: uppercase;
}

@media (max-width: 480px) {
  .status-badge { font-size: 6px; padding: 1px 4px; }
}

.player-cards {
  display: flex;
  margin-top: 8px;
  transition: transform 0.3s ease;
}

@media (max-width: 768px) {
  .player-cards { margin-top: 4px; transform: scale(0.8); }
}

@media (max-width: 480px) {
  .player-cards { margin-top: 2px; transform: scale(0.6); }
}

.player-seat-container:hover .player-cards {
  transform: scale(1.1);
}

@media (max-width: 768px) {
  .player-seat-container:hover .player-cards { transform: scale(0.9); }
}

.hole-card {
  margin: 0 -8px;
}

.card-left { transform: rotate(-5deg); }
.card-right { transform: rotate(5deg); }

/* ── Bet marker: posición relativa al asiento ── */
.bet-marker {
  position: absolute;
  z-index: 15;
  transition: all 0.3s ease;
}

/* Seat 0: bottom center → ficha arriba */
.bet-seat-0 { top: -46px; left: 50%; transform: translateX(-50%); }
/* Seat 1: left-bottom → ficha arriba-derecha */
.bet-seat-1 { top: -16px; right: -40px; }
/* Seat 2: left-top → ficha abajo-derecha */
.bet-seat-2 { bottom: -16px; right: -40px; }
/* Seat 3: top center → ficha abajo */
.bet-seat-3 { bottom: -46px; left: 50%; transform: translateX(-50%); }
/* Seat 4: right-top → ficha abajo-izquierda */
.bet-seat-4 { bottom: -16px; left: -40px; }
/* Seat 5: right-bottom → ficha arriba-izquierda */
.bet-seat-5 { top: -16px; left: -40px; }

@media (max-width: 768px) {
  .bet-seat-0 { top: -36px; }
  .bet-seat-1 { right: -30px; top: -12px; }
  .bet-seat-2 { right: -30px; bottom: -12px; }
  .bet-seat-3 { bottom: -36px; }
  .bet-seat-4 { left: -30px; bottom: -12px; }
  .bet-seat-5 { left: -30px; top: -12px; }
}

@media (max-width: 480px) {
  .bet-seat-0 { top: -28px; }
  .bet-seat-1 { right: -22px; top: -8px; }
  .bet-seat-2 { right: -22px; bottom: -8px; }
  .bet-seat-3 { bottom: -28px; }
  .bet-seat-4 { left: -22px; bottom: -8px; }
  .bet-seat-5 { left: -22px; top: -8px; }
}
</style>
