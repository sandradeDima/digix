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

const formatearMonto = (monto) => {
  return new Intl.NumberFormat("es-BO", {
    style: "currency",
    currency: "BOB",
  }).format(monto);
};
</script>

<template>
  <div class="px-4 sm:px-6 lg:px-8 py-6">

    <div class="max-w-4xl mx-auto">

      <!-- tarjeta saldo -->
      <div
        class="bg-gradient-to-r from-indigo-500 to-indigo-600 text-gray rounded-xl shadow-lg p-6"
      >
        <div class="flex items-center justify-between">

          <!-- info -->
          <div>
            <p class="text-sm opacity-80">Saldo Actual</p>

            <p  class="text-3xl md:text-4xl font-bold mt-1">
              {{ formatearMonto(saldosData.saldo_sum_saldo) }}
            </p>

       
          </div>

          <!-- icono -->
          <div
            class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center text-2xl"
          >
            💰
          </div>

        </div>
      </div>

    </div>

  </div>
</template>