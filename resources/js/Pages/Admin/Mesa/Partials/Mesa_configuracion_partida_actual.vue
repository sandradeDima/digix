<script setup>
import { ref, onMounted, watch } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import Swal from "sweetalert2";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Mesa_ganadores from "./Mesa_ganadores.vue";
import { router } from "@inertiajs/vue3";

import PrimaryButton from "@/Components/PrimaryButton.vue";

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

const reloadPage = () => {
  router.get(route("mesa.configuracion_partida_actual", props.mesa.slug));
};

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
      Sweetpage_message.toast_success(response.data.message);
      reloadPage();
    }
  } catch (error) {
    console.error("Error al pausar partida:", error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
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


async function confirmarInicioPartida() {
  const titulo = "¿Está seguro de iniciar la partida?";
  return await Sweetpage_message.accion_message_confirmation(titulo);
}
async function confirmarReiniciarPartida() {
  const titulo = "¿Está seguro de iniciar una nueva partida?";
  return await Sweetpage_message.accion_message_confirmation(titulo);
}
async function confirmarComenzarRondaNueva() {
  const titulo = "¿Está seguro de comenzar una nueva ronda?";
  return await Sweetpage_message.accion_message_confirmation(titulo);
}

function partidaEnCurso() {
  return ['activa', 'pausada'].includes(props.partidaActual?.estado_partida);
}


async function iniciarPartida(mesaId) {

 if (partidaEnCurso()) {
    Sweetpage_message.show_message_alert(false, "La partida ya está en curso.");
    return;
  }

  const confirmado = await confirmarInicioPartida();

  if (!confirmado) {
    return;
  }
  let data = {
    mesa_id: mesaId,
  };
  try {
    let resp = await axios.post("/admin/iniciar_partida", data, null);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function iniciarNuevaPartida(mesaId) {
  const confirmacion = await confirmarReiniciarPartida();
  if (!confirmacion) {
    return;
  }

  let data = {
    mesa_id: mesaId,
  };
  try {
    let resp = await axios.post("/admin/iniciar_partida_nueva", data, null);

    console.log("resp", resp);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
  }
}

async function avanzarRondaNueva(mesaId) {
  const confirmacion = await confirmarComenzarRondaNueva();
  if (!confirmacion) {
    return;
  }

  try {
    let data = {
      mesa_id: mesaId,
    };
    let resp = await axios.post("/admin/partida_avanzar_ronda", data, null);

    console.log("resp ronda nueva", resp);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
  }
}

async function ejecutarTimerJugadorTurno(mesaId){
try {
    let data = {
      mesa_id: mesaId,
    };
    let resp = await axios.post("/admin/ejecutar_timer_jugador_turno", data, null);

    console.log("resp time bank", resp);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
  }

}

async function pasarTurnoJugador(mesaId){
try {
    let data = {
      mesa_id: mesaId,
    };
    let resp = await axios.post("/admin/pasar_turno_jugador", data, null);

    console.log("resp pasar turno", resp);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
  }

}

async function retrocederTurnoJugador(mesaId){
try {
    let data = {
      mesa_id: mesaId,
    };
    let resp = await axios.post("/admin/retroceder_turno_jugador", data, null);

    console.log("resp retroceder turno", resp);
    if (validar_respuesta(resp.data)) {
      Sweetpage_message.toast_success(resp.data.message);
      reloadPage();
    } else {
      Sweetpage_message.show_message_alert(false,resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    Sweetpage_message.show_message_alert(false,error.response.data.message);
  }

}

</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight ">{{ title }}</h2>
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
          <div><h3 class="card-title ml-4">Configuración y control de la partida</h3></div>
        </div>
      </div>

      <div class="card-body">
        <div class="config-layout">
          <div class="acciones-panel">
            <p class="seccion-titulo">Acciones de partida</p>
            <div class="acciones-grid">

              <button
                type="button"
                class="btn-accion btn-rojo-borde"
                @click="ejecutarTimerJugadorTurno(props.mesa.id)"
              >
                <i class="fas fa-clock mr-2"></i>
                Iniciar Reloj
              </button>
                        
              <button
                type="button"
                class="btn-accion btn-verde-borde"
                @click="pasarTurnoJugador(props.mesa.id)"
              >
                <i class="fas fa-forward mr-2"></i>
                Pasar Turno
              </button>
              <button
                type="button"
                class="btn-accion btn-verde-borde"
                @click="retrocederTurnoJugador(props.mesa.id)"
              >
                <i class="fas fa-backward mr-2"></i>
                Retroceder Turno
              </button>


              <button
                type="button"
                class="btn-accion btn-amarillo-borde"
                @click="avanzarRondaNueva(props.mesa.id)"
              >
              <i class="fas fa-forward mr-2"></i>
                Sig. Ronda
              </button>


            </div>
          </div>

          <div class="modo-panel">
           
            
            <div class="acciones-grid mb-3">

                <button class="btn-accion btn-disenio btn-verde-borde" @click="iniciarPartida">
                  <i class="fas fa-play mr-2"></i>
                  
                    Iniciar Partida
                </button>
                
              <button
                type="button"
                class="btn-accion btn-azul-borde"
                :disabled="accionEnProceso === 'pausar_partida'"
                @click="pausarPartida"
              >
                <i :class="props.partidaActual?.estado_partida  === 'activa' ? 'fas fa-pause mr-2' : 'fas fa-play mr-2'"></i>
              
                {{ props.partidaActual?.estado_partida  === 'activa' ? "Pausar" : "Reanudar" }}
              </button>

               <button
                type="button"
                class="btn-accion btn-disenio btn-rojo-borde"
                @click="iniciarNuevaPartida(props.mesa.id)"
              >
               <i class="fas fa-redo mr-1"></i>
                Reiniciar Partida
              </button>
      
            </div>
            
            <p class="seccion-titulo">Sistema</p>
            <div class="flex justify-content-center">
              
              <div class="modo-switch mb-3">
                <button
                  id="semiBtn"
                  type="button"
                  @click="activarSemi"
                  :class="[
                    'modo-btn btn-semiautomatico',
                    modoJuego === 'semi' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                  ]"
                >
                  Semiautomática
                </button>

                <button
                  id="autoBtn"
                  type="button"
                  @click="activarAuto"
                  :class="[
                    'modo-btn btn-manual',
                    modoJuego === 'auto' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                  ]"
                >
                  Manual
                </button>
              </div>
            </div>
            
          </div>
        </div>



        <!-- <Mesa_ganadores  :detallesMesa="detallesMesa"  :partidaActual="partidaActual"   > </Mesa_ganadores>  -->
      </div>
    </div>
  </AppLayout>
</template>

<style lang="scss" scoped>
$color-gray-800: #1f2937;
$color-gray-200: #f3f4f6;
$color-white: #ffffff;
$color-label: #334155;
$color-rojo: #DC2626;
$color-verde: #0EA271;
$color-amarillo: #f1c40f;
$color-texto: #334155;
$color-azul-borde: #0047AB;

.config-layout {
  display: grid;
  /* grid-template-columns: minmax(260px, 1fr) auto; */
  grid-template-rows: auto auto;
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
  color: $color-texto; 
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
}

.acciones-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
}
.btn-disenio{
  min-height: 100px;
  padding: 0.65rem 0.85rem;

  text-transform: uppercase;
  font-size: 0.8rem;
  border-radius: 5px;
  
}
.btn-accion {
  min-height: 100px;
  padding: 0.65rem 0.85rem;
  /* border: 0; */
  border-radius: 5px;
  color: $color-texto;
  font-weight: 800;
  background-color: #ffffff;
  text-transform: uppercase;
  font-size: 0.8rem;
}
.btn-rojo-borde{
  border:3px solid $color-rojo !important;
  color: $color-rojo !important;
}
.btn-verde-borde{
  border:3px solid $color-verde !important;
  color: $color-verde !important;
}
.btn-amarillo-borde{
  border:3px solid $color-amarillo !important;
  color: $color-texto !important;
}
.btn-azul-borde{
  border:3px solid $color-azul-borde !important;
  color: $color-azul-borde !important;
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
  /* background: #334155; */
  background-color: #cccccc;
  border-radius: 5px;
  overflow: hidden;
  /* padding: 2px; */
}

.modo-btn {
  border: 0;
  padding: 0.55rem 1rem;
  font-weight: 800;
  transition: background-color 0.2s ease, color 0.2s ease;
  text-transform: uppercase;
  font-size: 0.9rem;
  min-height:120px;
  min-width: 200px;
  letter-spacing: 2px;
}
.btn-semiautomatico{
  border-radius: 8px 0px 0px 8px;
}
.btn-manual{
  border-radius: 0px 8px 8px 0px;
}

.modo-btn-activo {
  /* background: #94a3b8; */
  background-color: #0EA271;
  color: #ffffff;
}

.modo-btn-inactivo {
  background: transparent;
  /* color: #ffffff; */
  color: #334155;
}

.modo-btn-inactivo:hover {
  /* background: #475569; */
  background-color: #a3a3a3;
}
.modo-btn-activo:hover {
  /* background: #475569; */
  background-color: #0a7252;
}

@media (max-width: 960px) {
  .config-layout {
    grid-template-columns: 1fr;
  }
}
</style>
