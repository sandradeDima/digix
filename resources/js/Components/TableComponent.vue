<script setup>
import { ref, watch, onMounted, inject, computed, useSlots } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import axios from "axios";
import * as XLSX from "xlsx";

const props = defineProps({
  headers: {
    type: Array,
    required: true,
  },
  fetchUrl: {
    type: String,
    required: true,
  },
  initialFilters: {
    type: Object,
    default: () => ({}),
  },
  modelKey: {
    type: String,
    required: true,
  },
  nombreIdentidad: {
    type: String,
    default: "lista",
  },
  sortBy: {
    type: String,
    default: "",
  },
  ascending: {
    type: Boolean,
    default: true,
  },
  dataProp: {               
    type: Array,
    default: null
  },
});

var sortColumn = props.sortBy;
var ascending = props.ascending;

var numero_pagina = null;
const data = ref(props.data);
const pagination = ref({});
const filters = ref({ ...props.initialFilters });
//var busqueda_global=ref(null);
const lista_pag = ref([20]);
var listaExcel = [];
var input_paginacion = ref(null);
const pag_min = ref(0);
const pag_max = ref(0);
var selectedItem = ""; // Ítem seleccionado
var newItem = ""; // Nuevo ítem a agregar
const slots = useSlots();

const form = useForm({
  filters: filters.value,
});

const isLoading = ref(false);

const 


fetchData = async (
  page = 1,
  nro_paginacion = pag_min.value,
  esDescarga = false
) => {
  try {
    isLoading.value = true;
    const response = await axios.get(props.fetchUrl, {
      params: {
        ...filters.value,
        page,
        nro_paginacion,
        sortColumn,
        ascending,
        esDescarga,
      },
    });
    data.value = response.data[props.modelKey].data || [];

    console.log("data1" ,data.value);
    console.log("fetchUrl" ,props.fetchUrl);
    listaExcel = response.data.listaExcel;
    pagination.value = {
      current_page: response.data[props.modelKey].current_page,
      last_page: response.data[props.modelKey].last_page,
      next_page_url: response.data[props.modelKey].next_page_url,
      prev_page_url: response.data[props.modelKey].prev_page_url,
      total: response.data[props.modelKey].total,
    };
    return listaExcel;
  } catch (error) {
    listaExcel = [];
  } finally {
    isLoading.value = false;
    listaExcel = [];
  }
};

const fetchMaxPagination = async (atributo = "abreviatura", valor = "MAX_NRO_PAG") => {
  try {
    const response = await axios.get(route("tipoGeneral.obtenerPorAtributo"), {
      params: {
        atributo,
        valor,
      },
    });
    pag_max.value = response.data.data.valor;
    if (Number.isInteger(pag_max.value)) pag_max.value = 0;
    fetchData();
  } catch (error) {
  } finally {
  }
};

const fetchMinPagination = async (atributo = "abreviatura", valor = "MIN_NRO_PAG") => {
  try {
    const response = await axios.get(route("tipoGeneral.obtenerPorAtributo"), {
      params: {
        atributo,
        valor,
      },
    });
    pag_min.value = response.data.data.valor;
    if (Number.isInteger(pag_min.value)) pag_min.value = 0;
    fetchMaxPagination();
  } catch (error) {
  } finally {
  }
};

watch(filters, () => {
  fetchData(1, pag_min.value);
});

const changePage = (page) => {
  sortColumn = "";
  fetchData(page, pag_min.value);
};

const paginacionRender = () => {
  let totalRegistros = pagination.value.total - 1;
  let currentPage = pagination.value.current_page;
  if (totalRegistros > 0 && currentPage > 1 && totalRegistros % pag_min.value === 0) {
    currentPage--;
  }
  return currentPage;
};

onMounted(() => {
  pag_min.value = 15;
  pag_max.value = 15;
  fetchData();
});
defineExpose({
  fetchData,
  paginacionRender,
});

const generatePageNumbers = () => {
  const totalPages = pagination.value.last_page || 1;
  const currentPage = pagination.value.current_page || 1;
  const range = 2; // Número de paginas a mostrar antes y despues de la pagina actual
  const startPage = Math.max(1, currentPage - range);
  const endPage = Math.min(totalPages, currentPage + range);

  const pages = [];
  for (let i = startPage; i <= endPage; i++) {
    pages.push(i);
  }
  //nuevo
  return pages;
};

const change_pag = () => {
  if (Number.isInteger(numero_pagina)) {
    if (numero_pagina <= pagination.value.last_page && numero_pagina > 0) {
      changePage(numero_pagina);
    }
  }
};
const cambiar_paginacion = (event) => {
  var dato = event.target.value;
  pag_min.value = dato;
  fetchData(1, dato);
};
const cambiar_paginacion_input = () => {
  sortColumn = "";
  if (
    Number.isInteger(pag_min.value) &&
    (pag_min.value <= pag_max.value || pag_max.value >= 0)
  ) {
    if (pag_min.value > 0) {
      fetchData(1, pag_min.value);
    }
  }
};
const formattedTitle = (identidad) => {
  return identidad.replace(/\s+/g, "_");
};
const descargar = async () => {
  var respuesta = await fetchData(
    pagination.value.current_page,
    pagination.value.total,
    sortColumn,
    ascending,
    true
  );
  await exportarExcel(data.value);
};

const exportarExcel = (listado) => {
  const datosTransformados = listado.map((item) => {
    const nuevoObjeto = {};
    props.headers.forEach((header) => {
      const keys = header.key.replace(":", ".").split(".");
      let valor = item;
      keys.forEach((k) => {
        valor = valor?.[k] || null;
      });
      const isChecked = document.getElementById("checkbox_" + header.key).checked;

      if (isChecked) nuevoObjeto[header.label] = valor;
    });
    return nuevoObjeto;
  });

  const ws = XLSX.utils.json_to_sheet(datosTransformados);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, "Datos");

  XLSX.writeFile(wb, formattedTitle(props.nombreIdentidad) + ".xlsx");
};

const selectedValue = ref(null);
const inputValue = ref("");
const options = ref([
  { name: "25", value: 25 },
  { name: "50", value: 50 },
  { name: "100", value: 100 },
  { name: "Personalizado", isInput: true },
]);

const handleSearch = (search) => {
  // Aquí puedes implementar cualquier lógica de búsqueda si la necesitas
};
const selectedOption = ref(null);
const setInputValue = () => {
  if (inputValue.value) {
    selectedValue.value = { name: inputValue.value, value: inputValue.value };
    inputValue.value = ""; // Limpiar el input después de establecer el valor
  }
};

const changeCheckBox = (name) => {
  /*const isChecked = document.getElementById("checkbox_" + name).checked;
  document.getElementById("header_" + name).style.display = isChecked
    ? "table-cell"
    : "none";
  document.getElementById("header_" + name).style.visibility = isChecked
    ? "visible"
    : "hidden";

  Array.prototype.forEach.call(
    document.getElementsByClassName("cell_" + name),
    function (el) {
      el.style.display = isChecked ? "table-cell" : "none";
      el.style.visibility = isChecked ? "visible" : "hidden";
    }
  );*/
  cleanColumn();
};

const handleSelection = (option) => {
  selectedOption.value = option;
  pag_min.value = option.value;

  fetchData(1, option.value);
};

const sortBy = (col) => {
  if (sortColumn === col) {
    ascending = !ascending;
  } else {
    ascending = true;
    sortColumn = col;
  }

  //let ascending = ascending;

  data.value.sort(function (a, b) {
    let valA = resolveNestedValue(a, col);
    let valB = resolveNestedValue(b, col);
    if (valA > valB) {
      return ascending ? 1 : -1;
    } else if (valA < valB) {
      return ascending ? -1 : 1;
    }
    return 0;
  });
};
function isChecked(columnName) {
  const isChecked = document.getElementById("checkbox_" + columnName).checked;
  return isChecked
    ? "display:table-cell;visibility:visible"
    : "display:none;visibility:hidden";
}
function cleanColumn() {
  Array.prototype.forEach.call(
    document.getElementsByClassName("form-check-input"),
    function (elemCheckBox) {
      let name = elemCheckBox.id.split("checkbox_")[1];
      let elem = document.getElementById("checkbox_" + name);
      if (elem) {
        const isChecked = elem.checked;
        document.getElementById("header_" + name).style.display = isChecked
          ? "table-cell"
          : "none";
        document.getElementById("header_" + name).style.visibility = isChecked
          ? "visible"
          : "hidden";

        Array.prototype.forEach.call(
          document.getElementsByClassName("cell_" + name),
          function (elemCell) {
            elemCell.style.display = isChecked ? "table-cell" : "none";
            elemCell.style.visibility = isChecked ? "visible" : "hidden";
          }
        );
      }
      //   el.style.display = isChecked ? "table-cell" : "none";
      //   el.style.visibility = isChecked ? "visible" : "hidden";
    }
  );
}

watch(
  () => props.dataProp,
  (newValue) => {
    if (newValue) {
      data.value = newValue
      console.log("🔄 dataProp actualizado:", newValue)
    }
  },
  { immediate: true, deep: true } // immediate = se ejecuta al montar, deep = observa arrays/objetos
)
</script>

<template>
  <div>
    <!-- style="overflow-x: scroll !important" -->
    <div class="button-menu">
      <button type="button">
        <img
          src="/images/excel_icono.png"
          style="width: 25px !important; cursor: pointer"
          @click="descargar"
          data-bs-toggle="tooltip"
          title="Descargar listado"
        />
      </button>
      <button
        class="btn dropdown-toggle"
        type="button"
        id="dropdownMenuButton1"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        title="Mostrar columnas"
      >
        <img
          src="/images/check_list.png"
          style="width: 25px !important; cursor: pointer"
          data-bs-toggle="tooltip"
          title="Mostrar columnas"
        />
      </button>
      <div
        class="dropdown-menu"
        aria-labelledby="dropdownMenuButton1"
        style="padding: 15px"
      >
        <div class="form-check" v-for="header in headers">
          <input
            class="form-check-input"
            type="checkbox"
            checked
            :id="'checkbox_' + header.key"
            @click="changeCheckBox(header.key)"
          />
          <label class="form-check-label" for="flexCheckDefault">
            {{ header.label }}
          </label>
        </div>
        <!-- </div> -->
      </div>

      <div class="table-responsive">
        <table class="table" id="tabla">
          <thead>
            <tr>
              <th
                :id="'header_' + header.key"
                v-for="header in headers"
                :key="header.key"
                :class="'filter-column header_' + header.key"
              >
                <label :for="header.key">{{ header.label }}</label>
                <a
                  :for="header.key"
                  href="#"
                  @click="sortBy(header.key)"
                  v-bind:style="
                    'color:inherit;padding-left:20px;-webkit-text-stroke: 0.8px ;' +
                    (sortColumn == header.key ? '' : 'opacity: 30%')
                  "
                >
                  <i
                    v-if="sortColumn == header.key"
                    :class="!ascending ? 'bi bi-sort-up' : 'bi bi-sort-down'"
                  ></i>
                  <i v-if="sortColumn != header.key" class="bi bi-text-center"></i>
                </a>
                <input
                  type="text"
                  :id="header.key"
                  v-model="filters[header.key]"
                  class="form-control rounded-1"
                  style="padding: 4px"
                  placeholder="Filtrar..."
                  @input="fetchData"
                />
              </th>
              <th style="vertical-align: middle" v-if="slots.actions">
                <div style="justify-self: center">Acciones</div>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, idx) in data" :key="item.id">
              <td
                :id="'cell_' + header.key"
                v-for="header in headers"
                :key="header.key"
                :class="'cell_' + header.key"
                :style="isChecked(header.key)"
              >
                <slot
                  name="cells"
                  :key="header.key"
                  :item="item"
                  :value="resolveNestedValue(item, header.key)"
                ></slot>
                <span v-if="!slots.cells">{{
                  resolveNestedValue(item, header.key)
                }}</span>
              </td>
              <td style="text-align: left; width: 100px">
                <slot name="actions" :item="item"></slot>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <!-- Paginacion  -->
    <div class="pagination">
      <div class="pagination-left">
        <span class="estilo_fuente" style="padding-top: 8px"> Registros por página</span>
        <input
          type="number"
          class="altura_fija form-control text-center"
          style="width: 80px !important"
          placeholder="Nro. Pag."
          v-model="pag_min"
          @keyup.enter="cambiar_paginacion_input()"
        />
        <!-- <span
          v-if="pag_min > pag_max && pag_max > 0"
          class="estilo_fuente_warning"
          style="padding-top: 8px"
          >(Máx. por página={{ pag_max }})</span -->
      </div>
      <div class="pagination-right">
        <span v-if="pagination.total" style="padding-top: 9px" class="estilo_fuente">
          {{
            (pagination.current_page - 1) * pag_min +
            1 +
            " a " +
            (pagination.current_page === pagination.last_page
              ? pagination.total
              : pag_min * pagination.current_page) +
            " de " +
            pagination.total +
            " registros"
          }}
        </span>
        <button
          class="altura_fija"
          @click="changePage(1)"
          data-bs-toggle="tooltip"
          title="Primero"
        >
          <!-- << -->
          &lt;&lt;
        </button>
        <button
          class="altura_fija"
          :disabled="pagination.current_page === 1"
          @click="changePage(pagination.current_page - 1)"
          data-bs-toggle="tooltip"
          title="Anterior"
        >
          <!-- < -->
          &lt;
        </button>

        <button
          class="altura_fija"
          v-for="page in generatePageNumbers()"
          :key="page"
          :class="{ active: page === pagination.current_page }"
          @click="changePage(page)"
        >
          {{ page }}
        </button>

        <button
          class="altura_fija"
          :disabled="pagination.current_page === pagination.last_page"
          @click="changePage(pagination.current_page + 1)"
          data-bs-toggle="tooltip"
          title="Siguiente"
        >
          >
        </button>
        <button
          class="altura_fija"
          @click="changePage(pagination.last_page)"
          data-bs-toggle="tooltip"
          title="Último"
        >
          >>
        </button>
      </div>
    </div>

    <!-- cargando -->
    <div v-if="isLoading" class="loading-indicator">Cargando...</div>
  </div>
</template>

<script>
function resolveNestedValue(obj, path, defaultValue = "") {
  return path
        .split(":")
        .reduce(
          (acc, key) => (acc && acc[key] !== undefined ? acc[key] : defaultValue),
          obj
        );
}
</script>

<style scoped>
.altura_fija {
  height: 40px !important;
}
.altura_fija,
.estilo_fuente {
  font-weight: 600;
  font-size: smaller;
}
.estilo_fuente_warning {
  font-weight: 600;
  color: red;
  font-size: smaller;
}
.filters {
  display: flex;
  gap: 1rem;
  margin-bottom: 1rem;
}

.style_paginacion_espeficica {
  width: 160px !important;
  text-align: center;
}
.filter-column {
  flex: 1;
}
.table {
  width: 100%;
  border-collapse: collapse;
  /* margin-top: 1rem; */
}

.table th,
.table td {
  padding: 4px;
}
table tr:nth-child(odd) td {
  vertical-align: baseline;
  background-color: #ffffff;
}
table tr:nth-child(even) td {
  vertical-align: baseline;
  background-color: #f2f2f2;
}

.button-menu {
  /* display: flex; */
  /* padding-right: 5px; */
  width: 100%;
  flex-wrap: wrap !important;
  /* gap: 0.5rem; */
  margin-right: 0px;
  margin-top: 0.5rem;
  margin-bottom: 5px !important;
  /* justify-content: flex-end; */
}
.button-menu button {
  /* padding: 0.5rem 1rem; */
  border: none;
  background-color: #f9f9f9;
  cursor: pointer;
  border-radius: 8px;
}
.button-menu button:hover {
  background: #eaf0f2d6;
  border-radius: 8px;
}
.button-menu button.active {
  background-color: #007bff;
  color: white;
  font-weight: bold;
  border: 1px solid #ddd;
}
.button-menu button:disabled {
  cursor: not-allowed;
  background-color: transparent;
}

.pagination {
  display: flex;
  gap: 0.5rem;
  margin-top: 1rem;
  margin-bottom: 5px !important;
}
.pagination-left {
  width: 40%;
  display: flex;
  flex-wrap: wrap !important;
  gap: 0.5rem;
  justify-content: left;
  margin-top: 1rem;
  margin-bottom: 5px !important;
}
.pagination-right {
  display: flex;
  padding-right: 5px;
  width: 100%;
  flex-wrap: wrap !important;
  gap: 0.5rem;
  margin-right: 0px;
  margin-top: 1rem;
  margin-bottom: 5px !important;
  justify-content: flex-end;
}
.pagination-right button {
  padding: 0.5rem 1rem;
  border: none;
  background-color: #f9f9f9;
  cursor: pointer;
  border-radius: 8px;
}
.pagination-right button:hover {
  background: #eaf0f2d6;
  border-radius: 8px;
}
.pagination-right button.active {
  background-color: #007bff;
  color: white;
  font-weight: bold;
  border: 1px solid #ddd;
}
.pagination-right button:disabled {
  cursor: not-allowed;
  background-color: transparent;
}
.loading-indicator {
  text-align: center;
  font-weight: bold;
  margin-top: 1rem;
}

.input-group {
  max-width: 500px;
}
.container {
  width: 500px;
  height: 300px;
  background-color: rgb(231, 231, 210);
  display: flex;
  justify-content: flex-end;
}
.item {
  width: 100px;
  height: 100px;
  background-color: green;
  display: inline-block;
  margin: 2px;
}
</style>
