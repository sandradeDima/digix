<script setup>
const asientos = [
  {
    id: 1,
    nombre: "Player 1",
    saldo: "$7",
    lado: "left",
    panelPos: { top: "7%", left: "10%" },
    fichasPos: { top: "33%", left: "30%" },
  },
  {
    id: 2,
    nombre: "Player 2",
    saldo: "$34",
    lado: "right",
    panelPos: { top: "7%", right: "10%" },
    fichasPos: { top: "33%", right: "30%" },
  },
  {
    id: 3,
    nombre: "Player 3",
    saldo: "$45",
    lado: "right",
    panelPos: { bottom: "7%", right: "10%" },
    fichasPos: { bottom: "33%", right: "30%" },
  },
  {
    id: 4,
    nombre: "Player 4",
    saldo: "$26",
    lado: "left",
    panelPos: { bottom: "7%", left: "10%" },
    fichasPos: { bottom: "33%", left: "30%" },
  },
];
</script>

<template>
  <div class="mt-4">
    <h2 class="mb-4 text-xl font-semibold text-slate-800">Ganadores</h2>

    <section class="rounded-xl bg-zinc-200/90 p-3 sm:p-5">
      <div class="relative mx-auto min-h-[300px] w-full max-w-[920px] aspect-[16/10]">
        <div
          class="absolute inset-[5%] rounded-[999px] bg-gradient-to-b from-zinc-900 via-zinc-800 to-zinc-950 p-[10px] shadow-[0_16px_35px_rgba(0,0,0,0.5)]"
        >
          <div
            class="relative h-full w-full overflow-hidden rounded-[999px] border border-emerald-300/35 bg-gradient-to-br from-emerald-900 via-emerald-800 to-emerald-900"
          >
            <div class="absolute inset-[12%] rounded-[999px] border border-emerald-300/25"></div>
          </div>
        </div>

        <article
          v-for="asiento in asientos"
          :key="asiento.id"
          class="absolute z-30"
          :style="asiento.panelPos"
        >
          <div class="relative">
            <div
              class="flex h-12 min-w-[120px] items-center rounded-md border border-zinc-700 bg-zinc-900 text-white shadow-md sm:min-w-[136px]"
              :class="[asiento.lado === 'right' ? 'justify-end pr-3' : 'justify-start pl-3']"
            >
              <div :class="[asiento.lado === 'right' ? 'text-right' : 'text-left']" class="leading-none">
                <p class="text-[10px] font-semibold text-zinc-100 sm:text-[11px] text-gray-900">{{ asiento.nombre }}</p>
                <p class="mt-1 text-xl font-black tracking-tight">{{ asiento.saldo }}</p>
              </div>
            </div>

            <div
              class="absolute top-1/2 h-9 w-9 -translate-y-1/2 rounded-full border-2 border-zinc-500 bg-zinc-200 shadow sm:h-10 sm:w-10"
              :class="[asiento.lado === 'right' ? '-left-4' : '-right-4']"
            >
              <div class="relative flex h-full w-full items-center justify-center rounded-full bg-zinc-100">
                <div class="absolute top-[7px] h-3.5 w-3.5 rounded-full border border-zinc-400"></div>
                <div class="absolute bottom-[6px] h-2.5 w-5 rounded-full border border-zinc-400"></div>
              </div>
            </div>
          </div>
        </article>

        <div
          v-for="asiento in asientos"
          :key="`fichas-${asiento.id}`"
          class="absolute z-20 flex items-end gap-1"
          :style="asiento.fichasPos"
        >
          <span class="h-4 w-4 rounded-full border border-zinc-700 bg-zinc-50"></span>
          <span class="h-5 w-5 rounded-full border border-indigo-700 bg-indigo-400"></span>
          <span class="h-6 w-6 rounded-full border border-amber-700 bg-amber-400"></span>
        </div>

        <div class="absolute inset-0 z-10 flex items-center justify-center">
          <div class="rounded-full border border-emerald-200/25 bg-emerald-900/20 px-8 py-3">
            <p class="text-sm font-semibold tracking-wide text-emerald-100 sm:text-base">Mesa de Ganadores</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
