<script setup>
import Card from './Card.vue';
import PokerChip from './PokerChip.vue';
import { computed, ref, watch } from 'vue';

const props = defineProps({
  jugador: {
    type: Object,
    required: true
  },
  isCurrentTurn: {
    type: Boolean,
    default: false
  },
  betStyle: {
    type: Object,
    default: () => ({})
  },
  showCards: {
    type: Boolean,
    default: false
  },
  isWinner: {
    type: Boolean,
    default: false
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

// ─── Lógica de Acción y Animación ───
const showActionAnim = ref(false);
const actionBadgeClass = computed(() => {
  const action = props.jugador.accion_jugador?.toLowerCase();
  switch (action) {
    case 'call': return 'bg-blue-600 text-white border-blue-400';
    case 'raise': return 'bg-red-600 text-white border-red-400';
    case 'check': return 'bg-yellow-500 text-black border-yellow-300';
    case 'fold': return 'bg-gray-500 text-white border-gray-400';
    default: return 'bg-slate-700 text-slate-300 border-slate-600';
  }
});

const isWaiting = computed(() => {
  return (props.jugador.estado_jugador || '').toLowerCase() === 'sala_espera';
});

watch(() => props.jugador.accion_jugador, (newVal, oldVal) => {
  if (newVal && newVal !== oldVal) {
    showActionAnim.value = true;
    setTimeout(() => {
      showActionAnim.value = false;
    }, 2000);
  }
});
</script>

<template>
  <div class="player-seat-container">
    <!-- Active Turn Glow -->
    <div v-if="isCurrentTurn" class="turn-glow"></div>

    <!-- Player Card -->
    <div 
      class="player-box"
      :class="{ 'active': isCurrentTurn, 'winner': isWinner }"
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
        <p class="player-balance ">${{ jugador.saldo }}</p>
        
        <!-- Apuesta Mano -->
        <div v-if="jugador.apuesta_partida > 0" class="hand-bet-container">
          <span class="hand-bet-label">Apuesta ronda</span>
          <span class="hand-bet-value">${{ jugador.apuesta_partida }}</span>
        </div>
      </div>

      <!-- Turn Marker -->
      <div v-if="jugador.es_turno" class="turn-marker">
        <span>T</span>
      </div>

      <!-- Action Badge -->
      <div 
        v-if="jugador.accion_jugador" 
        class="action-badge-premium"
        :class="[actionBadgeClass, { 'animate-action': showActionAnim }]"
      >
        {{ jugador.accion_jugador }}
      </div>

      <div v-if="isWaiting" class="waiting-badge">
        En espera
      </div>

      <div v-if="isWinner" class="winner-badge">
        WINNER
      </div>
    </div>

    <!-- Cards Layout -->
    <div class="player-cards">
      <Card 
        v-for="(carta, idx) in jugador.cartas" 
        :key="idx"
        :valor="carta.valor"
        :palo="carta.palo"
        :face-down="!showCards"   
        size="sm"
        class="hole-card"
        :class="idx === 0 ? 'card-left' : 'card-right'"
      />
    </div>

    <!-- Current Bet -->
    <div
      v-if="jugador.apuesta_actual > 0"
      class="bet-marker"
      :style="betStyle"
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
  box-shadow: 0 0 20px rgba(245, 158, 11, 0.4);
}

.player-box.winner {
  border-color: #fbbf24;
  box-shadow:
    0 0 24px rgba(251, 191, 36, 0.45),
    inset 0 0 12px rgba(251, 191, 36, 0.2);
}

.player-box.has-action-anim {
  animation: boxGlow 2s ease-out;
}

@keyframes boxGlow {
  0%, 100% { box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); }
  50% { box-shadow: 0 0 30px rgba(59, 130, 246, 0.6); border-color: #60a5fa; }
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
  font-weight: bold;
}

.hand-bet-container {
  margin-top: 2px;
  display: flex;
  flex-direction: column;
  line-height: 1;
}

.hand-bet-label {
  font-size: 7px;
  text-transform: uppercase;
  color: #9ca3af;
  letter-spacing: 0.05em;
}

.hand-bet-value {
  font-size: 9px;
  color: #fbbf24; /* Dorado casino */
  font-weight: 800;
}

@media (max-width: 480px) {
  .player-balance { font-size: 8px; }
  .hand-bet-label { font-size: 6px; }
  .hand-bet-value { font-size: 7px; }
}

.turn-marker {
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
  .turn-marker { width: 18px; height: 18px; top: -6px; right: -6px; }
  .turn-marker span { font-size: 8px; }
}

.turn-marker span {
  font-size: 10px;
  font-weight: 900;
  color: #1f2937;
}

.action-badge-premium {
  position: absolute;
  bottom: -12px;
  padding: 2px 10px;
  border-radius: 999px;
  font-size: 9px;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  border: 1.5px solid;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
  z-index: 30;
  white-space: nowrap;
}

.waiting-badge {
  position: absolute;
  top: -10px;
  left: 50%;
  transform: translateX(-50%);
  padding: 2px 10px;
  border-radius: 999px;
  font-size: 9px;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #065f46;
  background-color: #34d399;
  border: 1px solid #10b981;
  z-index: 31;
  white-space: nowrap;
}

.winner-badge {
  position: absolute;
  top: -11px;
  right: -10px;
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid rgba(253, 224, 71, 0.75);
  background: linear-gradient(135deg, #f59e0b, #facc15);
  color: #111827;
  font-size: 8px;
  letter-spacing: 0.08em;
  font-weight: 900;
  text-transform: uppercase;
  z-index: 32;
}

.animate-action {
  animation: actionBounce 0.5s cubic-bezier(0.36, 0, 0.66, -0.56) alternate 4;
}

@keyframes actionBounce {
  0% { transform: translateY(0); }
  100% { transform: translateY(-5px); scale: 1.1; }
}

@media (max-width: 480px) {
  .action-badge-premium { font-size: 7px; padding: 1px 6px; bottom: -8px; }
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
  left: 50%;
  top: 50%;
  transform: translate(-50%, -50%) translate(var(--bet-offset-x, 0px), var(--bet-offset-y, -64px));
  z-index: 15;
  transition: all 0.3s ease;
}
</style>
