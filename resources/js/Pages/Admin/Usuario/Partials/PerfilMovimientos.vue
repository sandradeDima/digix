<script setup>
defineProps({
  jugador: {
    type: Object,
    default: null,
  },
});
</script>

<template>
  <div class="p-4">
    <div class="bg-white rounded-xl border border-gray-200">
      <div class="p-4 border-b bg-gray-50">
        <h4 class="font-bold text-gray-700 uppercase text-xs tracking-wider">
          Últimos Movimientos Financieros
        </h4>
      </div>
      <div class="p-12 text-center">
        <p class="text-gray-400 italic">No hay movimientos registrados recientemente.</p>
      </div>
    </div>
  </div>
</template>
