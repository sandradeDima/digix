<script setup>
import { ref, onMounted, watch } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import Swal from "sweetalert2";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Mesa_ganadores from "./Mesa_ganadores.vue";
const props = defineProps({
  mesa: Object,
  partidaActual: Object,
  detallesMesa: Object,
  
});

const title = "Configuracion Partida Actual";
const modoJuego = ref("semi");
const accionEnProceso = ref(null);

function activarSemi() {
  modoJuego.value = "semi";
}

function activarAuto() {
  modoJuego.value = "auto";
}

async function pausarPartida() {
  const mesaId = props.mesa?.id;
  if (!mesaId) {
    console.error("No se pudo pausar: mesa_id no disponible.");
    return;
  }

  accionEnProceso.value = "pausar_partida";
  try {
    const endpoint = typeof route === "function" ? route("partida.pausar") : "/admin/pausar_partida";
    const response = await axios.post(endpoint, { mesa_id: mesaId });

    if (response?.status === 200) {
      await Swal.fire({
        icon: "success",
        title: "Exito",
        text: "Actualizado correctamente",
        confirmButtonText: "Aceptar",
      });
    }
  } catch (error) {
    console.error("Error al pausar partida:", error);
  } finally {
    accionEnProceso.value = null;
  }
}

const showSweetMessage = (estado, mensaje = null) => {
  Sweetpage_message.show_message_alert(estado, mensaje);
};

function validar_respuesta(data) {
  if (data.code === 200 && data.status === "success") {
    return true;
  }
  return false;
}

async function accion_post_iniciar_ronda_nueva(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  try {
    let resp = await axios.post("/admin/iniciar_partida_nueva", data, null);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

function comenzarRondaNueva() {
  // TODO: agrega aqui tu endpoint/logica de comenzar ronda nueva.
}

function reiniciarPartida() { 
    accion_post_iniciar_ronda_nueva(props.mesa?.id);
}

function sincronizarModoDesdeMesa(modoJuegoMesa) {
  if (modoJuegoMesa === "semi_automatica") {
    activarSemi();
    return;
  }

  if (modoJuegoMesa === "manual") {
    activarAuto();
  }
}

onMounted(() => {
  console.log("mesa", props.mesa);
  console.log("partidaActual", props.partidaActual);
  console.log("detallesMesa", props.detallesMesa);
  
 
  
  sincronizarModoDesdeMesa(props.mesa?.modo_juego);
});

watch(
  () => props.mesa?.modo_juego,
  (nuevoModo) => {
    sincronizarModoDesdeMesa(nuevoModo);
  }
);
</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ title }}</h2>
    </template>

    <div class="card">
      <div
        class="card-header bg-default pl-1 pb-0 text-white"
        style="
          background: #1f2937;
          background: linear-gradient(
            90deg,
            rgba(31, 41, 55, 1) 0%,
            rgba(0, 0, 0, 0.57) 100%
          );
        "
      >
        <div class="d-flex justify-content-between">
          <div><h3 class="card-title">Configuracion Partida</h3></div>
        </div>
      </div>

      <div class="card-body">
        <div class="config-layout">
          <div class="acciones-panel">
            <p class="seccion-titulo">Acciones de partida</p>
            <div class="acciones-grid">
              <button
                type="button"
                class="btn-accion"
                :disabled="accionEnProceso === 'pausar_partida'"
                @click="pausarPartida"
              >
                {{ accionEnProceso === "pausar_partida" ? "Procesando..." : "Pausar Partida" }}
              </button>

              <button
                type="button"
                class="btn-accion"
                @click="comenzarRondaNueva"
              >
                Comenzar ronda nueva
              </button>

              <button
                type="button"
                class="btn-accion"
                @click="reiniciarPartida"
              >
                Reiniciar Partida
              </button>
              <button
                type="button"
                class="btn-accion"
                @click="reiniciarPartida"
              >
                Empezar contador Jugador[aaaa] [manual]
              </button>
            </div>
          </div>

          <div class="modo-panel">
            <p class="seccion-titulo">Modo de juego</p>
            <div class="modo-switch">
              <button
                id="semiBtn"
                type="button"
                @click="activarSemi"
                :class="[
                  'modo-btn',
                  modoJuego === 'semi' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                ]"
              >
                Semiautomatico
              </button>

              <button
                id="autoBtn"
                type="button"
                @click="activarAuto"
                :class="[
                  'modo-btn',
                  modoJuego === 'auto' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                ]"
              >
                Manual
              </button>
            </div>
          </div>
        </div>

        <Mesa_ganadores  :detallesMesa="detallesMesa"  :partidaActual="partidaActual"   > </Mesa_ganadores> 
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.config-layout {
  display: grid;
  grid-template-columns: minmax(260px, 1fr) auto;
  gap: 1rem;
  align-items: start;
}

.acciones-panel,
.modo-panel {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 12px;
  padding: 1rem;
}

.seccion-titulo {
  margin: 0 0 0.75rem;
  font-size: 0.82rem;
  color: #334155;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
}

.acciones-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
}

.btn-accion {
  min-height: 42px;
  padding: 0.65rem 0.85rem;
  border: 0;
  border-radius: 10px;
  color: #ffffff;
  font-weight: 600;
  background: linear-gradient(90deg, #1f2937 0%, #334155 100%);
  transition: transform 0.12s ease, box-shadow 0.2s ease;
}

.btn-accion:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 16px rgba(15, 23, 42, 0.2);
}

.btn-accion:disabled {
  opacity: 0.7;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.modo-switch {
  display: inline-flex;
  background: #334155;
  border-radius: 10px;
  overflow: hidden;
  padding: 2px;
}

.modo-btn {
  border: 0;
  padding: 0.55rem 1rem;
  font-weight: 600;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.modo-btn-activo {
  background: #94a3b8;
  color: #111827;
}

.modo-btn-inactivo {
  background: transparent;
  color: #ffffff;
}

.modo-btn-inactivo:hover {
  background: #475569;
}

@media (max-width: 960px) {
  .config-layout {
    grid-template-columns: 1fr;
  }
}
</style>
