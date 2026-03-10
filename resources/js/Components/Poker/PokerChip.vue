<script setup>
import { computed } from 'vue';

const props = defineProps({
  /** Monto de la apuesta a mostrar en la ficha */
  amount: {
    type: Number,
    required: true
  },
  /** Si el jugador está en Folded, la ficha se muestra en gris */
  isFolded: {
    type: Boolean,
    default: false
  },
  /** Tamaño visual: 'sm' | 'md' | 'lg' */
  size: {
    type: String,
    default: 'md',
    validator: (v) => ['sm', 'md', 'lg'].includes(v)
  }
});

// ─── Formato inteligente del monto ───
const formattedAmount = computed(() => {
  if (props.amount >= 10000) return `$${(props.amount / 1000).toFixed(0)}k`;
  if (props.amount >= 1000) return `$${(props.amount / 1000).toFixed(1)}k`;
  return `$${props.amount}`;
});

// ─── Visibilidad: no renderizar si no hay apuesta ───
const isVisible = computed(() => props.amount > 0);
</script>

<template>
  <Transition name="chip-enter">
    <div
      v-if="isVisible"
      class="poker-chip"
      :class="[size, { 'is-folded': isFolded }]"
    >
      <!-- Sombra proyectada -->
      <div class="chip-shadow-layer"></div>

      <!-- Cuerpo principal de la ficha -->
      <div class="chip-body">
        <!-- Borde exterior con segmentos decorativos (estilo casino) -->
        <div class="chip-edge">
          <span class="edge-notch" v-for="n in 8" :key="n"></span>
        </div>

        <!-- Anillo intermedio -->
        <div class="chip-ring"></div>

        <!-- Centro con el valor -->
        <div class="chip-center">
          <span class="chip-value">{{ formattedAmount }}</span>
        </div>
      </div>

      <!-- Destello sutil -->
      <div class="chip-shine"></div>
    </div>
  </Transition>
</template>

<style scoped>
/* ═══════════════════════════════════════════════
   POKER CHIP — Diseño realista de ficha de casino
   ═══════════════════════════════════════════════ */

/* ── Animación de entrada ── */
.chip-enter-enter-active {
  animation: chipPopIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}
.chip-enter-leave-active {
  animation: chipPopOut 0.25s ease-in forwards;
}

@keyframes chipPopIn {
  0% {
    opacity: 0;
    transform: scale(0.3) translateY(10px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

@keyframes chipPopOut {
  0% {
    opacity: 1;
    transform: scale(1);
  }
  100% {
    opacity: 0;
    transform: scale(0.5) translateY(8px);
  }
}

/* ── Contenedor principal ── */
.poker-chip {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

/* ── Tamaños ── */
.poker-chip.sm { width: 40px; height: 40px; }
.poker-chip.md { width: 52px; height: 52px; }
.poker-chip.lg { width: 68px; height: 68px; }

/* ── Estado Folded ── */
.poker-chip.is-folded {
  opacity: 0.45;
  filter: saturate(0.1);
}

/* ── Sombra de la ficha ── */
.chip-shadow-layer {
  position: absolute;
  inset: 2px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.45);
  filter: blur(4px);
  transform: translateY(3px);
  z-index: 0;
}

/* ── Cuerpo de la ficha ── */
.chip-body {
  position: relative;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: linear-gradient(145deg, #dc2626, #991b1b);
  box-shadow:
    inset 0 2px 4px rgba(255, 255, 255, 0.25),
    inset 0 -2px 4px rgba(0, 0, 0, 0.3),
    0 1px 3px rgba(0, 0, 0, 0.4);
  z-index: 1;
  overflow: hidden;
}

/* ── Borde con segmentos estilo casino ── */
.chip-edge {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  border: 3px solid rgba(255, 255, 255, 0.15);
}

.edge-notch {
  position: absolute;
  width: 8px;
  height: 4px;
  background: rgba(255, 255, 255, 0.6);
  border-radius: 2px;
  left: 50%;
  top: 0;
  transform-origin: center calc(var(--chip-radius));
}

/* Posicionar las 8 muescas alrededor del borde */
.sm .edge-notch { width: 6px; height: 3px; }
.lg .edge-notch { width: 10px; height: 5px; }

.edge-notch:nth-child(1) { --chip-radius: 20px; transform: translateX(-50%) rotate(0deg) translateY(1px); }
.edge-notch:nth-child(2) { --chip-radius: 20px; transform: translateX(-50%) rotate(45deg);  top: 3px; left: 82%; }
.edge-notch:nth-child(3) { --chip-radius: 20px; transform: translateX(-50%) rotate(90deg);  top: 48%; left: 97%; }
.edge-notch:nth-child(4) { --chip-radius: 20px; transform: translateX(-50%) rotate(135deg); top: 88%; left: 82%; }
.edge-notch:nth-child(5) { --chip-radius: 20px; transform: translateX(-50%) rotate(180deg); top: 96%; left: 50%; }
.edge-notch:nth-child(6) { --chip-radius: 20px; transform: translateX(-50%) rotate(225deg); top: 88%; left: 14%; }
.edge-notch:nth-child(7) { --chip-radius: 20px; transform: translateX(-50%) rotate(270deg); top: 48%; left: -1%; }
.edge-notch:nth-child(8) { --chip-radius: 20px; transform: translateX(-50%) rotate(315deg); top: 3%; left: 14%; }

/* ── Anillo intermedio ── */
.chip-ring {
  position: absolute;
  inset: 18%;
  border-radius: 50%;
  border: 2px dashed rgba(255, 215, 0, 0.5);
  pointer-events: none;
}

/* ── Centro de la ficha ── */
.chip-center {
  position: absolute;
  inset: 22%;
  border-radius: 50%;
  background: linear-gradient(145deg, #fbbf24, #d97706);
  border: 1px solid rgba(255, 255, 255, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    inset 0 1px 2px rgba(255, 255, 255, 0.4),
    inset 0 -1px 2px rgba(0, 0, 0, 0.2);
}

/* ── Valor de la apuesta ── */
.chip-value {
  font-weight: 900;
  color: #1c1917;
  text-shadow: 0 1px 0 rgba(255, 255, 255, 0.3);
  line-height: 1;
  letter-spacing: -0.02em;
  user-select: none;
}

.sm .chip-value { font-size: 8px; }
.md .chip-value { font-size: 10px; }
.lg .chip-value { font-size: 14px; }

/* ── Destello sutil (brillo superior) ── */
.chip-shine {
  position: absolute;
  top: 4%;
  left: 20%;
  width: 30%;
  height: 20%;
  background: linear-gradient(
    180deg,
    rgba(255, 255, 255, 0.35) 0%,
    rgba(255, 255, 255, 0) 100%
  );
  border-radius: 50%;
  z-index: 2;
  pointer-events: none;
}

/* ═══════════════════════════════════════════════
   RESPONSIVE
   ═══════════════════════════════════════════════ */
@media (max-width: 768px) {
  .poker-chip.sm { width: 32px; height: 32px; }
  .poker-chip.md { width: 40px; height: 40px; }
  .poker-chip.lg { width: 52px; height: 52px; }

  .sm .chip-value { font-size: 7px; }
  .md .chip-value { font-size: 8px; }
  .lg .chip-value { font-size: 11px; }

  .chip-edge { border-width: 2px; }
  .edge-notch { width: 5px; height: 2px; }
}

@media (max-width: 480px) {
  .poker-chip.sm { width: 26px; height: 26px; }
  .poker-chip.md { width: 34px; height: 34px; }
  .poker-chip.lg { width: 44px; height: 44px; }

  .sm .chip-value { font-size: 6px; }
  .md .chip-value { font-size: 7px; }
  .lg .chip-value { font-size: 10px; }

  .chip-edge { border-width: 1.5px; }
  .edge-notch { width: 4px; height: 2px; }
  .chip-ring { border-width: 1px; }
}
</style>
