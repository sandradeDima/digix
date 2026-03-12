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
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
      <div class="p-6 text-center py-12">
        <div
          class="inline-flex items-center justify-center w-16 h-16 bg-blue-50 text-blue-500 rounded-full mb-4"
        >
          <i class="fas fa-gamepad text-2xl"></i>
        </div>
        <h4 class="text-xl font-semibold text-gray-800">Historial de Partidas</h4>
        <p class="text-gray-500 mt-2">
          Próximamente se mostrarán aquí los detalles de las últimas mesas donde ha jugado.
        </p>

        <!-- Placeholder para Tabla -->
        <div class="mt-8 border-t pt-8">
          <div class="animate-pulse space-y-4">
            <div class="h-4 bg-gray-100 rounded w-3/4 mx-auto"></div>
            <div class="h-4 bg-gray-100 rounded w-full mx-auto"></div>
            <div class="h-4 bg-gray-100 rounded w-5/6 mx-auto"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
