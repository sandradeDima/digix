<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import moment from 'moment';
 
const props = defineProps({
    partidas: {
        type: [Object, Array],
        default: () => ({
            data: [],
            current_page: 1,
            last_page: 1,
            total: 0,
            links: []
        }),
    },
});

 
 const rows = ref([
  { id: 1, codigo: "P-1001", modalidad: "Texas Holdem", bote: 1500, estado: "Activa" },
  { id: 2, codigo: "P-1002", modalidad: "Omaha", bote: 2200, estado: "Finalizada" },
  { id: 3, codigo: "P-1003", modalidad: "Texas Holdem", bote: 900, estado: "Pausada" },
  { id: 4, codigo: "P-1004", modalidad: "Omaha", bote: 1800, estado: "Activa" },
  { id: 5, codigo: "P-1005", modalidad: "Texas Holdem", bote: 750, estado: "Activa" },
  { id: 6, codigo: "P-1006", modalidad: "Omaha", bote: 1300, estado: "Finalizada" },
  { id: 7, codigo: "P-1007", modalidad: "Texas Holdem", bote: 2000, estado: "Activa" },
  { id: 8, codigo: "P-1008", modalidad: "Omaha", bote: 900, estado: "Pausada" }
]);

const perPage = ref(4);
const page = ref(1);

const totalPages = computed(() =>
  Math.ceil(rows.value.length / perPage.value)
);

const paginatedRows = computed(() => {
  const start = (page.value - 1) * perPage.value;
  return rows.value.slice(start, start + perPage.value);
});

const changePage = (p) => {
  if (p >= 1 && p <= totalPages.value) {
    page.value = p;
  }
};

const statusColor = (estado) => {
  switch (estado) {
    case "Activa":
      return "bg-green-100 text-green-700";
    case "Finalizada":
      return "bg-gray-100 text-gray-600";
    case "Pausada":
      return "bg-yellow-100 text-yellow-700";
    default:
      return "bg-blue-100 text-blue-700";
  }
};
</script>

<template>
    <div class="p-6">

  <div class="bg-white rounded-xl shadow border border-gray-200">

    <!-- Header -->
    <div class="flex justify-between items-center px-6 py-4 border-b">
      <h2 class="text-lg font-semibold text-gray-800">
        Partidas
      </h2>

      <span class="text-sm text-gray-500">
        Total: {{ rows.length }}
      </span>
    </div>

    <!-- Tabla -->
    <div class="overflow-x-auto">

      <table class="w-full">

        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
          <tr>
            <th class="px-6 py-3 text-left">Código</th>
            <th class="px-6 py-3 text-left">Modalidad</th>
            <th class="px-6 py-3 text-left">Bote</th>
            <th class="px-6 py-3 text-left">Estado</th>
          </tr>
        </thead>

        <tbody class="divide-y">

          <tr
            v-for="row in paginatedRows"
            :key="row.id"
            class="hover:bg-gray-50 transition"
          >
            <td class="px-6 py-4 font-medium text-gray-800">
              {{ row.codigo }}
            </td>

            <td class="px-6 py-4 text-gray-600">
              {{ row.modalidad }}
            </td>

            <td class="px-6 py-4 font-semibold text-indigo-600">
              ${{ row.bote }}
            </td>

            <td class="px-6 py-4">
              <span
                class="px-3 py-1 text-xs rounded-full font-medium"
                :class="statusColor(row.estado)"
              >
                {{ row.estado }}
              </span>
            </td>
          </tr>

        </tbody>

      </table>

    </div>

    <!-- Footer paginación -->
    <div class="flex items-center justify-between px-6 py-4 border-t bg-gray-50">

      <span class="text-sm text-gray-500">
        Página {{ page }} de {{ totalPages }}
      </span>

      <div class="flex items-center gap-1">

        <button
          @click="changePage(page - 1)"
          class="px-3 py-1 text-sm border rounded-md hover:bg-gray-100"
        >
          Anterior
        </button>

        <button
          v-for="p in totalPages"
          :key="p"
          @click="changePage(p)"
          class="px-3 py-1 text-sm rounded-md"
          :class="p === page
            ? 'bg-indigo-600 text-white'
            : 'border hover:bg-gray-100'"
        >
          {{ p }}
        </button>

        <button
          @click="changePage(page + 1)"
          class="px-3 py-1 text-sm border rounded-md hover:bg-gray-100"
        >
          Siguiente
        </button>

      </div>

    </div>

  </div>

</div>
</template>

<style>
 
</style>