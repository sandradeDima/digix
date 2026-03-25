<script setup>
/**
 * Componente EmptySeat
 * Representa un espacio disponible en la mesa con un diseño sutil y premium.
 */
defineProps({
  posicion: Number,
  con_jugador: Boolean
});
</script>

<template>
  <div class="empty-seat-container ">
    <div class="seat-outline ">
      <div class="plus-icon">
        <i class="fas fa-plus"></i>
      </div>
      <span class="text-white text-small" style="font-size: 12px;">{{ posicion }}</span>
      <span class="label">{{ con_jugador?'OCUPADO':'VACÍO' }}</span>
    </div>
  </div>
</template>

<style scoped>
.empty-seat-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  opacity: 0.4;
  transition: all 0.3s ease;
  cursor: pointer;
  z-index: 2;
}

.empty-seat-container:hover {
  opacity: 0.8;
  transform: scale(1.05);
}

.seat-outline {
  width: 100px;
  height: 70px;
  border: 2px dashed rgba(255, 255, 255, 0.2);
  border-radius: 12px;
  background-color: rgba(0, 0, 0, 0.2);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 1px;
}

.plus-icon {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  color: rgba(255, 255, 255, 0.4);
  font-size: 10px;
}

.label {
  font-size: 9px;
  font-weight: 900;
  color: rgba(255, 255, 255, 0.3);
  letter-spacing: 0.1em;
}

@media (max-width: 768px) {
  .seat-outline { width: 70px; height: 45px; }
  .label { font-size: 7px; }
}

@media (max-width: 480px) {
  .seat-outline { width: 50px; height: 35px; border-width: 1px; }
  .plus-icon { width: 14px; height: 14px; font-size: 6px; }
}
</style>
