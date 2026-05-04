<script setup>
import { ref, onMounted, watch,computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Mesa_ganadores from "./Mesa_ganadores.vue";
import { router } from "@inertiajs/vue3";
import { PARTIDA_STATES } from "@/Pages/Utils/partidaStates";


import PrimaryButton from "@/Components/PrimaryButton.vue";

const props = defineProps({
  mesa: Object,
  partidaActual: Object,
  detallesMesa: Object,
  rondas: Array,
  
});

const title = "Configuracion Partida Actual";
const modoJuego = ref("semi_automatica");
const accionEnProceso = ref(null);

// const jugadores_partida = ref(props.partidaActual?.jugadores);
const jugadores_partida = computed(() => props.partidaActual?.jugadores || []);
const rondas_partida = computed(() => props.rondas || []);

function activarSemi() {
  modoJuego.value = "semi_automatica";
}

function activarAuto() {
  modoJuego.value = "manual";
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
// const tienePartidaActiva = computed(() => {
//   return props.partidaActual !== null && props.partidaActual !== undefined;
// });
const tienePartidaLista = computed(() => {
  return props.partidaActual !== null && props.partidaActual !== undefined;
});
const tienePartidaActiva = computed(() => {
  return props.partidaActual?.estado_partida === PARTIDA_STATES.ACTIVA;
  
});

const tienePartidaPausada = computed(() => {
  return props.partidaActual?.estado_partida === PARTIDA_STATES.PAUSADA;
});
const esperandoInicio = computed(() => {
  return props.partidaActual?.estado_partida === PARTIDA_STATES.ESPERANDO_INICIO;
});
const tienePartidaCerrada = computed(() => {
  return props.partidaActual?.estado_partida === PARTIDA_STATES.CERRADA;
});
const tienePartidaEsperandoGanador = computed(() => {
  return props.partidaActual?.estado_partida === PARTIDA_STATES.ESPERANDO_GANADOR;
});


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
async function confirmarInicioCronometro() {
  const titulo = "¿Está seguro de iniciar el cronómetro para el jugador?";
  return await Sweetpage_message.accion_message_confirmation(titulo);
}
async function confirmarComenzarRondaNueva() {
  const titulo = "¿Está seguro de comenzar una nueva ronda?";
  return await Sweetpage_message.accion_message_confirmation(titulo);
}
async function confirmarConfirmacionCambioModo() {
  const titulo = "¿Está seguro de cambiar el modo de juego?";
  const mensaje = "Podras volver a cambiar el modo de juego mas adelante si lo deseas.";
  return await Sweetpage_message.accion_message_confirmation(titulo,mensaje);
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
    console.log('resp iniciar_partida',resp);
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

    const confirmacion = await confirmarInicioCronometro();
    if(!confirmacion){
      return;
    }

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

async function mesaActualizarModoJuego(mesaId,modo){
try {
    const confirmacion = await confirmarConfirmacionCambioModo();

    if (!confirmacion) {
      return;
    }
    let data = {
      mesa_id: mesaId,
      modo_juego: modo
    };
    let resp = await axios.post("/admin/mesa-actualizar-modo-juego", data, null);

    console.log("resp cambiar modo juego", resp);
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

const jugadorTurno = computed(() => {
  const jugador = jugadores_partida.value.find(p => !!p.es_turno);
  if (!jugador) {
    console.warn("No hay ningún jugador con el turno activo actualmente.");
  }
  
  return jugador;
});

const pasarSigTurnoJugador = computed(() => {
  const jugadorActual = jugadorTurno.value;
  
  if (!jugadorActual || jugadores_partida.value.length === 0) return null;

  const sillaActual = Number(jugadorActual.posicion_silla);

  let sigJugador = jugadores_partida.value
    .filter(p => Number(p.posicion_silla) > sillaActual)
    .sort((a, b) => Number(a.posicion_silla) - Number(b.posicion_silla))[0];

  if (!sigJugador) {
    sigJugador = jugadores_partida.value
      .sort((a, b) => Number(a.posicion_silla) - Number(b.posicion_silla))[0];
    
    console.log("Fin de ronda, volviendo a la silla más baja:", sigJugador?.posicion_silla);
  }

  return sigJugador;
});

const pasarAnteriorTurnoJugador = computed(() => {
  const jugadorActual = jugadorTurno.value;
  
  if (!jugadorActual || jugadores_partida.value.length === 0) return null;

  const sillaActual = Number(jugadorActual.posicion_silla);
  let antJugador = jugadores_partida.value
    .filter(p => Number(p.posicion_silla) < sillaActual)
    .sort((a, b) => Number(b.posicion_silla) - Number(a.posicion_silla))[0];

  if (!antJugador) {
    antJugador = jugadores_partida.value
      .sort((a, b) => Number(b.posicion_silla) - Number(a.posicion_silla))[0];
    
    console.log("Fin de ronda, volviendo a la silla más alta:", antJugador?.posicion_silla);
  }

  return antJugador;
});
const rondaActual = computed(() => {
  return rondas_partida.value.find(r => r.estado_ronda === 'en_curso');
});

const pasarSiguienteRonda = computed(() => {
  if (!rondaActual.value) return null;

  const nroSiguiente = Number(rondaActual.value.nro_ronda) + 1;
  
  const siguiente = rondas_partida.value.find(r => Number(r.nro_ronda) === nroSiguiente);
  
  return siguiente; 
});

// Detecta si el modo de juego permite control manual de turnos
const esModoManual = computed(() => modoJuego.value === "manual");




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
          <div class="acciones-panel" v-if="tienePartidaLista && 
            !tienePartidaPausada && !esperandoInicio && 
            !tienePartidaCerrada && !tienePartidaEsperandoGanador &&
            !tienePartidaEsperandoGanador">
            
            <p class="seccion-titulo">Acciones de partida</p>
            <div class="acciones-grid">

              <button
                type="button"
                class="btn-accion btn-rojo-borde"
                @click="ejecutarTimerJugadorTurno(props.mesa.id)"
              >
                <i class="fas fa-clock mr-2"></i>
                Iniciar Reloj
                <span class="mt-1 info-jugador">
                 Para: {{ jugadorTurno?.username || 'Esperando...' }}
                </span>
              </button>
                        
              <button
                type="button"
                class="btn-accion btn-verde-borde"
                @click="pasarTurnoJugador(props.mesa.id)"
                :class="{ 'invisible-button': !esModoManual }"
              >
                <i class="fas fa-forward mr-2"></i>
                Pasar Turno
                <span class="mt-1 info-jugador">
                  Siguiente: {{ pasarSigTurnoJugador?.username}}
                </span>
              </button>
              <button
                type="button"
                class="btn-accion btn-verde-borde"
                @click="retrocederTurnoJugador(props.mesa.id)"
                 :class="{ 'invisible-button': !esModoManual }"
              >
                <i class="fas fa-backward mr-2"></i>
                Retroceder Turno
                <span class="mt-1 info-jugador">
                  Anterior: {{ pasarAnteriorTurnoJugador?.username}}
                </span>
              </button>


              <button
                type="button"
                class="btn-accion btn-amarillo-borde"
                @click="avanzarRondaNueva(props.mesa.id)"
              >
              <i class="fas fa-forward mr-2"></i>
                Sig. Ronda
                <span class="mt-1 info-jugador">
                 Ronda: {{ pasarSiguienteRonda?.nombre || 'Finalizar' }}
                </span>
              </button>


            </div>
          </div>

          <div class="modo-panel" >
           
            <div class="acciones-grid mb-3">

                <button 
                v-if="!tienePartidaLista && !tienePartidaPausada && !tienePartidaCerrada && 
                !tienePartidaEsperandoGanador && !tienePartidaEsperandoGanador"

                type="button"
                class="btn-accion btn-disenio btn-verde-borde" 
                @click="iniciarPartida(props.mesa?.id)">
                  <i class="fas fa-play mr-2"></i>
                  
                    Iniciar Partida
                </button>
                
              <button  v-if="tienePartidaPausada"
                type="button"
                class="btn-accion btn-azul-borde"
                :disabled="accionEnProceso === 'pausar_partida'"
                @click="pausarPartida"
              >
                <i :class="props.partidaActual?.estado_partida  === 'activa' ? 'fas fa-pause mr-2' : 'fas fa-play mr-2'"></i>
              
                {{ props.partidaActual?.estado_partida  === 'activa' ? "Pausar" : "Reanudar" }}
              </button>

               <button v-if="tienePartidaLista"
                type="button"
                class="btn-accion btn-disenio btn-rojo-borde"
                @click="iniciarNuevaPartida(props.mesa?.id)"
              >
               <i class="fas fa-redo mr-1"></i>
                Reiniciar Partida
              </button>
      
            </div>
            
            <p class="seccion-titulo">Sistema</p>
            <div class="flex justify-content-center" v-if="tienePartidaLista">
              
              <div class="modo-switch mb-3">
                <button
                  id="semiBtn"
                  type="button"
                  @click="mesaActualizarModoJuego(props.mesa.id,'semi_automatica')"
                  :class="[
                    'modo-btn btn-semiautomatico',
                    modoJuego === 'semi_automatica' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                  ]"
                >
                  Semiautomática
                </button>

                <button
                  id="autoBtn"
                  type="button"
                  @click="mesaActualizarModoJuego(props.mesa.id,'manual')"
                  :class="[
                    'modo-btn btn-manual',
                    modoJuego === 'manual' ? 'modo-btn-activo' : 'modo-btn-inactivo'
                  ]"
                >
                  Manual
                </button>
              </div>
            </div>
          
            
          </div>
          
        </div>



        <Mesa_ganadores  :detallesMesa="detallesMesa"  :partidaActual="partidaActual"   > </Mesa_ganadores> 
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

$color-gray: #616161;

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
  // grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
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
  min-height: 120px;
  padding: 0.65rem 0.85rem;
  border-radius: 5px;
  color: $color-texto;
  font-weight: 800;
  background-color: #ffffff;
  text-transform: uppercase;
  font-size: 1rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}
.invisible-button {
  visibility: hidden;
  pointer-events: none; 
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

.info-jugador{
  color: $color-gray !important;
  font-weight: 800;
  text-transform: none !important;
  font-size: 1rem;
  // text-transform: uppercase;
  // font-style: italic;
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
  font-size: 1rem;
  min-height:140px;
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
