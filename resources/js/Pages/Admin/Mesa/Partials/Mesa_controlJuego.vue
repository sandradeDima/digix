<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
// import Card from './Partials/Card';
import { Head, router, Link, useForm } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import CancelButton from "@/Components/CancelButton.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import { ref, reactive, onMounted, onUnmounted, computed, watch } from "vue";
import Multiselect from "@vueform/multiselect";
import "@vueform/multiselect/themes/default.css";
import DialogModal from "@/Components/DialogModal.vue";
import DialogModalB from "@/Components/DialogModalB.vue";


const props = defineProps({
  errors: Object,
  mesa: Object,
  partida: Object,
  jugadores_partida: Array,
  cartas_comunitarias: Array,
  lista: Array,
  ronda_disponible: Number,
  estado_ronda_finalizada: Boolean
});

const ronda = ref(null);
const cartasComunitarias = ref([]);
const checkedNames = ref([]);
const checkedListDevice = ref([]);
const listDevices = ref([]);
var mesa_selec = null;
var ronda_finalizada = ref(false);
const copied = ref(false);
const showCartasJugador = ref(true);
const botesPartida = ref([]);
const partidaLive = ref(props.partida ? { ...props.partida } : null);
const jugadoresPartidaLive = ref(Array.isArray(props.jugadores_partida) ? [...props.jugadores_partida] : []);
const rondaDisponibleLive = ref(Number(props.ronda_disponible ?? 1));
const estadoRondaFinalizadaLive = ref(Boolean(props.estado_ronda_finalizada));
const ganadoresPorBoteEvento = ref([]);
const liveRefreshState = reactive({
  running: false,
  queued: false,
  reason: null,
});
const canalMesa = computed(() => `channel-mesa-${props.mesa?.id}`);
const estadoPartidaActual = computed(
  () => partidaLive.value?.estado_partida ?? props.partida?.estado_partida ?? null
);
const estadoPartidaActualNormalizado = computed(() =>
  String(estadoPartidaActual.value ?? "").toLowerCase().trim()
);
const esperandoGanador = computed(() => estadoPartidaActualNormalizado.value === "esperando_ganador");
const partidaIdActual = computed(() => partidaLive.value?.id ?? props.partida?.id ?? null);
const rondaDisponibleActual = computed(() => Number(rondaDisponibleLive.value ?? props.ronda_disponible ?? 1));
const estadoRondaFinalizadaActual = computed(
  () => Boolean(estadoRondaFinalizadaLive.value ?? props.estado_ronda_finalizada)
);
const mostrarControlesRespaldoRondas = computed(() =>
  validarPartida.value &&
  !["esperando_inicio", "esperando_ganador", "finalizada"].includes(
    estadoPartidaActualNormalizado.value
  )
);
const mostrarControlesPostShowdown = computed(() =>
  validarPartida.value &&
  ["esperando_ganador", "finalizada"].includes(estadoPartidaActualNormalizado.value)
);
const GAME_MODES = [
  { value: "automatica", label: "Automática" },
  { value: "semi_automatica", label: "Semi automática" },
  { value: "manual", label: "Manual" },
];
const modoJuegoLive = ref(String(props.mesa?.modo_juego ?? "semi_automatica"));
const modoJuegoSeleccion = ref(modoJuegoLive.value);
const modoJuegoLabelMap = {
  automatica: "Automática",
  semi_automatica: "Semi automática",
  manual: "Manual",
};
const modoJuegoLabel = computed(() => {
  const key = String(modoJuegoLive.value ?? "semi_automatica").toLowerCase().trim();
  return modoJuegoLabelMap[key] ?? "Semi automática";
});
const jugadoresPartidaActual = computed(() =>
  Array.isArray(jugadoresPartidaLive.value) ? jugadoresPartidaLive.value : []
);
const LOG_PREFIX = "[admin-control-juego]";

const logInfo = (message, payload = {}) => {
  console.info(`${LOG_PREFIX} ${message}`, payload);
};

const logWarn = (message, payload = {}) => {
  console.warn(`${LOG_PREFIX} ${message}`, payload);
};

const logError = (message, payload = {}) => {
  console.error(`${LOG_PREFIX} ${message}`, payload);
};

const getApiPayload = (response) => {
  const data = response?.data ?? null;
  if (data && typeof data === "object" && data.original && typeof data.original === "object") {
    return data.original;
  }
  return data ?? {};
};

const getApiMessage = (payload, fallback = "Ha ocurrido un error inesperado.") => {
  if (!payload || typeof payload !== "object") return fallback;
  const candidates = [
    payload?.message,
    payload?.error,
    payload?.data?.message,
    payload?.original?.message,
  ];
  const firstValid = candidates.find(
    (value) => typeof value === "string" && value.trim().length > 0
  );
  return firstValid ?? fallback;
};

const mostrarInfoModoJuego = async () => {
  await Swal.fire({
    title: "Modalidades de Juego",
    icon: "info",
    html: `
      <div style="text-align:left;font-size:14px;line-height:1.5;">
        <p><strong>Automática:</strong> rondas y ganador se resuelven automáticamente. Al terminar, los jugadores confirman que están listos para la siguiente partida.</p>
        <p><strong>Semi automática:</strong> las rondas avanzan automáticamente, pero el croupier asigna/confirma ganadores.</p>
        <p><strong>Manual:</strong> el croupier controla el avance de cada ronda y la selección de ganador.</p>
      </div>
    `,
    confirmButtonText: "Entendido",
  });
};

const actualizarModoJuego = async () => {
  const modoSeleccionado = String(modoJuegoSeleccion.value ?? "semi_automatica")
    .toLowerCase()
    .trim();
  if (!props.mesa?.id) return;

  if (modoSeleccionado === String(modoJuegoLive.value ?? "").toLowerCase().trim()) {
    return;
  }

  try {
    logInfo("modo_juego update requested", {
      mesa_id: props.mesa.id,
      modo_juego: modoSeleccionado,
    });
    const resp = await axios.post("/admin/mesa-actualizar-modo-juego", {
      mesa_id: props.mesa.id,
      modo_juego: modoSeleccionado,
    });
    const payload = getApiPayload(resp);
    const code = Number(payload?.code ?? resp?.status ?? 0);
    const status = String(payload?.status ?? payload?.estatus ?? "").toLowerCase().trim();
    if (code === 200 && status === "success") {
      modoJuegoLive.value = String(payload?.data?.modo_juego ?? modoSeleccionado);
      modoJuegoSeleccion.value = modoJuegoLive.value;
      mostrar_mensaje("Modalidad", getApiMessage(payload, "Modalidad actualizada correctamente."));
      await actualizarDatosEnVivo("modo_juego_updated");
      return;
    }
    modoJuegoSeleccion.value = modoJuegoLive.value;
    showSweetMessage(false, getApiMessage(payload, "No se pudo actualizar la modalidad."));
  } catch (error) {
    modoJuegoSeleccion.value = modoJuegoLive.value;
    const errorPayload = getApiPayload({ data: error?.response?.data ?? {} });
    logError("modo_juego update failed", {
      mesa_id: props.mesa?.id,
      modo_juego: modoSeleccionado,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
    showSweetMessage(false, getApiMessage(errorPayload, "No se pudo actualizar la modalidad."));
  }
};


const form = useForm({
  codigo_dispositivo: 0,
  codigo_mesa: null,
});
const onloadList = () => {
  for (let item of props.device_relacionado) {
    checkedListDevice.value.push(item.id);
  }
};

const lookupPlayerCards = (userId) => {
  const jp = jugadoresPartidaActual.value.find((j) => Number(j.id) === Number(userId));
  const detalle = Array.isArray(jp?.detalle) ? jp?.detalle?.[0] : jp?.detalle;
  return Array.isArray(detalle?.cartas) ? detalle.cartas : [];
};

const getPotId = (pot) => Number(pot?.pot_id ?? pot?.pozo_id ?? 0);
const getPotAmount = (pot) => {
  const amount = Number(pot?.amount ?? 0);
  const monto = Number(pot?.monto ?? 0);
  const montoDesdeJugadores = Array.isArray(pot?.elegible_players)
    ? pot.elegible_players.reduce(
        (total, player) => total + Number(player?.monto_contribuido ?? 0),
        0
      )
    : 0;
  return Math.max(amount, monto, montoDesdeJugadores, 0);
};
const obtenerBotePorId = (potId) =>
  botesPartida.value.find((item) => Number(getPotId(item)) === Number(potId));

const sanitizeForHtml = (value) =>
  String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");

const construirHtmlSeleccionEmpate = (players, selectedIds = []) => {
  const selectedSet = new Set(
    (Array.isArray(selectedIds) ? selectedIds : [])
      .map((id) => Number(id))
      .filter((id) => Number.isInteger(id) && id > 0)
  );
  const rows = (Array.isArray(players) ? players : [])
    .map((player) => {
      const userId = Number(player?.user_id ?? 0);
      const checked = selectedSet.has(userId) ? "checked" : "";
      const label = sanitizeForHtml(
        player?.username || player?.name || `Jugador ${userId}`
      );
      return `
        <label style="display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.08);">
          <input type="checkbox" class="swal-empate-player" value="${userId}" ${checked} />
          <span>${label}</span>
        </label>
      `;
    })
    .join("");

  return `
    <div style="text-align:left;max-height:260px;overflow:auto;padding:0 4px;">
      ${rows}
    </div>
  `;
};
const suitSymbol = (palo) => {
  const map = {
    picas: "♠", // spades
    corazones: "♥", // hearts
    diamantes: "♦", // diamonds
    treboles: "♣", // clubs
  };
  return map[palo] ?? palo;
};

const getSuitColor = (palo) => {
  const redSuits = ['corazones', 'diamantes'];
  return redSuits.includes(palo) ? 'red-suit' : 'black-suit';
};

const STREET_INDEX = {
  preflop: 0,
  flop: 1,
  turn: 2,
  river: 3,
};

const normalizarCarta = (card) => {
  const valor = card?.valor ?? card?.carta?.valor ?? null;
  const palo = card?.palo ?? card?.carta?.palo ?? null;
  if (!valor || !palo) return null;
  return { valor, palo };
};

const normalizarCartas = (cards) => {
  if (!Array.isArray(cards)) return [];
  return cards.map(normalizarCarta).filter(Boolean);
};

const normalizarBoolean = (value) => {
  if (typeof value === "boolean") return value;
  if (typeof value === "number") return value > 0;
  if (typeof value === "string") {
    const v = value.toLowerCase().trim();
    return ["1", "true", "si", "yes"].includes(v);
  }
  return false;
};

const normalizarJugadorAdminShape = (player, fallbackPartidaId = null) => {
  if (!player) return null;
  const detalleRaw = Array.isArray(player?.detalle) ? player.detalle[0] ?? {} : player?.detalle ?? {};
  const userId = Number(player?.id ?? detalleRaw?.user_id ?? 0);
  return {
    ...player,
    id: userId,
    username: player?.username ?? "",
    name: player?.name ?? `Jugador ${userId}`,
    detalle: {
      id: Number(detalleRaw?.id ?? player?.jp_id ?? 0),
      partida_id: Number(detalleRaw?.partida_id ?? fallbackPartidaId ?? partidaIdActual.value ?? 0),
      user_id: Number(detalleRaw?.user_id ?? userId),
      is_dealer: normalizarBoolean(detalleRaw?.is_dealer ?? player?.is_dealer),
      is_small_blind: normalizarBoolean(detalleRaw?.is_small_blind ?? player?.is_small_blind),
      is_big_blind: normalizarBoolean(detalleRaw?.is_big_blind ?? player?.is_big_blind),
      es_turno: normalizarBoolean(detalleRaw?.es_turno ?? player?.es_turno),
      es_ganador: normalizarBoolean(detalleRaw?.es_ganador ?? player?.es_ganador),
      monto_apuesta: Number(detalleRaw?.monto_apuesta ?? player?.apuesta_partida ?? 0),
      apuesta_partida: Number(
        detalleRaw?.apuesta_partida ??
          detalleRaw?.monto_apuesta ??
          player?.apuesta_partida ??
          0
      ),
      posicion_jugador_en_silla: Number(
        detalleRaw?.posicion_jugador_en_silla ?? player?.posicion_silla ?? 0
      ),
      apuesta: Number(detalleRaw?.apuesta ?? player?.apuesta_ronda ?? 0),
      cartas: normalizarCartas(detalleRaw?.cartas ?? player?.cartas_privadas ?? []),
    },
  };
};

const normalizarJugadoresAdmin = (players = [], fallbackPartidaId = null) => {
  if (!Array.isArray(players)) return [];
  return players
    .map((player) => normalizarJugadorAdminShape(player, fallbackPartidaId))
    .filter(Boolean);
};

const combinarJugadoresPartida = (partidaPayload) => {
  if (!partidaPayload || typeof partidaPayload !== "object") return [];
  const activos = Array.isArray(partidaPayload?.jugadores) ? partidaPayload.jugadores : [];
  const espera = Array.isArray(partidaPayload?.jugadores_espera)
    ? partidaPayload.jugadores_espera
    : [];
  const merged = [...activos, ...espera];
  const uniqueById = new Map();
  merged.forEach((player) => {
    const id = Number(player?.id ?? player?.user_id ?? 0);
    if (!id) return;
    uniqueById.set(id, player);
  });
  return Array.from(uniqueById.values());
};

const aplicarJugadoresEnVivo = (players = [], fallbackPartidaId = null) => {
  const normalizados = normalizarJugadoresAdmin(players, fallbackPartidaId);
  if (normalizados.length === 0 && Array.isArray(players) && players.length > 0) {
    logWarn("players payload received but normalization produced empty list", {
      input_count: players.length,
    });
  }
  jugadoresPartidaLive.value = normalizados;
};

const calcularRondaDisponibleDesdePartida = (partida) => {
  const estado = String(partida?.estado_partida ?? "").toLowerCase().trim();
  if (["esperando_ganador", "finalizada"].includes(estado)) {
    return 5;
  }
  const rondaActual = String(partida?.ronda_actual ?? "").toLowerCase().trim();
  const rondaMap = {
    preflop: 2,
    flop: 3,
    turn: 4,
    river: 5,
  };
  return Number(rondaMap[rondaActual] ?? rondaDisponibleLive.value ?? props.ronda_disponible ?? 1);
};

const obtenerSnapshotDesdeEvento = (event) => {
  if (!event || typeof event !== "object") return null;
  if (event.snapshot) return event.snapshot;
  if (event?.datos?.snapshot) return event.datos.snapshot;
  if (event?.datos?.partida || event?.datos?.mesa) return event.datos;
  if (event?.partida || event?.mesa) return event;
  return null;
};

const aplicarLegacyEventoEnVivo = (eventPayload) => {
  if (!eventPayload || typeof eventPayload !== "object") return;
  const payload = eventPayload?.datos && typeof eventPayload?.datos === "object"
    ? eventPayload.datos
    : eventPayload;

  const partidaPayload = payload?.partida ?? null;
  if (partidaPayload && typeof partidaPayload === "object") {
    partidaLive.value = {
      ...(partidaLive.value ?? {}),
      ...partidaPayload,
    };
    rondaDisponibleLive.value = calcularRondaDisponibleDesdePartida(partidaPayload);
    const estado = String(partidaPayload?.estado_partida ?? "").toLowerCase().trim();
    if (["esperando_ganador", "finalizada"].includes(estado)) {
      estadoRondaFinalizadaLive.value = true;
    }
  }

  if (Array.isArray(payload?.jugadores_partida)) {
    aplicarJugadoresEnVivo(
      payload.jugadores_partida,
      partidaPayload?.id ?? partidaIdActual.value ?? null
    );
  } else if (Array.isArray(payload?.jugadores)) {
    aplicarJugadoresEnVivo(payload.jugadores, partidaPayload?.id ?? partidaIdActual.value ?? null);
  } else {
    const jugadoresCombinados = combinarJugadoresPartida(partidaPayload);
    if (jugadoresCombinados.length > 0) {
      aplicarJugadoresEnVivo(
        jugadoresCombinados,
        partidaPayload?.id ?? partidaIdActual.value ?? null
      );
    }
  }

  if (payload?.cartas_comunitarias || partidaPayload?.cartas_comunitarias) {
    cartasComunitarias.value = extraerCartasComunitariasDesdeSnapshot({
      ...(partidaPayload ?? {}),
      cartas_comunitarias: payload?.cartas_comunitarias ?? partidaPayload?.cartas_comunitarias ?? [],
    });
  }

  if (Array.isArray(partidaPayload?.ganadores)) {
    ganadoresPorBoteEvento.value = extraerGanadoresDesdeSnapshot(partidaPayload);
  }
};

const extraerCartasComunitariasDesdeSnapshot = (snapshotPartida) => {
  const cc = snapshotPartida?.cartas_comunitarias;
  if (!cc) return [];

  if (Array.isArray(cc)) {
    return normalizarCartas(cc);
  }

  const rondaActual = String(snapshotPartida?.ronda_actual ?? cc?.ronda_actual ?? "")
    .toLowerCase()
    .trim();
  const estadoPartida = String(snapshotPartida?.estado_partida ?? "").toLowerCase().trim();
  const limiteRonda =
    STREET_INDEX[rondaActual] ??
    (["esperando_ganador", "finalizada"].includes(estadoPartida) ? 3 : 0);

  const cards = [];
  if (limiteRonda >= 1) cards.push(...normalizarCartas(cc?.flop ?? []));
  if (limiteRonda >= 2) cards.push(...normalizarCartas(cc?.turn ?? []));
  if (limiteRonda >= 3) cards.push(...normalizarCartas(cc?.river ?? []));

  if (cards.length > 0) {
    return cards;
  }

  if (rondaActual !== "preflop" && ["esperando_ganador", "finalizada"].includes(estadoPartida)) {
    return normalizarCartas([
      ...(cc?.flop ?? []),
      ...(cc?.turn ?? []),
      ...(cc?.river ?? []),
    ]);
  }

  return [];
};

const extraerGanadoresDesdeSnapshot = (snapshotPartida) => {
  if (!Array.isArray(snapshotPartida?.ganadores)) return [];
  return snapshotPartida.ganadores.map((winner) => ({
    pot_id: Number(winner?.pot_id ?? 0),
    user_id: Number(winner?.user_id ?? 0),
    monto_ganado: Number(winner?.monto_ganado ?? 0),
    jugada: winner?.jugada ?? "",
    cartas_finales: Array.isArray(winner?.cartas_finales) ? winner.cartas_finales : [],
  }));
};

const aplicarSnapshotEnVivo = (snapshot) => {
  if (!snapshot?.partida) return;
  const partidaId = Number(partidaIdActual.value ?? 0);
  const snapshotPartidaId = Number(snapshot?.partida?.id ?? 0);
  if (partidaId > 0 && snapshotPartidaId > 0 && partidaId !== snapshotPartidaId) {
    logWarn("snapshot ignored by partida mismatch", {
      partida_actual: partidaId,
      partida_snapshot: snapshotPartidaId,
    });
    return;
  }

  partidaLive.value = {
    ...(partidaLive.value ?? {}),
    ...snapshot.partida,
    monto_total_bote:
      snapshot?.mesa?.bote_total ??
      snapshot?.partida?.monto_total_bote ??
      partidaLive.value?.monto_total_bote ??
      props.partida?.monto_total_bote,
    tiempo_turno:
      snapshot?.mesa?.tiempo_turno ??
      snapshot?.partida?.tiempo_turno ??
      partidaLive.value?.tiempo_turno ??
      props.partida?.tiempo_turno,
  };
  if (snapshot?.mesa?.modo_juego) {
    modoJuegoLive.value = String(snapshot.mesa.modo_juego);
    modoJuegoSeleccion.value = modoJuegoLive.value;
  }

  const jugadoresCombinados = combinarJugadoresPartida(snapshot?.partida);
  if (jugadoresCombinados.length > 0) {
    aplicarJugadoresEnVivo(jugadoresCombinados, snapshotPartidaId || partidaId);
  }

  rondaDisponibleLive.value = calcularRondaDisponibleDesdePartida(snapshot.partida);
  const estadoPartida = String(snapshot?.partida?.estado_partida ?? "").toLowerCase().trim();
  if (["esperando_ganador", "finalizada"].includes(estadoPartida)) {
    estadoRondaFinalizadaLive.value = true;
  }

  cartasComunitarias.value = extraerCartasComunitariasDesdeSnapshot(snapshot.partida);
  ganadoresPorBoteEvento.value = extraerGanadoresDesdeSnapshot(snapshot.partida);
  logInfo("snapshot applied", {
    partida_id: snapshotPartidaId || partidaId,
    estado_partida: snapshot?.partida?.estado_partida,
    cartas_comunitarias_count: cartasComunitarias.value.length,
    jugadores_count: jugadoresPartidaActual.value.length,
    ganadores_snapshot_count: ganadoresPorBoteEvento.value.length,
  });
};

const submitPreflop = () => {
  showCartasJugador.value = true;

  /*
    router.post(route('partida.repartircarta_preflop'), {
        mesa_id:props.mesa.id,
        selected_dispositivos:checkedListDevice.value,
    },{
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
    });
    */
};

const submitCartasComunitarias = (nroRonda, nombRonda, estadoFinal) => {
  const partidaId = partidaIdActual.value;
  if (!partidaId) return Promise.resolve();
  logInfo("manual fallback community cards requested", {
    partida_id: partidaId,
    mesa_id: props.mesa?.id,
    ronda: nombRonda,
    nro_ronda: nroRonda,
    estado_final: estadoFinal,
  });
  return axios
    .post(route("partida.get_cartas_comunitarias"), {
      mesa_id: props.mesa.id,
      partida_id: partidaId,
      ronda_nombre: nombRonda,
      nro_ronda: nroRonda,
      estadoFinal: estadoFinal,
    })
    .then((response) => {
      let resp = response.data;
      if (resp.code === 200 && resp.ronda !== null) {
        ronda.value = response.data.ronda;
        if (nroRonda != 4 && nombRonda != "river") {
          cartasComunitarias.value = response.data.ronda.cartas_comunitarias;
        }
      }
      reloadPage();
      mostrar_mensaje("Cartas", response.data.message);

      getCartasComunitarias(partidaId);
    })
    .catch((error) => {
      logError("manual fallback community cards failed", {
        partida_id: partidaId,
        mesa_id: props.mesa?.id,
        ronda: nombRonda,
        nro_ronda: nroRonda,
        estado_final: estadoFinal,
        error: error?.response?.data ?? error?.message ?? String(error),
      });
      throw error;
    });
};

const showSweetMessage = (estado, mensaje = null) => {
  Sweetpage_message.show_message_alert(estado, mensaje);
};
const reloadPage = () => {
  router.get(route("mesa.controlar_juego", props.mesa.slug));
};
async function show_pregunta_iniciar_partida(mesaId) {

  let title_sw = "¿Está seguro de iniciar la partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
    action_post_inciar_partida(mesaId);
  }
}
async function verGanadorBote(potID, partidaID) {
  const potId = Number(potID ?? 0);
  const partidaId = Number(partidaID ?? 0);
  if (!partidaId || !potId) {
    logWarn("determinar ganador bote skipped by invalid ids", {
      partida_id: partidaId,
      pot_id: potId,
    });
    showSweetMessage(false, "No se pudo determinar el ganador: el identificador del bote no es válido.");
    return;
  }
  logInfo("determinar ganador bote requested", {
    partida_id: partidaId,
    pot_id: potId,
  });
  const { data } = await axios.post("/admin/determinar_ganador_bote", {
    pot_id: potId,
    partida_id: partidaId,
  });

  const winnerRows = data.winner.rankings.filter((r) => r.place === 1);
  const winnerIds = winnerRows.map((r) => r.player_id);

  const winnersInfo = winnerIds
    .map((id) => jugadoresPartidaActual.value.find((j) => Number(j.id) === Number(id)))
    .filter(Boolean);

  const winnerLines = winnersInfo
    .map((w) => {
      const row = winnerRows.find((r) => r.player_id === w.id);
      const cardsPretty = (row.main_cards ?? [])
        .map((c) => `${c.valor} ${suitSymbol(c.palo)}`)
        .join(" – ");
      return `
      <strong>${w.username}</strong> (id ${w.id})<br>
      <em>${row.hand_name}</em><br>
      ${cardsPretty}
    `;
    })
    .join("<hr>");

  Swal.fire({
    title: `Ganador(es) del bote #${potId}`,
    html: winnerLines,
    icon: "success",
    confirmButtonColor: "green",
    cancelButtonColor: "darkgray",
    showCancelButton: true,
    confirmButtonText: "Asignar ganador",
    cancelButtonText: "Volver",
  }).then(async (res) => {
    if (!res.isConfirmed) return;

    const totalWinners = winnerRows.length || 1;
    const montoBote = obtenerMontoBote(potId);
    const montoBase = Math.floor(montoBote / totalWinners);
    const remainder = montoBote - montoBase * totalWinners;

    for (let index = 0; index < winnersInfo.length; index++) {
      const w = winnersInfo[index];
      const row = winnerRows.find((r) => r.player_id === w.id) ?? {};
      const montoGanado = montoBase + (index === 0 ? remainder : 0);
      await asignarGanadorBote(potId, w.id, {
        jugada: row.hand_name ?? null,
        cartasFinales: row.main_cards ?? [],
        replaceExisting: index === 0,
        montoGanado: montoGanado,
      });
    }
  }).catch((error) => {
    logError("determinar ganador bote failed", {
      partida_id: partidaId,
      pot_id: potId,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
  });
}


async function show_pregunta_pausar_partida(mesaId) {

  let title_sw = "¿Está seguro de pausar la partida?";
  let text_sw = "Podras reanudar la partida cuando quieras.";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw,text_sw);
  if (resp) {
    action_post_pausar_partida(mesaId);
  }

}

async function accion_post_iniciar_ronda_nueva(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  try {
    let resp = await axios.post("/admin/iniciar_partida_nueva", data, null);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function accion_post_finalizar_partida() {
  let data = {
    mesa_id: props.mesa.id,
  };
  try {
    let resp = await axios.post("/admin/finalizar_partida", data);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function action_post_inciar_partida(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  console.log("iniciando partida");
  try {
    let resp = await axios.post("/admin/iniciar_partida", data, null);

    console.log("res",resp);

    if (validar_respuesta(resp.data)) {
      mostrar_mensaje("Partida", resp.data.message);
      reloadPage();
    } else {
      mostrar_mensaje("Partida", resp.data.message);
    }
  } catch (error) {
    console.log('er',error);
    showSweetMessage(false,error.response.data.message);
  }
}

async function action_post_pausar_partida(mesaId) {
  let data = {
    mesa_id: mesaId,
  };
  let resp = await axios.post("/admin/pausar_partida", data, null);
  mostrar_mensaje("Partida", resp.data.message);
  reloadPage();
}

function validar_respuesta(data) {
  if (data.code === 200 && data.status === "success") {
    return true;
  }
  return false;
}

function mostrar_mensaje(titulo, texto) {
  Swal.fire({
    title: titulo,
    text: texto,
    icon: "info",
  });
}

onMounted(async () => {
  logInfo("mounted", {
    mesa_id: props.mesa?.id,
    partida_id: partidaIdActual.value,
  });
  cargarDatos();
  await actualizarDatosEnVivo("mounted");

  if (window.Echo && props.mesa?.id) {
    window.Echo.channel(canalMesa.value)
      .listen('.actualizar-juego', async (event) => {
        const snapshot = obtenerSnapshotDesdeEvento(event);
        logInfo("echo actualizar-juego received", {
          mesa_id: props.mesa?.id,
          has_snapshot: Boolean(snapshot),
        });
        if (snapshot) {
          aplicarSnapshotEnVivo(snapshot);
        } else {
          aplicarLegacyEventoEnVivo(event);
        }
        await actualizarDatosEnVivo("echo.actualizar-juego");
      })
      .listen('.match_updated', async (event) => {
        const snapshot = obtenerSnapshotDesdeEvento(event);
        logInfo("echo match_updated received", {
          mesa_id: props.mesa?.id,
          has_snapshot: Boolean(snapshot),
          partida_id: snapshot?.partida?.id ?? null,
        });
        if (snapshot) {
          aplicarSnapshotEnVivo(snapshot);
        } else {
          aplicarLegacyEventoEnVivo(event);
        }
        await actualizarDatosEnVivo("echo.match_updated");
      })
      .listen('.mostrar-cartas-comunitarias', async (event) => {
        logInfo("echo mostrar-cartas-comunitarias received", {
          has_payload: Boolean(event),
        });
        aplicarLegacyEventoEnVivo(event);
        await actualizarDatosEnVivo("echo.mostrar-cartas-comunitarias");
      })
      .listen('.mostrar-cartas-comunitarias-turn', async (event) => {
        logInfo("echo mostrar-cartas-comunitarias-turn received", {
          has_payload: Boolean(event),
        });
        aplicarLegacyEventoEnVivo(event);
        await actualizarDatosEnVivo("echo.mostrar-cartas-comunitarias-turn");
      })
      .listen('.mostrar-cartas-comunitarias-river', async (event) => {
        logInfo("echo mostrar-cartas-comunitarias-river received", {
          has_payload: Boolean(event),
        });
        aplicarLegacyEventoEnVivo(event);
        await actualizarDatosEnVivo("echo.mostrar-cartas-comunitarias-river");
      })
      .listen('.ganadores-por-bote', async (event) => {
        logInfo("echo ganadores-por-bote received", {
          partida_id_evento: event?.partida_id ?? null,
          estado: event?.estado ?? null,
          winners_count: Array.isArray(event?.winners) ? event.winners.length : null,
        });
        const partidaIdEvento = Number(event?.partida_id ?? 0);
        const partidaId = Number(partidaIdActual.value ?? 0);
        if (partidaId > 0 && partidaIdEvento > 0 && partidaId !== partidaIdEvento) return;

        if (Array.isArray(event?.winners)) {
          ganadoresPorBoteEvento.value = event.winners;
        }
        await actualizarDatosEnVivo("echo.ganadores-por-bote");
      });
  }
});

onUnmounted(() => {
  logInfo("unmounted", {
    mesa_id: props.mesa?.id,
    partida_id: partidaIdActual.value,
  });
  if (window.Echo && props.mesa?.id) {
    window.Echo.leave(canalMesa.value);
  }
});

function mostrar_cartas_comunitarias() {
  if (rondaDisponibleActual.value == 1 && estadoPartidaActual.value != "esperando_inicio") {
    const partidaId = partidaIdActual.value;
    if (partidaId) {
      getCartasComunitarias(partidaId);
    }
  }
}
const cargarDatos = () => {
  partidaLive.value = props.partida ? { ...props.partida } : null;
  jugadoresPartidaLive.value = normalizarJugadoresAdmin(
    props.jugadores_partida || [],
    props.partida?.id ?? null
  );
  cartasComunitarias.value = normalizarCartas(props.cartas_comunitarias || []);
  rondaDisponibleLive.value = Number(props.ronda_disponible ?? 1);
  estadoRondaFinalizadaLive.value = Boolean(props.estado_ronda_finalizada);
  modoJuegoLive.value = String(props.mesa?.modo_juego ?? "semi_automatica");
  modoJuegoSeleccion.value = modoJuegoLive.value;
};

const BACKGROUND_HTTP_CONFIG = {
  meta: { skipLoading: true },
  headers: { "X-Skip-Loading": "true" },
};

const getSnapshotMesa = async (mesaId, { background = true } = {}) => {
  try {
    logInfo("loading mesa snapshot", {
      mesa_id: mesaId,
      background,
    });
    const response = await axios.post(
      "/admin/get_snapshot_mesa",
      { mesa_id: mesaId },
      background ? BACKGROUND_HTTP_CONFIG : undefined
    );
    const snapshot = response?.data?.snapshot ?? null;
    if (snapshot?.partida) {
      aplicarSnapshotEnVivo(snapshot);
      return snapshot;
    }
    logWarn("mesa snapshot response without partida", {
      mesa_id: mesaId,
      response: response?.data ?? null,
    });
    return null;
  } catch (error) {
    logError("get_snapshot_mesa failed", {
      mesa_id: mesaId,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
    throw error;
  }
};

const getBotes = async (partidaID, { background = false } = {}) => {
  try {
    let data = {
      partida_id: partidaID,
    };
    let resp = await axios.post(
      "/admin/get_botes",
      data,
      background ? BACKGROUND_HTTP_CONFIG : undefined
    );
    const normalizedBotes = Array.isArray(resp.data)
      ? resp.data.map((bote) => ({
          ...bote,
          pot_id: getPotId(bote),
          amount: getPotAmount(bote),
          elegible_players: Array.isArray(bote?.elegible_players) ? bote.elegible_players : [],
          winner_details: Array.isArray(bote?.winner_details) ? bote.winner_details : [],
        }))
      : [];
    botesPartida.value = normalizedBotes;
    logInfo("botes loaded", {
      partida_id: partidaID,
      background,
      total_botes: normalizedBotes.length,
    });
  } catch (error) {
    logError("get_botes failed", {
      partida_id: partidaID,
      background,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
    throw error;
  }
};
const getGanador = async (partidaId) => {
  let data = {
    partida_id: partidaId,
    mesaId: props.mesa.id,
  };

  let resp = await axios.post("/admin/get_ganador", data);

  if (resp.data.code == 200) {
    reloadPage();
    ronda_finalizada.value = true;
  }
  let mensaje = el;
  ganador;
  es: el;
  jugador;
  con;
  id: $;
  {
    resp.data.ganador.user_id;
  }
  mostrar_mensaje("Partida", mensaje);
};

const getCartasComunitarias = async (
  partidaId,
  showMessage = true,
  { background = false } = {}
) => {
  try {
    logInfo("loading community cards", {
      partida_id: partidaId,
      show_message: showMessage,
      background,
    });
      let data = {
        partidaId: partidaId,
      };
      let resp = await axios.post(
        "/admin/get_cartas_comunitarias_finalizadas",
        data,
        background ? BACKGROUND_HTTP_CONFIG : undefined
      );
      let conDato= resp.data.cartas_comunitarias.length;
      if(resp.data.code == 200){
        cartasComunitarias.value = normalizarCartas(resp.data.cartas_comunitarias);
        logInfo("community cards loaded", {
          partida_id: partidaId,
          total_cartas: cartasComunitarias.value.length,
          raw_total: conDato,
        });
        if (showMessage && conDato > 0) {
          Sweetpage_message.show_message_alert(true, resp.data.message);
        }
      }
      // if (!(props.ronda_disponible == 1 && props.partida.estado_partida != "esperando_inicio")) {
      //   mostrar_mensaje("Partida", resp.data.message);
      // }  
  } catch (error) {
    logError("get_cartas_comunitarias_finalizadas failed", {
      partida_id: partidaId,
      background,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
    throw error;
  }
  
};

const actualizarDatosEnVivo = async (reason = "manual") => {
  if (liveRefreshState.running) {
    liveRefreshState.queued = true;
    liveRefreshState.reason = reason;
    logInfo("live refresh queued", {
      reason,
      partida_id: partidaIdActual.value,
      mesa_id: props.mesa?.id,
    });
    return;
  }

  liveRefreshState.running = true;
  liveRefreshState.reason = reason;
  try {
    do {
      liveRefreshState.queued = false;

      const mesaId = Number(props.mesa?.id ?? 0);
      const partidaIdInicial = Number(partidaIdActual.value ?? 0);

      if (!validarPartida.value && mesaId <= 0) {
        cartasComunitarias.value = [];
        botesPartida.value = [];
        ganadoresPorBoteEvento.value = [];
        break;
      }

      logInfo("live refresh start", {
        partida_id: partidaIdInicial || null,
        mesa_id: mesaId || null,
        reason: liveRefreshState.reason,
      });

      let partidaIdObjetivo = partidaIdInicial;
      if (mesaId > 0) {
        const snapshot = await getSnapshotMesa(mesaId, { background: true });
        partidaIdObjetivo = Number(snapshot?.partida?.id ?? partidaIdActual.value ?? 0);
      }

      if (partidaIdObjetivo !== partidaIdInicial) {
        logInfo("live refresh detected partida id change", {
          partida_id_anterior: partidaIdInicial || null,
          partida_id_actual: partidaIdObjetivo || null,
        });
        botesPartida.value = [];
        ganadoresPorBoteEvento.value = [];
      }

      if (partidaIdObjetivo > 0) {
        await Promise.all([
          getBotes(partidaIdObjetivo, { background: true }),
          getCartasComunitarias(partidaIdObjetivo, false, { background: true }),
        ]);
      } else {
        botesPartida.value = [];
        ganadoresPorBoteEvento.value = [];
      }

      logInfo("live refresh done", {
        partida_id: partidaIdActual.value ?? null,
        botes_count: botesPartida.value?.length ?? null,
        jugadores_count: jugadoresPartidaActual.value?.length ?? null,
        cartas_count: cartasComunitarias.value?.length ?? null,
        estado_partida: estadoPartidaActual.value,
      });
    } while (liveRefreshState.queued);
  } catch (error) {
    logError("live refresh failed", {
      partida_id: partidaIdActual.value ?? null,
      mesa_id: props.mesa?.id,
      reason: liveRefreshState.reason,
      error: error?.response?.data ?? error?.message ?? String(error),
    });
  } finally {
    liveRefreshState.running = false;
    liveRefreshState.reason = null;
  }
};

watch(
  () => props.cartas_comunitarias,
  (value) => {
    cartasComunitarias.value = normalizarCartas(value || []);
  },
  { deep: true }
);

watch(
  () => props.partida,
  (value) => {
    partidaLive.value = value ? { ...value } : null;
    if (value) {
      rondaDisponibleLive.value = calcularRondaDisponibleDesdePartida(value);
      const estado = String(value?.estado_partida ?? "").toLowerCase().trim();
      if (["esperando_ganador", "finalizada"].includes(estado)) {
        estadoRondaFinalizadaLive.value = true;
      }
    }
  },
  { deep: true }
);

watch(
  () => props.jugadores_partida,
  (value) => {
    jugadoresPartidaLive.value = normalizarJugadoresAdmin(
      value || [],
      partidaIdActual.value ?? props.partida?.id ?? null
    );
  },
  { deep: true }
);

watch(
  () => props.ronda_disponible,
  (value) => {
    rondaDisponibleLive.value = Number(value ?? 1);
  }
);

watch(
  () => props.estado_ronda_finalizada,
  (value) => {
    estadoRondaFinalizadaLive.value = Boolean(value);
  }
);

watch(
  () => props.mesa?.modo_juego,
  (value) => {
    modoJuegoLive.value = String(value ?? "semi_automatica");
    modoJuegoSeleccion.value = modoJuegoLive.value;
  }
);

watch(
  () => props.partida?.id,
  async (partidaId, previousPartidaId) => {
    if (!partidaId || partidaId === previousPartidaId) return;
    await actualizarDatosEnVivo("watch.partida_id");
  }
);
const obtenerMontoBote = (potId) => {
  const bote = botesPartida.value.find((item) => Number(getPotId(item)) === Number(potId));
  return getPotAmount(bote ?? {});
};

const obtenerNombreJugador = (userId) => {
  const fromLive = jugadoresPartidaActual.value.find((j) => Number(j.id) === Number(userId));
  if (fromLive?.username) return fromLive.username;
  if (fromLive?.name) return fromLive.name;

  const fromProps = (props.jugadores_partida || []).find((j) => Number(j.id) === Number(userId));
  if (fromProps?.username) return fromProps.username;
  if (fromProps?.name) return fromProps.name;

  const fromSnapshot = partidaLive.value?.jugadores?.find((j) => Number(j.id) === Number(userId));
  if (fromSnapshot?.username) return fromSnapshot.username;
  if (fromSnapshot?.name) return fromSnapshot.name;

  return `Jugador ${userId}`;
};

const esGanadorDelBote = (bote, userId) => {
  const winnerIds = new Set();

  if (bote?.ganador?.id || bote?.ganador?.ganador_id) {
    winnerIds.add(Number(bote?.ganador?.id ?? bote?.ganador?.ganador_id));
  }
  if (Array.isArray(bote?.winner_details)) {
    bote.winner_details.forEach((winner) => {
      winnerIds.add(Number(winner.user_id));
    });
  }

  return winnerIds.has(Number(userId));
};

const obtenerApuestaVisibleJugador = (item) => {
  const detalle = item?.detalle ?? {};
  const apuestaRonda = Number(detalle?.apuesta ?? 0);
  const apuestaPartida = Number(
    detalle?.apuesta_partida ??
      detalle?.monto_apuesta ??
      item?.apuesta_partida ??
      0
  );
  if (["esperando_ganador", "finalizada"].includes(estadoPartidaActualNormalizado.value)) {
    return apuestaPartida > 0 ? apuestaPartida : apuestaRonda;
  }
  return apuestaRonda > 0 ? apuestaRonda : apuestaPartida;
};

const ganadoresPorBote = computed(() => {
  const winnersFromBotes = [];

  botesPartida.value.forEach((bote) => {
    const winnerDetails = Array.isArray(bote?.winner_details) ? bote.winner_details : [];
    winnerDetails.forEach((winner) => {
      winnersFromBotes.push({
        pot_id: Number(bote?.pot_id ?? winner?.pot_id ?? 0),
        user_id: Number(winner?.user_id ?? 0),
        jugador_nombre:
          winner?.username || winner?.name || obtenerNombreJugador(Number(winner?.user_id ?? 0)),
        jugada: winner?.jugada ?? "",
        monto_ganado: Number(winner?.monto_ganado ?? 0),
        cartas_finales: Array.isArray(winner?.cartas_finales) ? winner.cartas_finales : [],
      });
    });
  });

  if (winnersFromBotes.length > 0) {
    return winnersFromBotes;
  }

  return ganadoresPorBoteEvento.value.map((winner) => ({
    ...winner,
    jugador_nombre: obtenerNombreJugador(winner.user_id),
  }));
});

const asignarGanadorBote = async (
  potId,
  userId,
  {
    jugada = null,
    cartasFinales = [],
    replaceExisting = false,
    montoGanado = null,
    userIds = [],
  } = {}
) => {
  const userIdsNormalizados = Array.isArray(userIds)
    ? [...new Set(userIds.map((id) => Number(id)).filter((id) => id > 0))]
    : [];
  const asignacionMultiple = userIdsNormalizados.length > 0;
  if (!asignacionMultiple && (!userId || Number(userId) <= 0)) {
    logWarn("manual winner assignment skipped by invalid user id", {
      pot_id: potId,
      user_id: userId,
      user_ids: userIdsNormalizados,
    });
    showSweetMessage(false, "No se pudo asignar ganador manual.");
    return;
  }
  logInfo("manual winner assignment requested", {
    partida_id: partidaIdActual.value,
    mesa_id: props.mesa?.id,
    pot_id: potId,
    user_id: asignacionMultiple ? null : Number(userId),
    user_ids: userIdsNormalizados,
    replace_existing: replaceExisting,
    monto_ganado: montoGanado,
  });
  const partidaId = partidaIdActual.value;
  if (!partidaId) return;
  let data = {
    partida_id: partidaId,
    pot_id: potId,
    user_id: userId,
    mesa_id: props.mesa.id,
    jugada: jugada,
    cartas_finales: cartasFinales,
    replace_existing: replaceExisting,
    monto_ganado: montoGanado,
  };
  if (asignacionMultiple) {
    data.user_ids = userIdsNormalizados;
  } else {
    data.user_id = Number(userId);
  }
  try {
    let resp = await axios.post("/admin/asignar_ganador_bote", data);
    const payload = getApiPayload(resp);
    const code = Number(payload?.code ?? resp?.status ?? 0);
    const status = String(payload?.status ?? payload?.estatus ?? "").toLowerCase().trim();
    const isSuccess = code === 200 && status !== "error";
    if (isSuccess) {
      logInfo("manual winner assignment success", {
        partida_id: partidaId,
        pot_id: potId,
        user_id: asignacionMultiple ? null : Number(userId),
        user_ids: userIdsNormalizados,
        response_payload: payload,
      });
      const successMessage = getApiMessage(
        payload,
        asignacionMultiple
          ? "Empate del bote asignado correctamente."
          : "Ganador del bote asignado correctamente."
      );
      Swal.fire({
        title: successMessage,
        icon: "success",
        showCancelButton: false,
        confirmButtonColor: "#3085d6",
        confirmButtonText: "Volver",
      });
      await actualizarDatosEnVivo();
      // ronda_finalizada.value = true;
    } else {
      logWarn("manual winner assignment rejected", {
        partida_id: partidaId,
        pot_id: potId,
        user_id: asignacionMultiple ? null : Number(userId),
        user_ids: userIdsNormalizados,
        response: payload,
        response_raw: resp?.data ?? null,
      });
      showSweetMessage(
        false,
        getApiMessage(
          payload,
          asignacionMultiple
            ? "No se pudo asignar empate manual."
            : "No se pudo asignar ganador manual."
        )
      );
    }
  } catch (error) {
    const errorPayload = getApiPayload({ data: error?.response?.data ?? {} });
    logError("manual winner assignment failed", {
      partida_id: partidaId,
      pot_id: potId,
      user_id: asignacionMultiple ? null : Number(userId),
      user_ids: userIdsNormalizados,
      error: error?.response?.data ?? error?.message ?? String(error),
      error_payload: errorPayload,
    });
    showSweetMessage(
      false,
      getApiMessage(
        errorPayload,
        asignacionMultiple
          ? "No se pudo asignar empate manual."
          : "No se pudo asignar ganador manual."
      )
    );
  }
};

const asignarEmpateBote = async (potId, userId = null, bote = null) => {
  const pot = bote ?? obtenerBotePorId(potId);
  const jugadoresElegibles = Array.isArray(pot?.elegible_players)
    ? pot.elegible_players
    : [];

  if (jugadoresElegibles.length < 2) {
    logWarn("manual tie assignment skipped by insufficient players", {
      pot_id: potId,
      eligibles_count: jugadoresElegibles.length,
    });
    showSweetMessage(false, "No hay suficientes jugadores elegibles para asignar empate.");
    return;
  }

  const preseleccion = new Set();
  const userIdNumber = Number(userId ?? 0);
  if (userIdNumber > 0) preseleccion.add(userIdNumber);
  if (Array.isArray(pot?.winner_details)) {
    pot.winner_details.forEach((winner) => {
      const winnerId = Number(winner?.user_id ?? 0);
      if (winnerId > 0) preseleccion.add(winnerId);
    });
  }

  const result = await Swal.fire({
    title: `Asignar empate • Bote ${potId}`,
    html: construirHtmlSeleccionEmpate(jugadoresElegibles, Array.from(preseleccion)),
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Asignar empate",
    cancelButtonText: "Cancelar",
    focusConfirm: false,
    preConfirm: () => {
      const selected = Array.from(
        document.querySelectorAll(".swal-empate-player:checked")
      )
        .map((element) => Number(element?.value ?? 0))
        .filter((id) => id > 0);

      if (selected.length < 2) {
        Swal.showValidationMessage("Selecciona al menos 2 jugadores para empate.");
        return null;
      }
      return [...new Set(selected)];
    },
  });

  if (!result.isConfirmed || !Array.isArray(result.value) || result.value.length < 2) return;

  logInfo("manual tie assignment selected players", {
    pot_id: potId,
    selected_user_ids: result.value,
  });

  await asignarGanadorBote(potId, null, {
    replaceExisting: true,
    jugada: "empate_manual",
    userIds: result.value,
  });
};

const repartirSaldos = async () => {
  if (!validarPartida.value) return;
  const partidaId = partidaIdActual.value;
  if (!partidaId) return;
  const confirmar = await Sweetpage_message.accion_message_confirmation(
    "Estas seguro que deseas confirmar los ganadores y repartir los saldos a estos jugadores"
  );
  if (!confirmar) return;

  try {
    logInfo("confirmar ganadores requested", {
      partida_id: partidaId,
      mesa_id: props.mesa?.id,
    });
    const resp = await axios.post("/admin/repartir_saldos", {
      partida_id: partidaId,
      mesa_id: props.mesa.id,
    });
    const payload = getApiPayload(resp);
    const code = Number(payload?.code ?? resp?.status ?? 0);
    const status = String(payload?.status ?? payload?.estatus ?? "").toLowerCase().trim();
    if (code === 200 && status === "success") {
      logInfo("confirmar ganadores success", {
        partida_id: partidaId,
        response_payload: payload,
      });
      mostrar_mensaje("Partida", getApiMessage(payload, "Saldos repartidos correctamente."));
      await actualizarDatosEnVivo();
      return;
    }
    logWarn("confirmar ganadores rejected", {
      partida_id: partidaId,
      response: payload,
      response_raw: resp?.data ?? null,
    });
    showSweetMessage(false, getApiMessage(payload, "No se pudo repartir saldos."));
  } catch (error) {
    const errorPayload = getApiPayload({ data: error?.response?.data ?? {} });
    logError("confirmar ganadores failed", {
      partida_id: partidaId,
      mesa_id: props.mesa?.id,
      error: error?.response?.data ?? error?.message ?? String(error),
      error_payload: errorPayload,
    });
    showSweetMessage(false, getApiMessage(errorPayload, "No se pudo repartir saldos."));
  }
};

const rondaNueva = async () => {

  let title_sw = "¿Está seguro que deseas iniciar una nueva partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
     accion_post_iniciar_ronda_nueva(props.mesa.id);
  }

};
const finalizarPartida = async () => {

  let title_sw = "¿Está seguro que deseas finalizar la partida?";
  let resp = await Sweetpage_message.accion_message_confirmation(title_sw);
  if (resp) {
    accion_post_finalizar_partida(props.mesa.id);
  }


};
const asignarGanador = async (item) => {
  const partidaId = partidaIdActual.value;
  if (!partidaId) return;
  let title_sw = item.detalle.es_ganador 
    ? "¿Estás seguro de quitarle el trofeo a este jugador?" 
    : "¿Estás seguro de designarle como ganador?";

  let resp = await Sweetpage_message.accion_message_confirmation(title_sw,'Podrás revertir esto!');
  if (resp) {

    let resp = await axios.post("/admin/asignar_ganador", {
      partida_id: partidaId,
      jugador_id: item.detalle.user_id,
      accion: item.detalle.es_ganador ? 'quitar' : 'asignar'
    });
    console.log("resp asig",resp);
    console.log(resp.data.code);
    if (resp.data.code == 200) {
      showSweetMessage(true);
      await actualizarDatosEnVivo();
      ronda_finalizada.value = true;
    } else {
      showSweetMessage(false, resp.data.message);
    }
  }
};

const stringToColor = (str) => {
  let hash = 0;
  for (let i = 0; i < str.length; i++) {
    hash = str.charCodeAt(i) + ((hash << 5) - hash);
  }
  const color = `hsl(${hash % 360}, 70%, 60%)`;
  return color;
};

const getInitials = (name) => {
  return name
    .split(" ")
    .map((part) => part[0])
    .join("")
    .toUpperCase();
};

const validarPartida = computed(() => {
  return Boolean(partidaIdActual.value)
})

/* */
</script>
<template>
  <AppLayout title="Mesa silla">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">Control del Juego</h2>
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
          <div><h3 class="card-title">Control del Juego</h3></div>
        </div>
      </div>
      <div class="card-body" style="padding: 0px !important">

        <div class="poker-room">
          <!-- Panel izquierdo - Información de Mesa -->
          <div class="left-panel">
            <div class="side-panel">
              <div class="panel-header"><i class="fas fa-table"></i> Mesa</div>
              <div class="panel-content">
                <div class="info-item">
                  <span class="label">Código:</span>
                  <span class="value highlight">{{ props.mesa.codigo }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Descripción:</span>
                  <span class="value highlight">{{ props.mesa.descripcion }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Max. Jugadores:</span>
                  <span class="value highlight">{{ props.mesa.max_jugadores }}</span>
                </div>
              </div>
            </div>
            <div class="side-panel mt-2">
              <div class="panel-header"><i class="fas fa-table"></i> Partida</div>
              <div class="panel-content" v-if="validarPartida">
                <div class="info-item">
                  <span class="label">Modalidad:</span>
                  <span class="value highlight">{{ modoJuegoLabel }}</span>
                </div>
                <div class="info-item">
                  <label class="label mb-1">Configurar modalidad:</label>
                  <select
                    v-model="modoJuegoSeleccion"
                    class="form-select form-select-sm mode-select"
                    @change="actualizarModoJuego"
                  >
                    <option
                      v-for="option in GAME_MODES"
                      :key="option.value"
                      :value="option.value"
                    >
                      {{ option.label }}
                    </option>
                  </select>
                  <button class="btn btn-link btn-sm p-0 mode-help-link" @click="mostrarInfoModoJuego">
                    ¿Cómo funciona cada modalidad?
                  </button>
                </div>

                <div class="info-item">
                  <span class="label">Código:</span>
                  <span class="value highlight">{{ partidaLive?.codigo ?? props.partida.codigo }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Estado:</span>
                  <span class="value highlight">{{ estadoPartidaActual }}</span>
                </div>
                <div class="info-item" v-if="esperandoGanador">
                  <span class="label text-warning">Showdown:</span>
                  <span class="value highlight text-warning">Esperando Decision de Ganador</span>
                </div>
                <div class="info-item">
                  <span class="label">Monto Total Bote:</span>
                  <span class="value highlight">{{
                    partidaLive?.monto_total_bote ?? props.partida.monto_total_bote
                  }}</span>
                </div>
                <div class="info-item">
                  <span class="label">Tiempo Turno:</span>
                  <span class="value highlight">{{ partidaLive?.tiempo_turno ?? props.partida.tiempo_turno }}</span>
                </div>

              </div>
            </div>
            <div class="side-panel mt-2">
              <div class="panel-header">
                <i class="fas fa-table"></i> Control del Juego
              </div>
              <div class="panel-content">
                <div class="action-buttons">
                  <PrimaryButton
                  
                    type="buttom"
                    @click="show_pregunta_iniciar_partida(props.mesa.id)"
                    
                  >
                    Iniciar Partida
                  </PrimaryButton>

                  <PrimaryButton
                    type="buttom"
                    @click="reloadPage"
                    title="Actualizar jugadores"
                    class="d-flex gap-2 justify-content-center align-items-center"
                  >
                  <i class="fas fa-sync-alt"></i>  Actualizar
                  </PrimaryButton>

                  <PrimaryButton
                    style="background: orange"
                    type="buttom"
                    @click="show_pregunta_pausar_partida(props.mesa.id)"
                    v-if="
                      validarPartida &&
                      ['activa', 'pausada'].includes(
                        String(estadoPartidaActual || '').toLowerCase().trim()
                      )
                    "
                  >
                    <span
                      v-if="
                        String(estadoPartidaActual || '').toLowerCase().trim() === 'activa'
                      "
                      >Pausar Partida</span
                    >
                    <span
                      v-if="
                        String(estadoPartidaActual || '').toLowerCase().trim() === 'pausada'
                      "
                      >Continuar Partida</span
                    >
                  </PrimaryButton>
                  <div class="d-flex flex-column gap-2" v-if="validarPartida && estadoPartidaActual != 'esperando_inicio'">
                    <!-- <PrimaryButton
                      type="buttom"
                      class="btn btn-info"
                      @click="submitPreflop()"
                    >
                      Cartas Preflop
                    </PrimaryButton> -->

                    <div class="d-flex flex-column gap-2" v-if="mostrarControlesRespaldoRondas">
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(2, 'flop', false)"
                        v-if="2 <= rondaDisponibleActual"
                      >
                        {{
                          modoJuegoLive === "manual"
                            ? "Mostrar Carta comunitaria Flop"
                            : "Mostrar Carta comunitaria Flop (respaldo)"
                        }}
                      </PrimaryButton>
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(3, 'turn', false)"
                        v-if="3 <= rondaDisponibleActual"
                      >
                        {{
                          modoJuegoLive === "manual"
                            ? "Mostrar Carta comunitaria Turn"
                            : "Mostrar Carta comunitaria Turn (respaldo)"
                        }}
                      </PrimaryButton>
                      <PrimaryButton
                        type="buttom"
                        class="btn btn-info"
                        @click="submitCartasComunitarias(4, 'river', false)"
                        v-if="4 <= rondaDisponibleActual"
                      >
                        {{
                          modoJuegoLive === "manual"
                            ? "Mostrar Carta comunitaria River"
                            : "Mostrar Carta comunitaria River (respaldo)"
                        }}
                      </PrimaryButton>
                      <button
                        class="btn btn-danger"
                        type="buttom"
                        @click="submitCartasComunitarias(4, 'river', true)"
                        v-if="5 <= rondaDisponibleActual"
                      >
                        Finalizar ronda (respaldo)
                      </button>
                    </div>
                    <div class="d-flex flex-column gap-2" v-if="mostrarControlesPostShowdown">
                      <button
                        v-if="esperandoGanador"
                        class="btn btn-warning w-100 fw-bold text-dark"
                        type="button"
                        @click="repartirSaldos"
                      >
                        <i class="fas fa-check-circle mx-1"></i>
                        Confirmar ganadores
                      </button>
                      <PrimaryButton type="buttom" @click="rondaNueva()">
                        Iniciar Nueva Partida
                      </PrimaryButton>
                      <PrimaryButton type="buttom" @click="finalizarPartida()">
                        Finalizar Partida
                      </PrimaryButton>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
           <!-- <div style="background-color: #1f2937;">
              <pre class="text-white">
              {{jugadores_partida}}
              <br>
              Ronda Disponible: {{ ronda_disponible }}
              <br>
              {{ cartas_comunitarias }}
            </pre>
           </div> -->
          
          <!-- Mesa central ovalada con jugadores -->
          <div class="table-container">
            <div class="oval-table">
              <!-- Contenedor principal de jugadores -->
              <div class="community-cards">
                <div
                  class="player-center-card"
                  v-for="(item, index) in jugadoresPartidaActual"
                  :key="index"
                >
                  <div class="row">
                    <div class="col-auto">
                      <div
                        class="player-center-avatar"
                        :style="{ backgroundColor: stringToColor(item.username) }"
                      >
                        {{ getInitials(item.name) }}
                      </div>
                    </div>
                    <div class="col align-content-center">
                      <div class="d-flex align-items-center">
                        {{ item.name }}
                        <i
                          v-if="item.detalle.es_ganador"
                          class="fas fa-crown text-warning ms-2"
                          title="Ganador"
                        ></i>
                      </div>
                    </div>
                  </div>
                  <div class="row m-0">
                    <div class="col-auto">
                      <div>
                        <span class="label">Rol:</span>
                        <small class="value highlight ms-1" v-if="item.detalle.is_dealer"
                          >Dealer
                        </small>
                        <small
                          class="value highlight ms-1"
                          v-if="item.detalle.is_small_blind"
                        >
                          Small blind</small
                        >
                        <small
                          class="value highlight ms-1"
                          v-if="item.detalle.is_big_blind"
                        >
                          Big Blind</small
                        >
                      </div>
                      <div>
                        <span class="label">Es ganador:</span>
                        <span class="value highlight ms-1" v-if="item.detalle.es_ganador"
                          >Si</span
                        >
                        <span class="value highlight ms-1" v-else>No</span>
                      </div>
                      <div>
                        <span class="label">Posición:</span>
                        <span class="value highlight ms-1">{{
                          item.detalle.posicion_jugador_en_silla
                        }}</span>
                      </div>
                      <div>
                        <span class="label">Apuesta:</span>
                        <span class="value highlight ms-1">{{
                          obtenerApuestaVisibleJugador(item)
                        }}</span>
                      </div>
                    </div>
                    <div class="col-auto">
                      <div>
                        <div class="d-flex justify-content-center gap-2">
                          <div
                            class="playing-card"
                            v-for="(itemcarta, index) in item.detalle.cartas"
                            :key="index"
                          >
                            <div class="card-value">{{ itemcarta.valor }}</div>
                            <div
                              class="card-suit"
                              :data-suit="suitSymbol(itemcarta.palo)"
                            >
                              {{ suitSymbol(itemcarta.palo) }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div
                    class="d-flex justify-content-center mt-1"
                    v-if="estadoRondaFinalizadaActual"
                  >
                    <button
                    :class="[
                        'btn btn-sm py-1 text-white', 
                        item.detalle.es_ganador ? 'btn-danger' : 'btn-success'
                      ]"
                      @click="asignarGanador(item)"
                    >
                    <i :class="['fas', item.detalle.es_ganador ? 'fa-times' : 'fa-trophy']"></i>
                    {{ item.detalle.es_ganador ? 'Quitar Ganador' : 'Winner' }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Cartas comunitarias debajo de los jugadores -->
              <div class="community-cards-below" v-if="cartasComunitarias.length > 0">
                <div class="info-item">
                  <span class="label">Cartas Comunitarias:</span>
                </div>
                <div class="community-cards" >
                  <div
                    class="playing-card community"
                    v-for="(item, index) in cartasComunitarias"
                    :key="index"
                  >
                    <div class="card-value">{{ item.valor }}</div>
                    <div class="card-suit" :data-suit="suitSymbol(item.palo)">
                      {{ suitSymbol(item.palo) }}
                    </div>
                  </div>
                </div>
              </div>

              <div
                class="community-cards-below"
                v-if="validarPartida && ['esperando_ganador', 'finalizada'].includes(estadoPartidaActual) && ganadoresPorBote.length"
              >
                <div class="pot-header text-white">
                  <div class="pot-title">
                    <span class="pot-label">Ganadores por bote:</span>
                  </div>
                </div>
                <div class="winner-details-list mt-2">
                  <div
                    class="winner-detail-item"
                    v-for="winner in ganadoresPorBote"
                    :key="`resumen-${winner.pot_id}-${winner.user_id}-${winner.jugada}`"
                  >
                    <strong>Pot {{ winner.pot_id }}</strong>
                    <span class="mx-1">•</span>
                    <strong>{{ winner.jugador_nombre }}</strong>
                    <span class="mx-1">•</span>
                    <span>{{ winner.jugada }}</span>
                    <span class="mx-1">•</span>
                    <span>{{ winner.monto_ganado }}</span>
                  </div>
                </div>
              </div>

              
              <div
                v-if="botesPartida && botesPartida.length && validarPartida && ['esperando_ganador', 'finalizada'].includes(estadoPartidaActual)"
              >
                <!-- GOOD  –  bote is in scope for *all* inner elements -->
                <div
                  v-for="bote in botesPartida"
                  :key="getPotId(bote)"
                  class="community-cards-below"
                >
                  <div class="pot-header text-white">
                    <div class="pot-title">
                      <span class="pot-label">Bote:</span>
                      <span class="pot-amount">{{ getPotAmount(bote) }}</span>
                    </div>

                    <div class="pot-actions">
                      <button
                        class="btn btn-info btn-sm btn-view-winner"
                        @click="verGanadorBote(getPotId(bote), partidaIdActual)"
                      >
                        <i class="fas fa-eye mx-1 text-white"></i>
                        {{ bote.ganador ? "Recalcular ganador" : "Ver ganador" }}
                      </button>

                      <span v-if="bote.ganador" class="winner-chip">
                        <i class="fas fa-trophy me-1"></i>
                        ¡Ganador del bote!
                        <span v-if="bote.ganador" class="winner-name">{{ bote.ganador.name }}</span>
                      </span>
                    </div>
                  </div>
                  <div class="community-cards">
                    <div v-for="player in bote.elegible_players" :key="player.user_id">
                      <div class="d-flex justify-content-between">
                        <span>{{ player.name }}</span>
                      </div>

                      <!-- player cards -->
                      <div
                        class="player-cards-container mb-2"
                        v-if="lookupPlayerCards(player.user_id).length"
                      >
                        <div
                          v-for="c in lookupPlayerCards(player.user_id)"
                          :key="c.valor + c.palo"
                          class="playing-card"
                          :class="getSuitColor(c.palo)"
                        >
                          <div class="card-content">
                            <div class="card-value">{{ c.valor }}</div>
                            <div class="card-suit">{{ suitSymbol(c.palo) }}</div>
                          </div>
                        </div>
                      </div>

                      <!-- Button area - always reserve space for consistent height -->
                      <div class="player-actions">
                        <button
                          v-if="esperandoGanador"
                          :class="[
                            'btn btn-sm text-white',
                            esGanadorDelBote(bote, player.user_id) ? 'btn-warning' : 'btn-success',
                          ]"
                          @click="asignarGanadorBote(getPotId(bote), player.user_id, { replaceExisting: true })"
                        >
                          <i class="fas fa-thumbs-up mx-1"></i> Ganador único
                        </button>
                        <button
                          v-if="esperandoGanador"
                          class="btn btn-sm btn-outline-info text-white"
                          @click="asignarEmpateBote(getPotId(bote), player.user_id, bote)"
                        >
                          <i class="fas fa-equals mx-1"></i> Asignar empate
                        </button>
                        <!-- Empty space placeholder when action buttons are hidden -->
                        <div v-if="!esperandoGanador" class="button-placeholder"></div>
                      </div>
                    </div>
                  </div>
                  <div
                    v-if="bote.winner_details && bote.winner_details.length"
                    class="winner-details-list mt-2"
                  >
                    <div
                      class="winner-detail-item"
                      v-for="winner in bote.winner_details"
                      :key="`${getPotId(bote)}-${winner.user_id}-${winner.jugada}`"
                    >
                      <strong>{{ winner.username || winner.name || `Jugador ${winner.user_id}` }}</strong>
                      <span class="mx-1">•</span>
                      <span>{{ winner.jugada }}</span>
                      <span class="mx-1">•</span>
                      <span>{{ winner.monto_ganado }}</span>
                      <span
                        v-if="winner.cartas_finales && winner.cartas_finales.length"
                        class="mx-1"
                      >
                        •
                        {{
                          winner.cartas_finales
                            .map((c) => `${c.valor} ${suitSymbol(c.palo)}`)
                            .join(" - ")
                        }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <CancelButton :href="route('mesa.listar')">
            <i class="fas fa-reply"></i> &nbsp; Salir
          </CancelButton>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.contador {
  width: 2rem;
}
.carta_palo_jugador {
  font-size: 13px;
}

.item_jugador {
  width: 15rem;
}

.playing-card {
  width: 60px;
  height: 90px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 0.5rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  font-weight: 600;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  transition: transform 0.2s;
}

.playing-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.playing-card.community {
  /* width: 80px; */
  /* height: 120px; */
  font-size: 1.25rem;
  background: #f8fafc;
  border: 2px solid #e2e8f0;
}

.card-value {
  font-size: 20px;
  color: #2d3748;
  font-weight: 800;
  /* margin-bottom: 0.25rem; */
}

.card-suit {
  font-size: 1.5rem;
  line-height: 1;
}

.card-suit[data-suit="♥"],
.card-suit[data-suit="♦"] {
  color: #e53e3e;
}

.card-suit[data-suit="♠"],
.card-suit[data-suit="♣"] {
  color: #2d3748;
}

/* Layout principal */
.poker-room {
  display: grid;
  grid-template-columns: 20% 1fr;
  height: 100%;
  gap: 15px;
  padding: 20px;
  box-sizing: border-box;
  color: white;
  font-family: "Arial", sans-serif;
}

/* Paneles laterales */
.side-panel {
  background: rgba(0, 40, 20, 0.8);
  border-radius: 10px;
  border: 1px solid rgba(212, 175, 55, 0.3);
  box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.panel-header {
  background: rgba(0, 80, 40, 0.9);
  /* color: #d4af37; */
  padding: 12px 15px;
  font-size: 1.1rem;
  font-weight: bold;
  border-bottom: 1px solid rgba(212, 175, 55, 0.2);
  display: flex;
  align-items: center;
  gap: 10px;
}

.panel-content {
  padding: 15px;
  flex-grow: 1;
  display: flex;
  flex-direction: column;
}

/* Información de mesa */
.info-item {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
  padding-bottom: 12px;
  border-bottom: 1px dashed rgba(255, 255, 255, 0.1);
  flex-wrap:wrap;
}

.mode-select {
  width: 100%;
  margin-top: 6px;
}

.mode-help-link {
  color: #facc15 !important;
  text-decoration: underline;
  margin-top: 6px;
}

.label {
  color: #d4af37;
  font-weight: bold;
}

.value {
  color: white;
}

.highlight {
  color: white;
  font-weight: bold;
  text-shadow: 0 0 5px rgba(255, 204, 0, 0.5);
}

/* Botones de acción */
.action-buttons {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 15px;
  width: 100%;
}

.poker-btn {
  padding: 10px;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s;
}

.poker-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.poker-btn:active {
  transform: translateY(0);
}

.fold {
  background: #dc3545;
  color: white;
}

.call {
  background: #28a745;
  color: white;
}

.raise {
  background: #ffc107;
  color: #212529;
}

/* Mesa central */
.table-container {
  position: relative;
  width: 100%;
  height: 100%;
  /* display: flex; */
  justify-content: center;
  align-items: center;
}

.oval-table {
  position: relative;
  width: 100%;
  height: 100%;
  background: #0b4b34;
  border-radius: 20px;
  border: 15px solid #1a3a2a;
  box-shadow: inset 0 0 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(0, 0, 0, 0.8);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  padding: 20px;
}

/* Contenedor de jugadores en el centro */
.players-center-container {
  display: flex;
  /* grid-template-columns: repeat(3, 1fr); */
  gap: 15px;
  width: 90%;
  margin: 0 auto;
}

.player-center-card {
  background: rgba(0, 60, 30, 0.7);
  border-radius: 10px;
  padding: 15px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  position: relative;
  border: 2px solid transparent;
  transition: all 0.3s ease;
  /* width: 250px; */
}

.player-center-card.active {
  border-color: #d4af37;
  box-shadow: 0 0 15px rgba(212, 175, 55, 0.5);
  transform: translateY(-5px);
}

.player-center-card.folded {
  opacity: 0.6;
}

.player-center-card.self {
  border-color: #17a2b8;
}

.player-center-avatar {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  color: white;
  position: relative;
}

.dealer-chip {
  position: absolute;
  bottom: -5px;
  right: -5px;
  width: 20px;
  height: 20px;
  background: white;
  color: black;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.7rem;
  font-weight: bold;
}

.player-center-info {
  text-align: center;
}

.player-center-name {
  font-weight: bold;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 120px;
}

.player-center-stats {
  display: flex;
  gap: 10px;
  margin-top: 5px;
}

.player-center-chips {
  color: #d4af37;
  font-weight: bold;
}

.player-center-bet {
  background: #d4af37;
  color: #0a3a2a;
  border-radius: 15px;
  padding: 2px 8px;
  font-size: 0.8rem;
  font-weight: bold;
}

.player-center-cards {
  display: flex;
  gap: 5px;
  margin-top: 5px;
}

.player-center-status {
  position: absolute;
  top: 5px;
  right: 5px;
  display: flex;
  flex-direction: column;
  align-items: center;
  font-size: 0.8rem;
}

.player-center-status i {
  font-size: 1rem;
}

.text-success {
  color: #28a745;
}

.text-danger {
  color: #dc3545;
}

.text-warning {
  color: #ffc107;
}

/* Cartas comunitarias */
.community-cards-below {
  margin-top: 30px;
  background: rgba(0, 40, 20, 0.8);
  border-radius: 10px;
  padding: 15px;
  /* width: 80%; */
  border: 1px solid rgba(212, 175, 55, 0.3);
}

.section-title {
  color: #d4af37;
  margin-bottom: 10px;
  font-size: 1.1rem;
  text-shadow: 0 0 5px rgba(0, 0, 0, 0.7);
}

.community-cards {
  display: flex;
  justify-content: center;
  gap: 10px;
}

.poker-card {
  width: 50px;
  height: 70px;
  background: white;
  border-radius: 5px;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 1.2rem;
  font-weight: bold;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
  position: relative;
  color: #333;
}

.poker-card:before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  border-radius: 5px;
  border: 1px solid rgba(0, 0, 0, 0.2);
}

.poker-card[class*="♥"],
.poker-card[class*="♦"] {
  color: #d40000;
}

.mini-card {
  width: 30px;
  height: 45px;
  font-size: 0.9rem;
  line-height: 45px;
}

/* Modal para subir apuesta */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.raise-modal {
  background: linear-gradient(to bottom, #0a3a2a, #062318);
  border: 1px solid #d4af37;
  border-radius: 10px;
  padding: 20px;
  width: 350px;
  max-width: 90%;
  box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
}

.raise-modal h3 {
  margin-top: 0;
  color: #d4af37;
  text-align: center;
}

.raise-options {
  margin: 20px 0;
}

.slider-container {
  margin-bottom: 20px;
}

.slider-container input[type="range"] {
  width: 100%;
  margin-bottom: 5px;
}

.slider-values {
  display: flex;
  justify-content: space-between;
  font-size: 0.8rem;
  color: #d4af37;
}

.raise-amount {
  display: flex;
  justify-content: space-between;
  margin-bottom: 15px;
  font-size: 1.1rem;
}

.raise-amount .label {
  color: white;
}

.raise-amount .value {
  color: #ffcc00;
  font-weight: bold;
}

.quick-buttons {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
}

.quick-buttons button {
  flex: 1;
  padding: 8px;
  background: rgba(212, 175, 55, 0.2);
  border: 1px solid #d4af37;
  border-radius: 5px;
  color: #d4af37;
  cursor: pointer;
  transition: all 0.2s;
}

.quick-buttons button:hover {
  background: rgba(212, 175, 55, 0.4);
}

.modal-actions {
  display: flex;
  gap: 10px;
}

.modal-actions button {
  flex: 1;
  padding: 10px;
  border: none;
  border-radius: 5px;
  font-weight: bold;
  cursor: pointer;
}

.cancel-btn {
  background: #6c757d;
  color: white;
}

.confirm-btn {
  background: #d4af37;
  color: #0a3a2a;
}

/* Animaciones */
@keyframes pulse {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
  }
}

/* Responsividad */
@media (max-width: 1200px) {
  .poker-room {
    grid-template-rows: auto 1fr auto;
  }

  .players-center-container {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .poker-room {
    grid-template-columns: 1fr;
    grid-template-rows: auto 1fr auto;
  }

  .side-panel {
    width: 100%;
  }

  .players-center-container {
    grid-template-columns: 1fr;
  }

  .oval-table {
    width: 100%;
    height: 100%;
  }

  .table-container {
    order: 1;
  }
}

/* Player cards styling */
.player-cards-container {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.playing-card {
  width: 60px;
  height: 84px;
  border-radius: 8px;
  border: 2px solid #333;
  background: linear-gradient(145deg, #ffffff, #f8f9fa);
  box-shadow: 0 3px 6px rgba(0, 0, 0, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  font-weight: bold;
  transition: transform 0.2s ease;
}

.playing-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 5px 12px rgba(0, 0, 0, 0.3);
}

.card-content {
  text-align: center;
  line-height: 1;
}

.card-value {
  font-size: 14px;
  font-weight: bold;
  margin-bottom: 4px;
}

.card-suit {
  font-size: 16px;
  line-height: 1;
}

.red-suit {
  color: #dc3545;
}

.black-suit {
  color: #212529;
}

/* Winner badge styling */
.badge.bg-success {
  background: linear-gradient(135deg, #28a745, #20c997) !important;
  box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

.badge.bg-warning {
  background: linear-gradient(135deg, #ffc107, #ffdb4d) !important;
  box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
  border: 1px solid #f0ad4e;
}

/* Player section separation */
.player-card {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  padding: 15px;
  backdrop-filter: blur(5px);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
}

.player-card:hover {
  background: rgba(255, 255, 255, 0.08);
  border-color: rgba(255, 255, 255, 0.2);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.player-card + .player-card {
  border-top: 2px solid rgba(212, 175, 55, 0.3);
  margin-top: 20px;
}

/* Player header styling for consistent heights */
.player-header { display: grid; grid-template-rows: 20px 24px; align-items: start; }
.player-name { font-size: 1.05rem; line-height: 20px; font-weight: 600; }
.winner-badge, .winner-placeholder { height: 24px; display: flex; align-items: center; }
.winner-placeholder { visibility: hidden; }
.player-card { display: flex; flex-direction: column; }

.player-cards-container {
  flex: 1;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: flex-start;
}

/* Ensure both player boxes align and match heights naturally */
.players-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  align-items: stretch; /* stretch cards to same height */
}

.players-grid .player-card {
  height: 100%;
}

/* When using the two-column grid, don't add vertical separation rules */
.players-grid .player-card + .player-card {
  border-top: none;
  margin-top: 0;
}

/* Button area styling for consistent heights */
.player-actions {
  min-height: 35px;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: flex-start;
  margin-top: 10px;
}

.button-placeholder {
  height: 31px; /* Same height as btn-sm */
  width: 100%;
}

.winner-details-list {
  padding: 10px;
  border-radius: 8px;
  background: rgba(0, 0, 0, 0.35);
}

.winner-detail-item {
  color: #f8fafc;
  font-size: 13px;
  line-height: 1.5;
}
</style>
