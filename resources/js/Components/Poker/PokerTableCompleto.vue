<script setup>
import { computed } from 'vue';
import PlayerSeat from './PlayerSeatDt.vue';
import EmptySeat from './EmptySeat.vue';
import Card from './Card.vue';
import ChipStack from './ChipStack.vue';
import { formatearMoneda } from '@/Pages/Utils/formatNumber';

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

/**
 * Lógica de Posicionamiento Oval Matemático
 * Calcula las coordenadas (x, y) para cada asiento basándose en el total de jugadores.
 */
const asientosConEstilo = computed(() => {
  const n = props.maxJugadores;
  
  // 1. Crear un array limpio: Si una posición tiene un jugador, ignoramos la versión vacía
  const asientosUnicos = [];
  
  for (let i = 1; i <= n; i++) {
    // Buscamos si hay un jugador en esta posición
    const asientoConJugador = props.asientos.find(s => Number(s.posicion) === i && s.jugador && s.jugador.id);
    
    if (asientoConJugador) {
      asientosUnicos.push(asientoConJugador);
    } else {
      // Si no hay jugador, buscamos el objeto de asiento vacío para esa posición
      const asientoVacio = props.asientos.find(s => Number(s.posicion) === i);
      if (asientoVacio) {
        asientosUnicos.push({ ...asientoVacio, jugador: null });
      }
    }
  }

  // 2. Aplicar estilos sobre el array ya limpio
  return asientosUnicos.map((seat, index) => {
    // Usamos el index del bucle para mantener el orden circular exacto
    const angle = ((index / n) * 2 * Math.PI) + (Math.PI / 2);
    const rx = 42; 
    const ry = 40;
    const x = 50 + rx * Math.cos(angle);
    const y = 50 + ry * Math.sin(angle);

    return {
      ...seat,
      estilo: {
        left: `${x}%`,
        top: `${y}%`,
        transform: 'translate(-50%, -50%)',
        position: 'absolute'
      }
    };
  });
});

console.log('asientos',props.asientos);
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
        <div v-if="pot >= 0" class="pot-container">
          <ChipStack :amount="pot" color="#10b981" size="md" />
          <span class="pot-label">Pot: $ {{ formatearMoneda(pot) }}</span>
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
          :key="'pos-' + seat.posicion"
          class="seat-position"
          :style="seat.estilo"
        >
          <PlayerSeat 
            v-if="seat.jugador && seat.jugador.id"
            :jugador="seat.jugador" 
            :is-current-turn="activePlayerId === seat.jugador.id"
            :seat-index="seat.posicion"
            :show-cards="true"
            :posicion="seat.posicion"
          />
          <EmptySeat
            v-else 
            :posicion="seat.posicion" 
            :con_jugador="seat.jugador? true:false" 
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
