<script setup>
import { computed, reactive, onMounted, onBeforeUnmount, ref } from "vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
const props = defineProps({
 
  detallesMesa: Object,
  partidaActual: Object,

  
});
 
const asientosBase = [
  // Orden fijo: izquierda -> derecha en la parte superior y luego en sentido horario.
  {
    lado: "left",
    panelPosClass: "top-[4%] left-[2%] sm:top-[8%] sm:left-[6%]",
    fichasPos: { top: "34%", left: "23%" },
  },
  {
    lado: "left",
    panelPosClass: "top-[1.5%] left-[29%] sm:top-[5%] sm:left-[30%]",
    fichasPos: { top: "29%", left: "41%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[1.5%] right-[29%] sm:top-[5%] sm:right-[30%]",
    fichasPos: { top: "29%", right: "41%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[4%] right-[2%] sm:top-[8%] sm:right-[6%]",
    fichasPos: { top: "34%", right: "23%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[23%] right-[0.6%] sm:top-[24%] sm:right-[3.5%]",
    fichasPos: { top: "41%", right: "18%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[47%] right-[0.6%] sm:top-[48%] sm:right-[3.5%]",
    fichasPos: { top: "52%", right: "18%" },
  },
  {
    lado: "right",
    panelPosClass: "bottom-[4%] right-[2%] sm:bottom-[8%] sm:right-[6%]",
    fichasPos: { bottom: "34%", right: "23%" },
  },
  {
    lado: "left",
    panelPosClass: "bottom-[4%] left-[2%] sm:bottom-[8%] sm:left-[6%]",
    fichasPos: { bottom: "34%", left: "23%" },
  },
  {
    lado: "left",
    panelPosClass: "top-[47%] left-[0.6%] sm:top-[48%] sm:left-[3.5%]",
    fichasPos: { top: "52%", left: "18%" },
  },
  {
    lado: "left",
    panelPosClass: "top-[23%] left-[0.6%] sm:top-[24%] sm:left-[3.5%]",
    fichasPos: { top: "41%", left: "18%" },
  },
  {
    lado: "left",
    panelPosClass: "top-[14%] left-[3%] sm:top-[17%] sm:left-[8%]",
    fichasPos: { top: "37%", left: "21%" },
  },
  {
    lado: "right",
    panelPosClass: "top-[14%] right-[3%] sm:top-[17%] sm:right-[8%]",
    fichasPos: { top: "37%", right: "21%" },
  },
];

function getStableJugadorId(jugador, fallback) {
  const rawId = jugador?.id ?? jugador?.user_id ?? fallback + 1;
  const numero = Number(rawId);
  return Number.isFinite(numero) ? numero : String(rawId);
}

function formatSaldo(saldo) {
  if (saldo == null || saldo === "") return "$0";
  if (typeof saldo === "string") return saldo.startsWith("$") ? saldo : `$${saldo}`;
  return `$${saldo}`;
}

function formatMonto(monto) {
  const numero = Number(monto) || 0;
  return Number.isInteger(numero) ? `${numero}` : numero.toFixed(2);
}

const jugadoresPartidaActual = computed(() => {
  if (Array.isArray(props.partidaActual?.partida?.jugadores)) {
    return props.partidaActual.partida.jugadores;
  }
  return Array.isArray(props.partidaActual?.jugadores)
    ? props.partidaActual.jugadores
    : [];
});

const ganadoresPartidaActual = computed(() => {
  if (Array.isArray(props.partidaActual?.partida?.ganadores)) {
    return props.partidaActual.partida.ganadores;
  }
  return Array.isArray(props.partidaActual?.ganadores)
    ? props.partidaActual.ganadores
    : [];
});

const ganadorIdsPartidaActual = computed(() => {
  return new Set(
    ganadoresPartidaActual.value
      .map((ganador) => ganador?.user_id ?? ganador?.user?.id)
      .filter((id) => id != null)
      .map((id) => String(id))
  );
});

const asientos = computed(() => {
  const jugadoresOriginales = jugadoresPartidaActual.value;
  const ganadorIds = ganadorIdsPartidaActual.value;

  const jugadoresOrdenados = [...jugadoresOriginales]
    .map((jugador, index) => ({
      jugador,
      indexOriginal: index,
      posicionSilla: Number(jugador?.posicion_silla),
      stableId: getStableJugadorId(jugador, index),
    }))
    .sort((a, b) => {
      const aTieneSilla = Number.isInteger(a.posicionSilla) && a.posicionSilla > 0;
      const bTieneSilla = Number.isInteger(b.posicionSilla) && b.posicionSilla > 0;

      if (aTieneSilla && bTieneSilla && a.posicionSilla !== b.posicionSilla) {
        return a.posicionSilla - b.posicionSilla;
      }
      if (aTieneSilla !== bTieneSilla) {
        return aTieneSilla ? -1 : 1;
      }

      if (typeof a.stableId === "number" && typeof b.stableId === "number" && a.stableId !== b.stableId) {
        return a.stableId - b.stableId;
      }

      const compTexto = String(a.stableId).localeCompare(String(b.stableId));
      if (compTexto !== 0) return compTexto;
      return a.indexOriginal - b.indexOriginal;
    });

  return jugadoresOrdenados.map(({ jugador }, index) => {
    const seat = asientosBase[index % asientosBase.length];
    const jugadorId = jugador?.user_id ?? jugador?.id ?? index + 1;
    const jugadorIdTexto = String(jugador?.user_id ?? jugador?.id ?? "");
    return {
      id: jugadorId,
      nombre: jugador?.username ?? jugador?.name ?? `Player ${index + 1}`,
      saldo: formatSaldo(jugador?.saldo),
      esTurno: Number(jugador?.es_turno) === 1,
      esGanador: jugadorIdTexto !== "" && ganadorIds.has(jugadorIdTexto),
      lado: seat.lado,
      panelPosClass: seat.panelPosClass,
      fichasPos: seat.fichasPos,
    };
  });
});

const pozos = computed(() => {
  const listaPozos = Array.isArray(props.partidaActual?.pozos)
    ? props.partidaActual.pozos
    : [];
  const listaJugadores = jugadoresPartidaActual.value;
  const nombreJugadorPorId = new Map(
    listaJugadores.map((jugador, index) => {
      const jugadorId = jugador?.id ?? jugador?.user_id ?? index + 1;
      const nombre = jugador?.username ?? jugador?.name ?? `Jugador ${index + 1}`;
      return [String(jugadorId), nombre];
    })
  );

  return listaPozos.map((pozo, index) => {
    const jugadoresElegibles = Array.isArray(pozo?.jugadores_elegibles)
      ? pozo.jugadores_elegibles
      : [];

    const nombresElegibles = jugadoresElegibles
      .map((jugadorElegible, elegibleIndex) => {
        if (jugadorElegible?.name) return jugadorElegible.name;
        if (jugadorElegible?.username) return jugadorElegible.username;

        const elegibleId = jugadorElegible?.user_id ?? jugadorElegible?.id;
        if (elegibleId != null) {
          return nombreJugadorPorId.get(String(elegibleId)) ?? `Jugador #${elegibleId}`;
        }

        return `Jugador ${elegibleIndex + 1}`;
      })
      .filter(Boolean)
      .join(" | ");

    const monto = pozo?.monto ?? 0;
    const detalle = nombresElegibles
      ? `${nombresElegibles} - $${monto}`
      : `$${monto}`;

    return {
      id: pozo?.pot_id ?? index + 1,
      titulo: `Pozo ${index + 1}`,
      detalle,
      monto,
      jugadoresElegibles: nombresElegibles.split(" | ").filter(Boolean),
      jugadoresElegiblesCount: jugadoresElegibles.length,
    };
  });
});

const splitThreshold = 60;
const splitModeByPozo = reactive({});
const splitAssignments = reactive({});
const gestureStates = new Map();
const asientoRefs = new Map();
const dropPulseByAsiento = reactive({});
const dropPulseTimeouts = new Map();
const snapTimeout = ref(null);
const repartiendoSaldos = ref(false);
let globalDragListenersBound = false;
const bodyDragLockState = {
  active: false,
  touchAction: "",
  userSelect: "",
  cursor: "",
};

const dragState = reactive({
  active: false,
  phase: "idle",
  pointerId: null,
  pointerType: "",
  sourceEl: null,
  pozoId: null,
  cardKey: null,
  cardTitulo: "",
  cardDetalle: "",
  x: 0,
  y: 0,
  width: 0,
  height: 0,
  offsetX: 0,
  offsetY: 0,
  snapFromX: 0,
  snapFromY: 0,
  snapToX: 0,
  snapToY: 0,
  hoveredAsientoId: null,
});

const estadoPartidaActualNormalizado = computed(() =>
  String(
    props.partidaActual?.estado_partida
    ?? props.partidaActual?.partida?.estado_partida
    ?? ""
  )
    .toLowerCase()
    .trim()
);

const esperandoGanador = computed(
  () => estadoPartidaActualNormalizado.value === "esperando_ganador"
);

const partidaIdActual = computed(() =>
  Number(props.partidaActual?.id ?? props.partidaActual?.partida?.id ?? 0)
);

const mesaIdActual = computed(() =>
  Number(
    props.detallesMesa?.id
    ?? props.partidaActual?.mesa_id
    ?? props.partidaActual?.partida?.mesa_id
    ?? props.detallesMesa?.mesa_id
    ?? 0
  )
);

function getGestureState(pozoId) {
  if (!gestureStates.has(pozoId)) {
    gestureStates.set(pozoId, {
      pointers: new Map(),
      initialDistance: null,
      splitLocked: false,
    });
  }

  return gestureStates.get(pozoId);
}

function getDistance(pointA, pointB) {
  const dx = pointA.x - pointB.x;
  const dy = pointA.y - pointB.y;
  return Math.hypot(dx, dy);
}

function getPozoCloneCount(pozo) {
  const totalElegibles = Number(pozo?.jugadoresElegiblesCount)
    || (Array.isArray(pozo?.jugadoresElegibles) ? pozo.jugadoresElegibles.length : 0);
  return Math.max(1, totalElegibles);
}

function hasJugadoresElegibles(pozo) {
  const totalElegibles = Number(pozo?.jugadoresElegiblesCount)
    || (Array.isArray(pozo?.jugadoresElegibles) ? pozo.jugadoresElegibles.length : 0);
  return totalElegibles > 0;
}

function clearPozoAssignments(pozoId) {
  const prefix = `${pozoId}-clone-`;
  Object.keys(splitAssignments).forEach((key) => {
    if (key.startsWith(prefix)) {
      delete splitAssignments[key];
    }
  });
}

function triggerSplit(pozo) {
  if (!pozo?.id) return;
  if (!hasJugadoresElegibles(pozo)) return;
  splitModeByPozo[pozo.id] = true;
}

function showOriginal(pozoId) {
  splitModeByPozo[pozoId] = false;
  clearPozoAssignments(pozoId);
}

function togglePozoCard(pozo, card) {
  if (card?.isClone) {
    showOriginal(pozo?.id);
    return;
  }
  triggerSplit(pozo);
}

function triggerSplitById(pozoId) {
  const pozo = pozos.value.find((item) => item.id === pozoId);
  if (!pozo) return;
  triggerSplit(pozo);
}

function onPointerDown(pozoId, event) {
  const state = getGestureState(pozoId);
  state.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

  if (state.pointers.size === 2) {
    const [pointA, pointB] = Array.from(state.pointers.values());
    state.initialDistance = getDistance(pointA, pointB);
  }

  event.currentTarget?.setPointerCapture?.(event.pointerId);
}

function onPointerMove(pozoId, event) {
  const state = getGestureState(pozoId);
  if (!state.pointers.has(event.pointerId)) return;

  state.pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
  if (state.pointers.size !== 2) return;

  const [pointA, pointB] = Array.from(state.pointers.values());
  const currentDistance = getDistance(pointA, pointB);

  if (state.initialDistance == null) {
    state.initialDistance = currentDistance;
    return;
  }

  const expandedDistance = currentDistance - state.initialDistance;
  if (expandedDistance >= splitThreshold && !state.splitLocked) {
    triggerSplitById(pozoId);
    state.splitLocked = true;
  }
}

function onPointerUp(pozoId, event) {
  const state = getGestureState(pozoId);
  state.pointers.delete(event.pointerId);
  event.currentTarget?.releasePointerCapture?.(event.pointerId);

  if (state.pointers.size < 2) {
    state.initialDistance = null;
  }

  // Desbloquea cuando termina el gesto completo para evitar disparos repetidos.
  if (state.pointers.size === 0) {
    state.splitLocked = false;
  }
}

function idsMatch(a, b) {
  return String(a) === String(b);
}

function setAsientoRef(asientoId, el) {
  if (el) {
    asientoRefs.set(asientoId, el);
    return;
  }
  asientoRefs.delete(asientoId);
}

function getHoveredAsientoId(clientX, clientY) {
  const hoverPadding = 16;
  for (const asiento of asientos.value) {
    const panel = asientoRefs.get(asiento.id);
    if (!panel) continue;

    const rect = panel.getBoundingClientRect?.();
    if (!rect) continue;

    const withinHorizontal = clientX >= rect.left - hoverPadding && clientX <= rect.right + hoverPadding;
    const withinVertical = clientY >= rect.top - hoverPadding && clientY <= rect.bottom + hoverPadding;
    if (withinHorizontal && withinVertical) {
      return asiento.id;
    }
  }

  return null;
}

function updateHoveredAsiento(clientX, clientY) {
  dragState.hoveredAsientoId = getHoveredAsientoId(clientX, clientY);
}

function clearSnapTimeout() {
  if (!snapTimeout.value) return;
  clearTimeout(snapTimeout.value);
  snapTimeout.value = null;
}

function lockBodyForDrag() {
  if (typeof document === "undefined" || bodyDragLockState.active) return;
  const body = document.body;
  if (!body) return;

  bodyDragLockState.touchAction = body.style.touchAction;
  bodyDragLockState.userSelect = body.style.userSelect;
  bodyDragLockState.cursor = body.style.cursor;
  bodyDragLockState.active = true;

  body.style.touchAction = "none";
  body.style.userSelect = "none";
  body.style.cursor = dragState.pointerType === "mouse" ? "grabbing" : body.style.cursor;
}

function unlockBodyAfterDrag() {
  if (typeof document === "undefined" || !bodyDragLockState.active) return;
  const body = document.body;
  if (!body) return;

  body.style.touchAction = bodyDragLockState.touchAction;
  body.style.userSelect = bodyDragLockState.userSelect;
  body.style.cursor = bodyDragLockState.cursor;
  bodyDragLockState.active = false;
}

function bindGlobalDragListeners() {
  if (typeof window === "undefined" || globalDragListenersBound) return;

  window.addEventListener("pointermove", onCardDragMove, { passive: false });
  window.addEventListener("pointerup", endCardDrag, { passive: false });
  window.addEventListener("pointercancel", cancelCardDrag, { passive: false });
  globalDragListenersBound = true;
}

function unbindGlobalDragListeners() {
  if (typeof window === "undefined" || !globalDragListenersBound) return;

  window.removeEventListener("pointermove", onCardDragMove);
  window.removeEventListener("pointerup", endCardDrag);
  window.removeEventListener("pointercancel", cancelCardDrag);
  globalDragListenersBound = false;
}

function updateDragPosition(clientX, clientY) {
  if (dragState.pointerType === "touch") {
    dragState.x = clientX - dragState.width / 2;
    dragState.y = clientY - dragState.height - 14;
    return;
  }

  dragState.x = clientX + 14;
  dragState.y = clientY + 14;
}

function stopDragTracking() {
  if (dragState.sourceEl && dragState.pointerId != null) {
    try {
      dragState.sourceEl.releasePointerCapture?.(dragState.pointerId);
    } catch {
      // Ignora casos donde el puntero ya no esta capturado por el elemento.
    }
  }
  dragState.pointerId = null;
  dragState.sourceEl = null;
  unbindGlobalDragListeners();
  unlockBodyAfterDrag();
}

function resetDragState() {
  stopDragTracking();
  dragState.active = false;
  dragState.phase = "idle";
  dragState.pointerId = null;
  dragState.pointerType = "";
  dragState.sourceEl = null;
  dragState.pozoId = null;
  dragState.cardKey = null;
  dragState.cardTitulo = "";
  dragState.cardDetalle = "";
  dragState.x = 0;
  dragState.y = 0;
  dragState.width = 0;
  dragState.height = 0;
  dragState.offsetX = 0;
  dragState.offsetY = 0;
  dragState.snapFromX = 0;
  dragState.snapFromY = 0;
  dragState.snapToX = 0;
  dragState.snapToY = 0;
  dragState.hoveredAsientoId = null;
}

function triggerDropPulse(asientoId) {
  dropPulseByAsiento[asientoId] = true;

  const existingTimeout = dropPulseTimeouts.get(asientoId);
  if (existingTimeout) {
    clearTimeout(existingTimeout);
  }

  const timeoutId = setTimeout(() => {
    dropPulseByAsiento[asientoId] = false;
    dropPulseTimeouts.delete(asientoId);
  }, 620);

  dropPulseTimeouts.set(asientoId, timeoutId);
}

function buildAsignarGanadorPayload(targetAsientoId) {
  const partidaId = Number(props.partidaActual?.id ?? 0);
  const potId = Number(dragState.pozoId ?? 0);
  const userId = Number(targetAsientoId ?? 0);
  const mesaId = Number(props.detallesMesa?.id ?? props.partidaActual?.mesa_id ?? props.detallesMesa?.mesa_id ?? 0);

  if (partidaId <= 0 || potId <= 0 || userId <= 0 || mesaId <= 0) {
    return null;
  }

  return {
    partida_id: partidaId,
    pot_id: potId,
    user_id: userId,
    mesa_id: mesaId,
  };
}

async function asignarGanadorBoteDesdeDrop(targetAsientoId) {
  const payload = buildAsignarGanadorPayload(targetAsientoId);
  if (!payload) {
   /* console.warn("[DROP] no se pudo llamar asignar_ganador_bote: payload incompleto", {
      partida_id: props.partidaActual?.id ?? null,
      pot_id: dragState.pozoId ?? null,
      user_id: targetAsientoId ?? null,
      mesa_id: props.detallesMesa?.id ?? props.partidaActual?.mesa_id ?? null,
    }); */
    return;
  }

  const endpoint =
    typeof route === "function"
      ? route("partida.asignar_ganador_bote")
      : "/admin/asignar_ganador_bote";

  try {
    const response = await axios.post(endpoint, payload);
    /*console.log("[DROP] asignar_ganador_bote OK", {
      payload,
      response: response?.data ?? null,
    }); */

    
      if(response.data.status==='error'){
        Sweetpage_message.show_message_alert(false, response.data.message ?? 'Error al procesar la solicitud');
      }
  } catch (error) {
    console.error("[DROP] asignar_ganador_bote ERROR", {
      payload,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
      Sweetpage_message.show_message_alert(false, error?.response?.data ?? error?.message ??'Error al procesar la solicitud');
  }
}

async function repartirSaldos() {

  //console.log("Repartir saldos - partidaIdActual:", partidaIdActual.value, "mesaIdActual:", mesaIdActual.value, "esperandoGanador:", esperandoGanador.value, "repartiendoSaldos:", repartiendoSaldos.value);

  console.log("repartiendoSaldos.value",repartiendoSaldos.value);
  console.log("esperandoGanador.value",repartiendoSaldos.value);
  console.log("partidaIdActual.value",partidaIdActual.value);
  console.log("mesaIdActual.value",mesaIdActual.value);


  if (repartiendoSaldos.value) return;
  if (!esperandoGanador.value) return;
  if (partidaIdActual.value <= 0 || mesaIdActual.value <= 0) {
    Sweetpage_message.show_message_alert(false, "No se pudo confirmar ganadores: datos incompletos.");
    return;
  }

  const confirmar = await Sweetpage_message.accion_message_confirmation(
    "Estas seguro que deseas confirmar los ganadores y repartir los saldos a estos jugadores"
  );
  if (!confirmar) return;

  repartiendoSaldos.value = true;
  try {
    const endpoint =
      typeof route === "function"
        ? route("partida.repartir_saldos")
        : "/admin/repartir_saldos";

    const response = await axios.post(endpoint, {
      partida_id: partidaIdActual.value,
      mesa_id: mesaIdActual.value,
    });

    const status = String(response?.data?.status ?? response?.data?.estatus ?? "").toLowerCase().trim();
    const code = Number(response?.data?.code ?? response?.status ?? 0);
    const ok = status === "success" || code === 200;

    if (!ok) {
      Sweetpage_message.show_message_alert(false, response?.data?.message ?? "No se pudo repartir saldos.");
      return;
    }

    Sweetpage_message.show_message_alert(true, response?.data?.message ?? "Saldos repartidos correctamente.");
    window.location.reload();
  } catch (error) {
    Sweetpage_message.show_message_alert(
      false,
      error?.response?.data?.message ?? error?.message ?? "No se pudo repartir saldos."
    );
  } finally {
    repartiendoSaldos.value = false;
  }
}

function startCardDrag(pozo, card, event) {
  if (!card?.isClone) return;
  if (event.pointerType === "mouse" && event.button != null && event.button !== 0) return;

  const draggableEl = event.currentTarget;
  const rect = draggableEl?.getBoundingClientRect?.();
  if (!rect) return;

  clearSnapTimeout();

  dragState.active = true;
  dragState.phase = "dragging";
  dragState.pointerId = event.pointerId;
  dragState.pointerType = event.pointerType || "mouse";
  dragState.sourceEl = draggableEl;
  dragState.pozoId = pozo?.id ?? null;
  dragState.cardKey = card.key;
  dragState.cardTitulo = pozo?.titulo ?? "Pozo";
  dragState.cardDetalle = getPozoDetalle(pozo, card);
  dragState.width = rect.width;
  dragState.height = rect.height;
  dragState.offsetX = 0;
  dragState.offsetY = 0;
  updateDragPosition(event.clientX, event.clientY);
  updateHoveredAsiento(event.clientX, event.clientY);

  draggableEl?.setPointerCapture?.(event.pointerId);
  bindGlobalDragListeners();
  lockBodyForDrag();
  event.preventDefault();
  event.stopPropagation();
}

function onCardDragMove(event) {
  if (!dragState.active) return;
  if (dragState.pointerId !== event.pointerId) return;

  updateDragPosition(event.clientX, event.clientY);
  updateHoveredAsiento(event.clientX, event.clientY);

  event.preventDefault();
  event.stopPropagation();
}

function finishCardDrag(event, cancel = false) {
  if (!dragState.active) return;
  if (dragState.pointerId !== event.pointerId) return;

  stopDragTracking();

  if (cancel) {
    resetDragState();
    return;
  }

  const targetAsientoId = dragState.hoveredAsientoId;
  if (!targetAsientoId) {
    /*console.log("[DROP] fuera de jugador", {
      clone: {
        cardKey: dragState.cardKey,
        pozoId: dragState.pozoId,
        titulo: dragState.cardTitulo,
        detalle: dragState.cardDetalle,
      },
      pointer: { x: event.clientX, y: event.clientY },
    });
    */

    resetDragState();
    return;
  }

  // Jugador destino completo
  const jugadorDestino = asientos.value.find((a) => String(a.id) === String(targetAsientoId));

  // LOG cuando sueltas sobre jugador valido
  console.log("[DROP] clon soltado en jugador", {
    jugador: jugadorDestino, // id, nombre, saldo, etc.
    asientoId: targetAsientoId,
    clone: {
      cardKey: dragState.cardKey,
      pozoId: dragState.pozoId,
      titulo: dragState.cardTitulo,
      detalle: dragState.cardDetalle,
    },
    pointer: { x: event.clientX, y: event.clientY },
  });

  const targetEl = asientoRefs.get(targetAsientoId);
  const targetRect = targetEl?.getBoundingClientRect?.();
  if (!targetRect) {
    resetDragState();
    return;
  }

  void asignarGanadorBoteDesdeDrop(targetAsientoId);

  splitAssignments[dragState.cardKey] = targetAsientoId;
  triggerDropPulse(targetAsientoId);

  dragState.phase = "snapping";
  dragState.snapFromX = dragState.x;
  dragState.snapFromY = dragState.y;
  dragState.snapToX = targetRect.left + (targetRect.width - dragState.width) / 2;
  dragState.snapToY = targetRect.top + (targetRect.height - dragState.height) / 2;

  clearSnapTimeout();
  snapTimeout.value = setTimeout(() => {
    resetDragState();
    snapTimeout.value = null;
  }, 620);
}

function endCardDrag(event) {
  if (!dragState.active) return;
  finishCardDrag(event, false);
  event.preventDefault();
  event.stopPropagation();
}

function cancelCardDrag(event) {
  if (!dragState.active) return;
  finishCardDrag(event, true);
  event.preventDefault();
  event.stopPropagation();
}

function isDraggingCard(cardKey) {
  if (dragState.phase === "idle") return false;
  return dragState.cardKey === cardKey;
}

function isAsientoHovered(asientoId) {
  if (!dragState.active) return false;
  return idsMatch(dragState.hoveredAsientoId, asientoId);
}

function hasDropPulse(asientoId) {
  return Boolean(dropPulseByAsiento[asientoId]);
}

function getDragGhostStyle() {
  const left = dragState.phase === "snapping" ? dragState.snapToX : dragState.x;
  const top = dragState.phase === "snapping" ? dragState.snapToY : dragState.y;
  const scale = dragState.phase === "snapping" ? 0.92 : 1;

  return {
    left: "0px",
    top: "0px",
    width: `${dragState.width || 140}px`,
    transform: `translate3d(${left}px, ${top}px, 0) scale(${scale})`,
    opacity: dragState.phase === "snapping" ? "0.9" : "0.98",
    willChange: "transform",
    transition:
      dragState.phase === "snapping"
        ? "transform 620ms cubic-bezier(0.14, 0.95, 0.22, 1), opacity 620ms ease"
        : "none",
  };
}

function getDragTrailStyle() {
  const cardCenterFromX = dragState.snapFromX + dragState.width / 2;
  const cardCenterFromY = dragState.snapFromY + dragState.height / 2;
  const cardCenterToX = dragState.snapToX + dragState.width / 2;
  const cardCenterToY = dragState.snapToY + dragState.height / 2;

  const deltaX = cardCenterToX - cardCenterFromX;
  const deltaY = cardCenterToY - cardCenterFromY;
  const length = Math.max(8, Math.hypot(deltaX, deltaY));
  const angle = Math.atan2(deltaY, deltaX) * (180 / Math.PI);

  return {
    left: `${cardCenterFromX}px`,
    top: `${cardCenterFromY}px`,
    width: `${length}px`,
    transform: `rotate(${angle}deg)`,
    transformOrigin: "0 50%",
  };
}

function getAssignedAsientoName(cardKey) {
  const asientoId = splitAssignments[cardKey];
  if (!asientoId) return "";

  const asiento = asientos.value.find((item) => idsMatch(item.id, asientoId));
  return asiento?.nombre ?? "";
}

const assignedCountByAsiento = computed(() => {
  const totals = {};
  Object.values(splitAssignments).forEach((asientoId) => {
    const key = String(asientoId);
    totals[key] = (totals[key] || 0) + 1;
  });
  return totals;
});

function getAssignedCount(asientoId) {
  return assignedCountByAsiento.value[String(asientoId)] ?? 0;
}

function getPozoCards(pozo) {
  const pozoId = pozo?.id;
  if (!pozoId) return [];

  const isSplit = Boolean(splitModeByPozo[pozoId]);
  if (!isSplit) {
    return [
      {
        key: `${pozoId}-original`,
        index: 0,
        total: 1,
        isClone: false,
      },
    ];
  }

  const instances = getPozoCloneCount(pozo);
  return Array.from({ length: instances }, (_, index) => ({
    key: `${pozoId}-clone-${index}`,
    index,
    total: instances,
    isClone: true,
  })).filter((card) => !splitAssignments[card.key]); // Oculta clones que ya fueron asignados a un asiento
}

function getPozoDetalle(pozo, card) {
  if (!card?.isClone) return pozo?.detalle ?? "";

  const jugadoresElegibles = Array.isArray(pozo?.jugadoresElegibles)
    ? pozo.jugadoresElegibles
    : [];

  if (jugadoresElegibles.length === 0) return pozo?.detalle ?? "";

  const montoDividido = (Number(pozo?.monto) || 0) / jugadoresElegibles.length;
  const cloneIndex = Math.max(0, card?.index ?? 0);
  const nombreJugador = jugadoresElegibles[cloneIndex % jugadoresElegibles.length];

  return `${nombreJugador} - $${formatMonto(montoDividido)}`;
}

function getSplitOffset(index, total) {
  if (total <= 1) return "0px";
  const center = (total - 1) / 2;
  const delta = index - center;
  return `calc(${delta} * clamp(14px, 4vw, 28px))`;
}

 
onMounted(() => {
  console.log("partidaActual 2", props.partidaActual);
  console.log("detallesMesa 2", props.detallesMesa);
  
  
});  

onBeforeUnmount(() => {
  clearSnapTimeout();
  unbindGlobalDragListeners();
  unlockBodyAfterDrag();
  for (const timeoutId of dropPulseTimeouts.values()) {
    clearTimeout(timeoutId);
  }
  dropPulseTimeouts.clear();
});
</script>

<template>
  <div class="mt-4">
    <h2 class="mb-4 text-xl font-semibold text-slate-800">Ganadores</h2>
    <div class="mb-3">
      <button
          v-if="esperandoGanador"
        class="btn btn-warning   fw-bold text-dark min-w-[80px] sm:min-w-[40px]"
        type="button"
        :disabled="repartiendoSaldos"
        @click="repartirSaldos"
      >
        <i class="fas fa-check-circle mx-1"></i>
        {{ repartiendoSaldos ? "Confirmando..." : "Confirmar ganadores" }}
      </button>
    </div>

    <section class="rounded-xl bg-zinc-200/90 p-2.5 sm:p-5">
      <div
        class="relative mx-auto min-h-[520px] w-full max-w-[1020px] overflow-hidden rounded-2xl aspect-[5/6] sm:min-h-[420px] sm:aspect-[4/3] md:min-h-[360px] md:aspect-[16/10]"
      >
        <div
          class="absolute inset-[4%] rounded-[999px] bg-gradient-to-b from-zinc-900 via-zinc-800 to-zinc-950 p-[8px] shadow-[0_16px_35px_rgba(0,0,0,0.5)] sm:inset-[5%] sm:p-[10px]"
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
          :ref="(el) => setAsientoRef(asiento.id, el)"
          class="absolute z-30 transition-transform duration-200"
          :class="[asiento.panelPosClass, isAsientoHovered(asiento.id) ? 'z-40 scale-[1.03]' : '']"
        >
          <div class="relative">
            <div
              class="flex h-[128px] min-w-[140px] items-center rounded-md 
              border text-white shadow-md transition-all duration-300 sm:h-[100px] sm:min-w-[110px]"
              :class="[
                asiento.lado === 'right' ? 'justify-end pr-2.5 sm:pr-3' : 'justify-start pl-2.5 sm:pl-3',
                asiento.esTurno
                  ? 'animate-turn-glow border-emerald-300 bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-700 shadow-[0_0_0_2px_rgba(16,185,129,0.35),0_0_20px_rgba(16,185,129,0.55)]'
                  : 'border-zinc-700 bg-zinc-900',
                asiento.esGanador ? 'ring-2 ring-amber-300/85 border-amber-300/90 bg-gradient-to-r from-amber-950 via-amber-900 to-amber-800' : '',
                dragState.active ? 'ring-1 ring-cyan-100/60' : '',
                isAsientoHovered(asiento.id)
                  ? 'animate-drop-target border-emerald-100/95 shadow-[0_0_0_3px_rgba(110,231,183,0.45),0_0_28px_rgba(16,185,129,0.55)]'
                  : '',
                hasDropPulse(asiento.id) ? 'animate-drop-hit border-lime-200/95 ring-2 ring-lime-300/80' : '',
              ]"
            >
              <div :class="[asiento.lado === 'right' ? 'text-right' : 'text-left']" class="leading-tight pt-2">
                <p class="m-0 text-[9px] font-semibold sm:text-[11px]" :class="asiento.esGanador ? 'text-amber-100' : (asiento.esTurno ? 'text-emerald-50' : 'text-zinc-100')">
                  {{ asiento.nombre }}
                </p>
                <p v-if="asiento.esGanador" class="m-0 text-[7px] font-black uppercase tracking-[0.09em] text-amber-200 sm:text-[8px]">
                  Ganador
                </p>
                <!-----<p v-if="asiento.esTurno" class="m-0 text-[7px] font-black uppercase tracking-[0.08em] text-emerald-100 sm:text-[8px]">
                  EN TURNO
                </p> -->
                <p class="m-0 text-base font-black tracking-tight sm:text-xl">{{ asiento.saldo }}</p>
                <p v-if="getAssignedCount(asiento.id)" class="m-0 text-[7px] font-black uppercase tracking-[0.09em] text-lime-100 sm:text-[8px]">
                  +{{ getAssignedCount(asiento.id) }} pozo
                </p>
              </div>
            </div>
            <div
              v-if="isAsientoHovered(asiento.id)"
              class="absolute -bottom-2.5 left-1/2 -translate-x-1/2 rounded-full border border-emerald-100/90 bg-emerald-500 px-2 py-[1px] text-[7px] font-black uppercase tracking-[0.09em] text-white shadow-[0_0_14px_rgba(16,185,129,0.8)] sm:text-[8px]"
            >
              Suelta aqui
            </div>
            <div
              v-if="asiento.esTurno"
              class="absolute -top-2 left-1/2 -translate-x-1/2 rounded-full border border-emerald-300/70 bg-emerald-600 px-2 py-[1px] text-[7px] font-black uppercase tracking-[0.09em] text-white shadow-[0_0_12px_rgba(16,185,129,0.8)] sm:text-[8px]"
            >
              Turno
            </div>

            <div
              class="absolute top-1/2 h-7 w-7 -translate-y-1/2 rounded-full border-2 shadow transition-all duration-300 sm:h-10 sm:w-10"
              :class="[
                asiento.lado === 'right' ? '-left-3.5 sm:-left-4' : '-right-3.5 sm:-right-4',
                asiento.esTurno
                  ? 'animate-turn-chip border-emerald-300 bg-emerald-700 shadow-[0_0_15px_rgba(16,185,129,0.85)]'
                  : 'border-zinc-700 bg-zinc-800',
              ]"
            >
              <div class="relative flex h-full w-full items-center justify-center rounded-full" :class="asiento.esTurno ? 'bg-emerald-600' : 'bg-zinc-700'">
                <div
                  class="absolute top-[5px] h-2.5 w-2.5 rounded-full border sm:top-[7px] sm:h-3.5 sm:w-3.5"
                  :class="asiento.esTurno ? 'border-emerald-100' : 'border-zinc-300'"
                ></div>
                <div
                  class="absolute bottom-[4px] h-2 w-4 rounded-full border sm:bottom-[6px] sm:h-2.5 sm:w-5"
                  :class="asiento.esTurno ? 'border-emerald-100' : 'border-zinc-300'"
                ></div>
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
     
        </div>
             
        <div class="absolute inset-0 z-20 flex items-center justify-center px-2 sm:px-3">
          <div class="w-full max-w-[740px] pt-14 pb-14 sm:pt-8 sm:pb-8">


        

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 sm:gap-5">
              <div
                v-for="pozo in pozos"
                :key="pozo.id"
                class="group relative rounded-xl     from-white/55 via-white/35 to-white/20 p-2    sm:rounded-2xl sm:p-2.5"
                @pointerdown="onPointerDown(pozo.id, $event)"
                @pointermove="onPointerMove(pozo.id, $event)"
                @pointerup="onPointerUp(pozo.id, $event)"
                @pointercancel="onPointerUp(pozo.id, $event)"
              >
                <div
                  class="flex min-h-[96px] items-center justify-center overflow-visible rounded-lg  px-1 py-1.5 touch-none select-none sm:min-h-[130px] sm:rounded-xl sm:px-1.5 sm:py-2"
                >
                  <div
                    v-for="card in getPozoCards(pozo)"
                    :key="card.key"
                    v-show="!isDraggingCard(card.key)"
                    class="relative transition-transform duration-300 ease-out translate-x-[var(--split-x)]"
                    :class="card.isClone ? 'touch-none cursor-grab active:cursor-grabbing' : ''"
                    :style="{ '--split-x': getSplitOffset(card.index, card.total) }"
                    @pointerdown="startCardDrag(pozo, card, $event)"
                  >
                    <div
                      class="split-in w-[5.75rem] overflow-hidden rounded-lg border text-center shadow-[0_12px_24px_rgba(0,0,0,0.28)] sm:w-36 sm:rounded-xl"
                      :class="
                        card.isClone
                          ? 'border-cyan-200/90 bg-gradient-to-b from-cyan-50 via-white to-sky-100 ring-1 ring-cyan-200/70'
                          : 'border-white/80 bg-gradient-to-b from-white via-zinc-50 to-zinc-100 ring-1 ring-white/60'
                      "
                    >
                      <p
                        class="px-1 py-1 text-[9px] font-bold uppercase tracking-[0.07em] text-white sm:py-1.5 sm:text-xs sm:tracking-[0.1em]"
                        :class="card.isClone ? 'bg-gradient-to-r from-cyan-700 to-sky-700' : 'bg-zinc-900'"
                      >
                        {{ pozo.titulo }}
                        <span class="ml-1 opacity-90">{{ card.isClone ? `  ` : "Original" }}</span>
                      </p>
                      <p class="px-1.5 pb-1 pt-1.5 text-[10px] font-semibold text-zinc-800 sm:px-2 sm:pt-2 sm:text-sm">{{ getPozoDetalle(pozo, card) }}</p>
                      <p
                        v-if="card.isClone && getAssignedAsientoName(card.key)"
                        class="px-1.5 pb-0.5 text-[8px] font-black uppercase tracking-[0.08em] text-emerald-700 sm:px-2 sm:text-[9px]"
                      >
                        Entregado a {{ getAssignedAsientoName(card.key) }}
                      </p>
                      <div class="px-1.5 pb-1.5 pt-1 sm:px-2 sm:pb-2">
                        <button
                          v-if="card.isClone || hasJugadoresElegibles(pozo)"
                          type="button"
                          class="w-full rounded-md border py-0.5 text-[9px] font-bold uppercase tracking-[0.07em] transition hover:brightness-95 active:scale-[0.99] sm:py-1 sm:text-xs sm:tracking-[0.08em]"
                          :class="
                            card.isClone
                              ? 'border-cyan-300 bg-cyan-50 text-cyan-700'
                              : 'border-emerald-300 bg-emerald-50 text-emerald-700'
                          "
                          @pointerdown.stop.prevent="togglePozoCard(pozo, card)"
                          @click.stop="togglePozoCard(pozo, card)"
                        >
                          {{ card.isClone ? "Ver Original" : "SPLIT" }}
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              
                
              </div>
            </div>

            
          </div>
        </div>

        <div
          v-if="dragState.phase === 'snapping'"
          class="pointer-events-none fixed left-0 top-0 z-[79] h-[2px] rounded-full bg-gradient-to-r from-cyan-300/0 via-cyan-200/90 to-emerald-300/0 shadow-[0_0_12px_rgba(34,211,238,0.85)] animate-drag-trail"
          :style="getDragTrailStyle()"
        ></div>

        <div v-if="dragState.phase !== 'idle'" class="pointer-events-none fixed left-0 top-0 z-[80]" :style="getDragGhostStyle()">
          <div
            class="w-full overflow-hidden rounded-xl border border-cyan-200/95 bg-gradient-to-b from-cyan-50 via-white to-sky-100 ring-1 ring-cyan-200/80 shadow-[0_16px_34px_rgba(0,0,0,0.36)]"
            :class="dragState.phase === 'dragging' ? 'animate-drag-glow' : 'animate-card-flight'"
          >
            <p
              class="bg-gradient-to-r from-cyan-700 to-sky-700 px-2 py-1 text-[9px] font-black uppercase tracking-[0.1em] text-white sm:text-[10px]"
            >
              {{ dragState.cardTitulo }} <span class="opacity-90">Drag</span>
            </p>
            <p class="px-2 pb-2 pt-1.5 text-[10px] font-semibold text-zinc-800 sm:text-sm">{{ dragState.cardDetalle }}</p>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
@keyframes splitCardIn {
  0% {
    opacity: 0;
    transform: scale(0.86);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes turnGlow {
  0%,
  100% {
    filter: brightness(1);
  }
  50% {
    filter: brightness(1.14);
  }
}

@keyframes turnChipPulse {
  0%,
  100% {
    transform: translateY(-50%) scale(1);
  }
  50% {
    transform: translateY(-50%) scale(1.08);
  }
}

@keyframes dropTargetPulse {
  0%,
  100% {
    box-shadow: 0 0 0 2px rgba(110, 231, 183, 0.35), 0 0 20px rgba(16, 185, 129, 0.35);
  }
  50% {
    box-shadow: 0 0 0 4px rgba(110, 231, 183, 0.65), 0 0 28px rgba(16, 185, 129, 0.65);
  }
}

@keyframes dropHit {
  0% {
    transform: scale(1);
    filter: brightness(1);
  }
  38% {
    transform: scale(1.06);
    filter: brightness(1.2);
  }
  100% {
    transform: scale(1);
    filter: brightness(1);
  }
}

@keyframes dragGlow {
  0%,
  100% {
    filter: brightness(1) saturate(1);
    box-shadow: 0 12px 26px rgba(0, 0, 0, 0.32);
  }
  50% {
    filter: brightness(1.07) saturate(1.04);
    box-shadow: 0 18px 34px rgba(14, 165, 233, 0.38);
  }
}

@keyframes dragTrailPulse {
  0% {
    opacity: 0.15;
  }
  30% {
    opacity: 0.95;
  }
  100% {
    opacity: 0;
  }
}

@keyframes cardFlight {
  0% {
    filter: brightness(1) saturate(1);
  }
  25% {
    filter: brightness(1.08) saturate(1.08);
  }
  100% {
    filter: brightness(1.02) saturate(1.03);
  }
}

.split-in {
  animation: splitCardIn 280ms cubic-bezier(0.22, 1, 0.36, 1);
}

.animate-turn-glow {
  animation: turnGlow 1.3s ease-in-out infinite;
}

.animate-turn-chip {
  animation: turnChipPulse 1.05s ease-in-out infinite;
}

.animate-drop-target {
  animation: dropTargetPulse 820ms ease-in-out infinite;
}

.animate-drop-hit {
  animation: dropHit 420ms cubic-bezier(0.22, 1, 0.36, 1);
}

.animate-drag-glow {
  animation: dragGlow 900ms ease-in-out infinite;
}

.animate-drag-trail {
  animation: dragTrailPulse 620ms ease-out forwards;
}

.animate-card-flight {
  animation: cardFlight 620ms ease-out forwards;
}
</style>
