<script setup>
defineProps({
  partidas: {
    type: Object,
    default: () => ({}),
  },
});
</script>

<template>
  <div class="px-4 sm:px-6 lg:px-8 py-6">

    <div class="max-w-6xl mx-auto">

      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

        <!-- header -->
        <div class="flex items-center justify-between px-6 py-4 border-b bg-gray-50">
          <h4 class="text-xs font-bold tracking-wider text-gray-600 uppercase">
            Historial de Partidas
          </h4>

          <span
            v-if="partidas?.data?.length"
            class="text-xs bg-gray-200 px-2 py-1 rounded-full"
          >
            {{ partidas.total }} partidas
          </span>
        </div>

        <!-- lista -->
        <div v-if="partidas?.data?.length" class="divide-y">

          <div
            v-for="item in partidas.data"
            :key="item.partida.id"
            class="p-5 hover:bg-gray-50 transition"
          >

            <!-- layout responsive -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

              <!-- info principal -->
              <div class="flex items-center gap-4">

                <!-- icono -->
                <div class="w-11 h-11 bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center">
                  🎲
                </div>

                <!-- datos -->
                <div>
                  <p class="font-semibold text-gray-800">
                    Partida #{{ item.partida.id }}
                  </p>

                  <div class="flex flex-wrap gap-x-4 text-sm text-gray-500 mt-1">
                    <span>Mesa: {{ item.mesa?.mesa_id }}</span>
                    <span>Ronda: {{ item.partida.ronda_actual }}</span>
                    <span>Jugadores: {{ item.partida.jugadores.length }}</span>
                  </div>
                </div>

              </div>

              <!-- estado -->
              <div class="flex items-center gap-4">

                <span
                  class="text-xs font-semibold px-3 py-1 rounded-full"
                  :class="
                    item.partida.estado_partida === 'activa'
                      ? 'bg-green-100 text-green-700'
                      : 'bg-gray-100 text-gray-600'
                  "
                >
                  {{ item.partida.estado_partida }}
                </span>

                <!-- botón futuro -->
                <button
                  class="text-sm text-indigo-600 hover:text-indigo-800 font-medium"
                >
                  Ver detalle
                </button>

              </div>

            </div>

          </div>

        </div>

        <!-- vacío -->
        <div v-else class="text-center py-16 text-gray-400">
          <div class="text-4xl mb-4">🎲</div>
          No hay partidas registradas todavía
        </div>

        <!-- paginación -->
        <div
          v-if="partidas?.last_page > 1"
          class="flex justify-between items-center px-6 py-4 border-t bg-gray-50 text-sm"
        >

          <span class="text-gray-500">
            Página {{ partidas.current_page }} de {{ partidas.last_page }}
          </span>

          <div class="flex gap-2">

            <button
              class="px-3 py-1 border rounded hover:bg-gray-100"
              :disabled="partidas.current_page === 1"
            >
              Anterior
            </button>

            <button
              class="px-3 py-1 border rounded hover:bg-gray-100"
              :disabled="partidas.current_page === partidas.last_page"
            >
              Siguiente
            </button>

          </div>

        </div>

      </div>

    </div>

  </div>
</template>