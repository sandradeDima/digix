<script setup>
import { computed } from 'vue';

const props = defineProps({
  amount: {
    type: Number,
    required: true
  },
  color: {
    type: String,
    default: '#3b82f6' // Blue
  },
  size: {
    type: String,
    default: 'sm' // xs, sm, md
  }
});

const formattedAmount = computed(() => {
  if (props.amount >= 1000) return (props.amount / 1000).toFixed(1) + 'k';
  return props.amount;
});
</script>

<template>
  <div class="chip-container" :class="size">
    <div class="chip-stack">
      <!-- Shadow -->
      <div class="chip-shadow"></div>
      
      <!-- Main Chip -->
      <div 
        class="chip-base"
        :style="{ backgroundColor: color }"
      >
        <div class="chip-inner">
          <span class="amount-text">{{ formattedAmount }}</span>
        </div>
      </div>
    </div>
    
    <!-- Glow -->
    <div 
      class="chip-glow"
      :style="{ backgroundColor: color }"
    ></div>
  </div>
</template>

<style scoped>
.chip-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
}

.chip-stack {
  position: relative;
  transition: transform 0.3s ease;
}

.chip-container:hover .chip-stack {
  transform: scale(1.1);
}

.xs .chip-stack { width: 24px; height: 24px; }
.sm .chip-stack { width: 40px; height: 40px; }
.md .chip-stack { width: 56px; height: 56px; }

.chip-base {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 4px dashed rgba(255, 255, 255, 0.4);
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
}

.chip-inner {
  width: 70%;
  height: 70%;
  background-color: white;
  border-radius: 50%;
  border: 2px solid rgba(0, 0, 0, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
}

.amount-text {
  font-size: 0.6em;
  font-weight: 900;
  color: #1f2937;
  line-height: 1;
}

.chip-shadow {
  position: absolute;
  inset: 0;
  background-color: rgba(0, 0, 0, 0.3);
  border-radius: 50%;
  transform: translateY(2px);
}

.chip-glow {
  position: absolute;
  top: -4px;
  right: -4px;
  bottom: -4px;
  left: -4px;
  border-radius: 50%;
  filter: blur(12px);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.chip-container:hover .chip-glow {
  opacity: 0.4;
}
</style>
