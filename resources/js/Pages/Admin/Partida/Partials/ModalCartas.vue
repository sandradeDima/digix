<template>
  <DialogModalB :show="show" maxWidth="2xl" @close="$emit('close')">
    <template #title>
      <h3 class="font-extrabold text-gray-900 text-center m-0 w-full uppercase">Cartas de la Partida</h3>
    </template>
    
    <template #content>
      <section class="board-section mb-4">
        <h4 class="font-bold text-gray-800 mb-3 text-center text-sm tracking-widest text-gray-500">CARTAS COMUNITARIAS</h4>
        <div class="cartas-comunitarias gap-2">
          <Card 
            v-for="(carta, idx) in cartasComunitarias" 
            :key="'comm-'+idx"
            :valor="carta.valor"
            :palo="carta.palo"
            size="md"
          />
        </div>
      </section>

      <hr class="my-2 border-gray-200" />

      <section class="players-showdown">
        <h4 class="font-bold text-gray-800 mb-3 text-center text-sm tracking-widest text-gray-500">JUGADORES</h4>
        <div class="showdown-list">
          <div 
            v-for="jugador in jugadoresFinales" 
            :key="jugador.id" 
            class="showdown-row"
          >
            
            <div class="player-cards flex-grow justify-start pl-4">
              <Card 
                v-for="(c, i) in jugador.cartas_privadas" 
                :key="i"
                :valor="c.valor"
                :palo="c.palo"
                size="md" 
              />
            </div>
            <div class="player-info-footer pt-2">
              <span class="font-bold text-gray-900 text-lg">{{ jugador.username || jugador.name }}</span>
            </div>

          </div>
        </div>
      </section>
    </template>

    <template #footer>
      <ButtonGeneral @click="$emit('close')">Cerrar</ButtonGeneral>
    </template>
  </DialogModalB>
</template>

<script setup>
import DialogModalB from '@/Components/DialogModalB.vue';
import Card from '@/Components/Poker/Card.vue';
import ButtonGeneral from '@/Components/ButtonGeneral.vue';

const props = defineProps({
  show: {
    type: Boolean,
    default: false,
  },
  cartasComunitarias: {
    type: Array,
    default: () => []
  },
  jugadoresFinales: {
    type: Array,
    default: () => []
  },

});

const emit = defineEmits(['close']);

</script>

<style scoped>
/* --- Estilos de la lista de jugadores --- */
.showdown-list {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 1.5rem; /* Espacio entre tarjetas */
  padding-bottom: 1rem;
}

.showdown-row {
 display: flex;
  flex-direction: column;
  align-items: center;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 12px;
  width: 140px; /* Ancho fijo para que se vea como tarjeta */
  transition: transform 0.2s ease;
}

.showdown-row.is-winner {
  border-color: #10b981;
  background-color: #ecfdf5;
  box-shadow: 0 0 15px rgba(16, 185, 129, 0.3);
}

.player-meta {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 180px;
}

.action-avatar-lg {
  width: 45px;
  height: 45px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #e5e7eb;
}

.showdown-row.is-winner .action-avatar-lg {
  border-color: #10b981;
}

.winner-badge {
  font-size: 0.75rem;
  font-weight: 900;
  color: #059669;
  background-color: #d1fae5;
  padding: 2px 8px;
  border-radius: 4px;
  display: inline-block;
  margin-top: 2px;
}

.player-cards {
  display: flex;
  gap: 5px;
  flex-grow: 1;
}

.hand-ranking {
  font-weight: 600;
  color: #4b5563;
  min-width: 150px;
  text-align: right;
}

.showdown-row.is-winner .hand-ranking {
  color: #065f46;
}
.cartas-comunitarias{
    display: flex;
    justify-content: center;
    gap: 10px;
}

@media (max-width: 768px) {
  .showdown-row {
    flex-wrap: wrap;
  }
  .player-meta {
    min-width: 100%;
    order: 1;
  }
  .player-cards {
    order: 2;
    flex-grow: 0;
  }
  .hand-ranking {
    order: 3;
    text-align: left;
  }
}
</style>