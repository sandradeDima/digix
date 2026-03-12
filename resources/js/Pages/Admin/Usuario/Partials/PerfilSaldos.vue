<script setup>
defineProps({
  saldosData: {
    type: Object,
    default: () => ({ saldo_sum_saldo: 0, transacciones: [] }),
  },
  loading: {
    type: Boolean,
    default: false,
  },
});
</script>

<template>
  <div class="p-4 space-y-6">
    <!-- Indicador de Carga -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>

    <template v-else>
      <!-- Cards de Resumen -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- Card Saldo Principal -->
        <div
          class="bg-gradient-to-br from-blue-600 to-blue-800 p-6 rounded-2xl shadow-lg transform hover:scale-105 transition-all duration-300"
        >
          <div class="flex justify-between items-start mb-4">
            <div>
              <span class="text-blue-100 text-xs font-bold uppercase tracking-wider">
                Saldo Total Acumulado
              </span>
              <div class="text-3xl font-bold text-white mt-1 border-b border-blue-400 pb-2">
                $
                {{
                  parseFloat(saldosData.saldo_sum_saldo || 0).toLocaleString("en-US", {
                    minimumFractionDigits: 2,
                  })
                }}
              </div>
            </div>
            <div class="bg-white/20 p-2 rounded-lg">
              <i class="fas fa-wallet text-white text-xl"></i>
            </div>
          </div>
          <p class="text-blue-100 text-xs italic">
            Actualizado automáticamente en cada movimiento.
          </p>
        </div>

        <!-- Card Último Movimiento -->
        <div
          class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between"
        >
          <div>
            <span class="text-gray-400 text-xs font-bold uppercase tracking-wider">
              Último Movimiento
            </span>
            <div
              v-if="saldosData.transacciones && saldosData.transacciones.length > 0"
              class="mt-2 text-xl font-bold"
              :class="
                saldosData.transacciones[0].tipo === 'ingreso'
                  ? 'text-green-600'
                  : 'text-red-600'
              "
            >
              {{ saldosData.transacciones[0].tipo === "ingreso" ? "+" : "-" }} $
              {{ parseFloat(saldosData.transacciones[0].monto).toLocaleString() }}
            </div>
            <div v-else class="mt-2 text-xl font-bold text-gray-300">N/A</div>
          </div>
          <div class="text-xs text-gray-500 mt-2">
            {{
              saldosData.transacciones && saldosData.transacciones.length > 0
                ? saldosData.transacciones[0].fecha_transaccion
                : "Sin registros"
            }}
          </div>
        </div>

        <!-- Card Cantidad Movimientos -->
        <div
          class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex flex-col justify-between"
        >
          <div>
            <span class="text-gray-400 text-xs font-bold uppercase tracking-wider">
              Total Movimientos
            </span>
            <div class="mt-2 text-3xl font-bold text-gray-800">
              {{ saldosData.transacciones ? saldosData.transacciones.length : 0 }}
            </div>
          </div>
          <div class="text-xs text-gray-400 mt-2">Registrados en el historial</div>
        </div>
      </div>

      <!-- Tabla de Transacciones -->
      <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b bg-gray-50 flex justify-between items-center">
          <h4 class="font-bold text-gray-700 text-sm uppercase tracking-wider">
            Historial de Transacciones
          </h4>
          <span class="bg-blue-100 text-blue-700 text-xs px-3 py-1 rounded-full font-semibold">
            Recientes
          </span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-gray-100">
                <th class="px-6 py-3 text-xs font-bold text-gray-600 uppercase">Monto</th>
                <th class="px-6 py-3 text-xs font-bold text-gray-600 uppercase">Tipo</th>
                <th class="px-6 py-3 text-xs font-bold text-gray-600 uppercase">Fecha</th>
                <th class="px-6 py-3 text-xs font-bold text-gray-600 uppercase">Estado</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr
                v-for="t in saldosData.transacciones"
                :key="t.id"
                class="hover:bg-blue-50 transition-colors duration-150"
              >
                <td class="px-6 py-4">
                  <span
                    class="font-bold"
                    :class="t.tipo === 'ingreso' ? 'text-green-600' : 'text-red-600'"
                  >
                    {{ t.tipo === "ingreso" ? "+" : "-" }} $
                    {{
                      parseFloat(t.monto).toLocaleString("en-US", {
                        minimumFractionDigits: 2,
                      })
                    }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span
                    class="px-2 py-1 rounded text-[10px] font-bold uppercase"
                    :class="
                      t.tipo === 'ingreso'
                        ? 'bg-green-100 text-green-700'
                        : 'bg-red-100 text-red-700'
                    "
                  >
                    {{ t.tipo }}
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ t.fecha_transaccion }}</td>
                <td class="px-6 py-4">
                  <span class="text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded-full font-medium">
                    Completado
                  </span>
                </td>
              </tr>
              <tr
                v-if="!saldosData.transacciones || saldosData.transacciones.length === 0"
              >
                <td
                  colspan="4"
                  class="px-6 py-12 text-center text-gray-400 italic bg-gray-50"
                >
                  No hay transacciones registradas para este jugador.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>
