<script setup>
import { computed } from 'vue';

const props = defineProps({
  valor: {
    type: String,
    required: true
  },
  palo: {
    type: String,
    required: true
  },
  faceDown: {
    type: Boolean,
    default: false
  },
  size: {
    type: String,
    default: 'md' // sm, md, lg
  }
});

const suitSymbols = {
  'spades': '♠',
  'hearts': '♥',
  'diamonds': '♦',
  'clubs': '♣',
  'picas': '♠',
  'corazones': '♥',
  'diamantes': '♦',
  'treboles': '♣'
};

const isRedSuit = computed(() => {
  const redSuits = ['hearts', 'diamonds', 'corazones', 'diamantes'];
  return redSuits.includes(props.palo.toLowerCase());
});

const symbol = computed(() => suitSymbols[props.palo.toLowerCase()] || props.palo);
</script>

<template>
  <div 
    class="poker-card"
    :class="[size, { 'face-down': faceDown }]"
  >
    <!-- Card Face -->
    <div v-if="!faceDown" class="card-inner card-front">
      <div class="card-corner top-left" :class="{ 'red': isRedSuit }">
        <span class="rank">{{ valor }}</span>
        <span class="suit-mini">{{ symbol }}</span>
      </div>
      
      <div class="card-center" :class="{ 'red': isRedSuit }">
        {{ symbol }}
      </div>
      
      <!-----<div class="card-corner bottom-right" :class="{ 'red': isRedSuit }">
        <span class="rank">{{ valor }}</span>
        <span class="suit-mini">{{ symbol }}</span>
      </div> -->
    </div>

    <!-- Card Back -->
    <div v-else class="card-inner card-back">
      <div class="pattern"></div>
    </div>
  </div>
</template>

<style scoped>
.poker-card {
  position: relative;
  border-radius: 8px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
  transition: transform 0.3s ease;
  cursor: pointer;
  background-color: white;
  user-select: none;
}

.poker-card:hover {
  transform: translateY(-8px);
}

.poker-card.sm { width: 40px; height: 56px; font-size: 10px; }
.poker-card.md { width: 56px; height: 80px; font-size: 14px; }
.poker-card.lg { width: 80px; height: 112px; font-size: 20px; }

.card-inner {
  width: 100%;
  height: 100%;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  padding: 4px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.card-back {
  background-color: #3730a3;
  border: 2px solid white;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 4px;
}

.pattern {
  width: 85%;
  height: 85%;
  border: 1px solid #818cf8;
  border-radius: 4px;
  background-image: radial-gradient(circle, #fff 1px, transparent 1px);
  background-size: 8px 8px;
  opacity: 0.2;
}

.card-corner {
  display: flex;
  flex-direction: column;
  line-height: 1;
  font-weight: bold;
}

.bottom-right {
  align-items: flex-end;
  transform: rotate(180deg);
}

.card-center {
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.8em;
}

.red { color: #dc2626; }
.black { color: #111827; }

.suit-mini { margin-top: 1px; }
</style>
