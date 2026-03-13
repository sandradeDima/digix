<script setup>
defineProps({
  movimientos: {
    type: Array,
    default: () => [],
  },
});

const formatearFecha = (fecha) => {
  if (!fecha) return "";
  return new Date(fecha).toLocaleString("es-BO", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
};

const formatearMonto = (monto) => {
  return new Intl.NumberFormat("es-BO", {
    style: "currency",
    currency: "BOB",
  }).format(monto);
};
</script>

<template>
  <div class="px-4 sm:px-6 lg:px-8 py-6">

    <!-- contenedor centrado -->
    <div class="max-w-5xl mx-auto">

      <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">

        <!-- header -->
        <div class="flex items-center justify-between px-6 py-4 border-b bg-gray-50">
          <h4 class="text-xs font-bold tracking-wider text-gray-600 uppercase">
            Últimos Movimientos Financieros
          </h4>

          <span
            v-if="movimientos?.length"
            class="text-xs bg-gray-200 text-gray-700 px-2 py-1 rounded-full"
          >
            {{ movimientos.length }}
          </span>
        </div>

        <!-- lista -->
        <div v-if="movimientos?.length" class="divide-y">

          <div
            v-for="mov in movimientos"
            :key="mov.id"
            class="grid grid-cols-2 sm:grid-cols-3 items-center px-6 py-4 hover:bg-gray-50 transition"
          >

            <!-- tipo -->
            <div class="flex items-center gap-3">

              <div
                class="w-9 h-9 rounded-full flex items-center justify-center"
                :class="
                  mov.tipo_transaccion === 'ingreso'
                    ? 'bg-green-100 text-green-600'
                    : 'bg-red-100 text-red-600'
                "
              >
                <span v-if="mov.tipo_transaccion === 'ingreso'">↑</span>
                <span v-else>↓</span>
              </div>

              <span class="text-sm font-semibold text-gray-700 capitalize">
                {{ mov.tipo_transaccion }}
              </span>

            </div>

            <!-- fecha -->
            <div class="hidden sm:block text-sm text-gray-500">
              {{ formatearFecha(mov.fecha_transaccion) }}
            </div>

            <!-- monto -->
            <div
              class="text-right font-semibold"
              :class="
                mov.tipo_transaccion === 'ingreso'
                  ? 'text-green-600'
                  : 'text-red-600'
              "
            >
              {{ formatearMonto(mov.monto) }}
            </div>

            <!-- fecha móvil -->
            <div class="sm:hidden col-span-2 text-xs text-gray-400 mt-1">
              {{ formatearFecha(mov.fecha_transaccion) }}
            </div>

          </div>

        </div>

        <!-- vacío -->
        <div v-else class="text-center py-16 text-gray-400 italic">
          No hay movimientos registrados recientemente.
        </div>

      </div>

    </div>

  </div>
</template>