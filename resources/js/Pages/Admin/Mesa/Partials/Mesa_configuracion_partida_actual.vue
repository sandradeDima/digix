<script setup>
import { ref, onMounted, watch,computed,onUnmounted } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Mesa_ganadores from "./Mesa_ganadores.vue";
import { router } from "@inertiajs/vue3";
import { PARTIDA_STATES,MODO_JUEGO_PARTIDA,ESTADO_ACCIONES,ESTADO_GENERAL,ESTADO_RONDA } from "@/Pages/Utils/partidaStates";
import { usePartidaActions } from '@/composables/usePartidaActions';
import CancelButton from "@/Components/CancelButton.vue";
import ButtonGeneral from "@/Components/ButtonGeneral.vue";



const props = defineProps({
  mesa: Object,
  partidaActual: Object,
  detallesMesa: Object,
  rondas: Array,
  
});

const title = "Configuracion Partida Actual";
const modoJuego = ref("semi_automatica");
const accionEnProceso = ref(null);

const paginaControlPartida = ref(1);

const reloadPage = () => router.get(route("mesa.configuracion_partida_actual", props.mesa.slug));
const { apiCall } = usePartidaActions(reloadPage);


const jugadores_partida = computed(() => props.partidaActual?.jugadores || []);
const estadoActual = computed(() => props.partidaActual?.estado_partida);
const rondas_partida = computed(() => props.rondas || []);

function activarSemiAutomatica() {
  modoJuego.value = MODO_JUEGO_PARTIDA.SEMI_AUTOMATICA;
}

function activarManual() {
  modoJuego.value = MODO_JUEGO_PARTIDA.MANUAL;
}

function activarAutomatica() {
  modoJuego.value = MODO_JUEGO_PARTIDA.AUTOMATICA;
}

const controlesVisibles = computed(() => {
    const estadosProhibidos = [
        PARTIDA_STATES.PAUSADA,
        PARTIDA_STATES.ESPERANDO_INICIO,
        PARTIDA_STATES.CERRADA,
        PARTIDA_STATES.ESPERANDO_GANADOR,
        PARTIDA_STATES.FINALIZADA,
    ];
    return props.partidaActual && !estadosProhibidos.includes(estadoActual.value);
});

const puedeIniciarPartida = computed(() => {
    if (!props.partidaActual) return true;
    return props.partidaActual.estado === PARTIDA_STATES.ESPERANDO_INICIO;
});
const esModoManual = computed(() => modoJuego.value === MODO_JUEGO_PARTIDA.MANUAL);

const tieneMesaActiva = computed(() => {
    return props.mesa !== null && props.mesa !== undefined;
});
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
const tienePartidaFinalizada = computed(()=>{
    let estado_finalizado= props.partidaActual?.estado_partida === PARTIDA_STATES.FINALIZADA ||
        props.partidaActual?.estado_partida === PARTIDA_STATES.ESPERANDO_GANADOR;
        if(estado_finalizado){
        paginaControlPartida.value = 2;
    }
  return estado_finalizado;

})


function validar_respuesta(data) {
  if (data.code === 200 && data.status === "success") {
    return true;
  }
  return false;
}


function sincronizarModoDesdeMesa(modoJuegoMesa) {
  if (modoJuegoMesa === MODO_JUEGO_PARTIDA.SEMI_AUTOMATICA) {
    activarSemiAutomatica();
    return;
  }
  if (modoJuegoMesa === MODO_JUEGO_PARTIDA.MANUAL) {
    activarManual();
  }
   if (modoJuegoMesa === MODO_JUEGO_PARTIDA.AUTOMATICA) {
    activarAutomatica();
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

async function confirmarConfirmacionCambioModo() {
  const titulo = "¿Está seguro de cambiar el modo de juego?";
  const mensaje = "Podras volver a cambiar el modo de juego mas adelante si lo deseas.";
  return await Sweetpage_message.accion_message_confirmation(titulo,mensaje);
}

function partidaEnCurso() {
  return ['activa', 'pausada'].includes(props.partidaActual?.estado_partida);
}


const ejecutarAccion = async (url, titulo, mensaje = 'No podras revertir esto!') => {
    const confirmado = await Sweetpage_message.accion_message_confirmation(titulo, mensaje);
    if (confirmado) {
        await apiCall(url, { mesa_id: props.mesa.id });
    }
};
const ejecutarAccionSinConfirmacion = async (url, data = {}) => {
    await apiCall(url, data);
};

const iniciarPartida = () => ejecutarAccion("/admin/iniciar_partida", "¿Está seguro de iniciar la partida?");
const avanzarRonda = () => ejecutarAccion("/admin/partida_avanzar_ronda", "Está seguro de comenzar una nueva ronda?");
const pasarTurnoJugador = () => ejecutarAccionSinConfirmacion("/admin/pasar_turno_jugador", { mesa_id: props.mesa.id });
const retrocederTurnoJugador = () => ejecutarAccionSinConfirmacion("/admin/retroceder_turno_jugador", { mesa_id: props.mesa.id });
const ejecutarTimerJugadorTurno = () => ejecutarAccion("/admin/ejecutar_timer_jugador_turno", "¿Está seguro de iniciar el cronómetro para el jugador?");
const iniciarNuevaPartida = () => ejecutarAccion("/admin/iniciar_partida_nueva", "¿Está seguro de iniciar una nueva partida?","No podras revertir esto!");
const pausarYReanudarPartida = () => apiCall("/admin/pausar_partida", { mesa_id: props.mesa.id });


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
  return rondas_partida.value.find(r => r.estado_ronda === ESTADO_RONDA.EN_CURSO);
});

const pasarSiguienteRonda = computed(() => {
  if (!rondaActual.value) return null;

  const nroSiguiente = Number(rondaActual.value.nro_ronda) + 1;
  
  const siguiente = rondas_partida.value.find(r => Number(r.nro_ronda) === nroSiguiente);
  
  return siguiente; 
});

const accionesNoValidas = [
  null,
  ESTADO_ACCIONES.SMALL_BLIND,
  ESTADO_ACCIONES.BIG_BLIND,
];


const todosJugaronRonda = computed(() => {
  if (!rondaActual.value) return true;
  if (!jugadores_partida.value?.length) return true;

  const jugadoresEnMesa = jugadores_partida.value.filter(
    j => j.estado_jugador === ESTADO_GENERAL.ACTIVO
  );

  const jugadoresPorActuar = jugadoresEnMesa.filter(
    j =>
      j.accion_ronda !== ESTADO_ACCIONES.RETIRARSE &&
      j.accion_ronda !== ESTADO_ACCIONES.ALL_IN
  );

  if (jugadoresPorActuar.length === 0) return true;

  const maxApuesta = Math.max(
    ...jugadoresEnMesa.map(j => Number(j.apuesta_ronda) || 0)
  );

    return jugadoresPorActuar.every(j => {
    const yaActuo =
      !accionesNoValidas.includes(j.accion_ronda);

    return yaActuo &&
      Number(j.apuesta_ronda) === maxApuesta;
  });
});


// const todosJugaronRonda = computed(() => {
//   if (!rondaActual.value) return true;
//   if (!jugadores_partida.value || jugadores_partida.value.length === 0) return true;

//   const jugadoresEnMesa = jugadores_partida.value.filter(j => j.estado_jugador === ESTADO_GENERAL.ACTIVO);

//   const jugadoresPorActuar = jugadoresEnMesa.filter(j => 
//     j.accion_ronda !== ESTADO_ACCIONES.RETIRARSE && j.accion_ronda !==  ESTADO_ACCIONES.ALL_IN
//   );

//   if (jugadoresPorActuar.length === 0) return true;

//   const maxApuesta = Math.max(...jugadoresEnMesa.map(j => Number(j.apuesta_ronda) || 0));

//   return jugadoresPorActuar.every(j => 
//     j.accion_ronda !== null && Number(j.apuesta_ronda) === maxApuesta
//   );
// });

const rondaSiguienteActiva = computed(() => {
  return !todosJugaronRonda.value;
});

const jugadorRealizoAccion = computed(() => {
  if (!jugadorTurno.value) return false;

  return !accionesNoValidas.includes(
    jugadorTurno.value.accion_ronda
  );

  // return !!jugadorTurno.value && jugadorTurno.value.accion_ronda !== null;
});

const esInicioDeRonda = computed(() => {
  if (!jugadores_partida.value || jugadores_partida.value.length === 0) return true;
  return jugadores_partida.value
    .filter(j => j.estado_jugador === ESTADO_GENERAL.ACTIVO)
    .every(j => j.accion_ronda === null || 
    j.accion_ronda === ESTADO_ACCIONES.SMALL_BLIND || 
    j.accion_ronda ===  ESTADO_ACCIONES.BIG_BLIND );
});

const jugadorSinAccion = computed(() => {
  if (!rondaActual.value) return false;
  const jugadoresEnMesa = jugadores_partida.value.filter(j => j.estado_jugador === ESTADO_GENERAL.ACTIVO);
  const maxApuesta = Math.max(...jugadoresEnMesa.map(j => Number(j.apuesta_ronda) || 0));
  console.log('maxApuesta',maxApuesta);
  const hayJugadorConAccionPendiente = jugadoresEnMesa.some(j => 
    j.accion_ronda === null || Number(j.apuesta_ronda) <= maxApuesta
  );

  return !esInicioDeRonda.value && hayJugadorConAccionPendiente;
});

function visitarPaginaControlInicio() {
  paginaControlPartida.value = 1;
}

function visitarPaginaControlResultados() {
  paginaControlPartida.value = 2;
}
onMounted(() => {
  console.log("Props mesa on mounted", props.mesa);
    window.Echo.channel(`channel-mesa-${props.mesa.id}`)
        .listen('.match_updated', (e) => {
            console.log("Evento recibido:", e);
            actualizarDatosEvento();

        }).listenToAll((event, data) => {
        console.log('EVENTO:', event, data);
    });

      sincronizarModoDesdeMesa(props.mesa?.modo_juego);
});

const actualizarDatosEvento = () => {
  router.reload({
    only: ['partidaActual', 'detallesMesa', 'mesa', 'rondas'],
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      console.log("Información de partida y mesa actualizada desde el servidor");
    }
  });
};

onUnmounted(() => {
    window.Echo.leave(`channel-mesa-${props.mesa.id}`);
});


</script>

<template>
  <AppLayout :title="title">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight ">{{ title }}</h2>
    </template>

    <div class="card">
      <div
        class="card-header bg-default p-3 p-0 m-0 text-white"
        style="
          background: #1f2937;
          background: linear-gradient(
            90deg,
            rgba(31, 41, 55, 1) 0%,
            rgba(0, 0, 0, 0.57) 100%
          );
        "
      >
      <div class="d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0 ml-2">
          Configuración y control de la partida
        </h3>
        
         <div class="flex justify-end">
              <ButtonGeneral v-if="tienePartidaFinalizada" @click="visitarPaginaControlInicio"><i class="fas fa-reply"></i> Página de control</ButtonGeneral>
              <CancelButton :href="route('mesa.listar')" class="ml-2">
                <i class="fas fa-reply"></i> &nbsp; Salir
              </CancelButton>
          </div>
        
      </div>
      </div>

      <div class="card-body">
        <div class="config-layout" v-if="paginaControlPartida==1">
          <div class="acciones-panel" v-if="controlesVisibles">
            
            <p class="seccion-titulo">Acciones de partida</p>
            <div class="acciones-grid">

              <button
                v-if="rondaSiguienteActiva"
                type="button"
                class="btn-accion btn-rojo-borde"
                @click="ejecutarTimerJugadorTurno(props.mesa.id)"
              >
                <i class="fas fa-clock mr-2"></i>
                Iniciar Reloj
                <span class="info-jugador">
                 Para: {{ jugadorTurno?.username || 'Esperando...' }}
                </span>
              </button>
              
              
              <button
                v-if="rondaSiguienteActiva && !esInicioDeRonda"
                type="button"
                class="btn-accion btn-verde-borde"
                @click="retrocederTurnoJugador(props.mesa.id)"
                 :class="{ 'invisible-button': !esModoManual }"
              >
                <i class="fas fa-backward mr-2"></i>
                Retroceder Turno
                <span class="info-jugador">
                  Anterior: {{ pasarAnteriorTurnoJugador?.username}}
                </span>
              </button>
              <button
                v-if="rondaSiguienteActiva && jugadorRealizoAccion"
                type="button"
                class="btn-accion btn-verde-borde"
                @click="pasarTurnoJugador(props.mesa.id)"
                :class="{ 'invisible-button': !esModoManual }"
              >
                <i class="fas fa-forward mr-2"></i>
                Pasar Turno
                <span class="info-jugador">
                  Siguiente: {{ pasarSigTurnoJugador?.username}}
                </span>
              </button>

              


              <button
                type="button"
                class="btn-accion btn-amarillo-borde"
                @click="avanzarRonda(props.mesa.id)"
                v-if="todosJugaronRonda"
                :disabled="!todosJugaronRonda"
                :title="!todosJugaronRonda ? 'Todos los jugadores deben completar su apuesta' : ''"
              >
              <i class="fas fa-forward mr-2"></i>
                Sig. Ronda
                <span class="info-jugador">
                 Ronda: {{ pasarSiguienteRonda?.nombre || 'Finalizar' }}
                </span>
              </button>


            </div>
          </div>

          <div class="modo-panel" >
           
            <div class="acciones-grid mb-3">

                <button 
                v-if="puedeIniciarPartida"
                type="button"
                class="btn-accion btn-disenio btn-verde-borde" 
                @click="iniciarPartida(props.mesa?.id)">
                  <i class="fas fa-play mr-2"></i>
                    Iniciar Partida
                </button>
                
              <button  v-if="tienePartidaActiva || tienePartidaPausada"
                type="button"
                class="btn-accion btn-azul-borde"
                :disabled="accionEnProceso === 'pausar_partida'"
                @click="pausarYReanudarPartida"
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
                Iniciar Nueva Partida
              </button>
      
            </div>
            
            <p class="seccion-titulo">Sistema</p>
            <div class="flex justify-content-center" v-if="tieneMesaActiva">
              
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

          <div class="flex justify-end mt-4">
            <ButtonGeneral v-if="paginaControlPartida==1 && tienePartidaFinalizada" @click="visitarPaginaControlResultados"   > Ingresar resultados</ButtonGeneral>
          </div>
          
        </div>
        <div v-if="paginaControlPartida == 2 && tienePartidaFinalizada ">
            <Mesa_ganadores
              :detallesMesa="detallesMesa"
              :partidaActual="partidaActual"
              @volver-control-inicio="visitarPaginaControlInicio"
            />

           
        
        </div>
      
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
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 0.75rem;
}
.btn-disenio{
  min-height: 80px;
  padding: 0.65rem 0.85rem;

  text-transform: uppercase;
  font-size: 0.8rem;
  border-radius: 5px;
  // height: fit-content;
}
.btn-accion {
  min-height: 100px;
  padding: 0.65rem 0.85rem;
  border-radius: 5px;
  color: $color-texto;
  font-weight: 800;
  background-color: #ffffff;
  text-transform: uppercase;
  font-size: 0.9rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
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
  margin-top: 0.1rem;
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
  font-size: 0.9rem;
  min-height: 100px;
  min-width: 140px;
  letter-spacing: 1px;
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
  .btn-accion {
    min-height: 50px;
    font-size: 0.7rem;
    padding: 0.4rem;
  }
  .info-jugador {
    font-size: 0.6rem;
    padding: 0rem;
  }
}

@media (max-width: 640px) {
  .acciones-grid {
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 0.5rem;
  }

  .btn-accion {
    min-height: 80px;
    font-size: 0.8rem;
    padding: 0.2rem;
  }

  .info-jugador {
    font-size: 0.75rem;
  }

  .modo-btn {
    min-height: 80px;
    min-width: 120px;
    font-size: 0.8rem;
    letter-spacing: 0;
  }
}

@media (max-width: 480px) {
  .modo-switch {
    display: flex;
    flex-direction: column;
    width: 100%;
  }

  .modo-btn {
    width: 100%;
    min-height: 60px;
    border-radius: 4px !important;
    margin-bottom: 2px;
  }
}
</style>
