<script setup>
import { onMounted } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import Sweetpage_message from "@/Pages/Utils/Sweetpage_message";
import Pagination from "../../GlobalComponents/Pagination.vue";
import TableFilter from "@/Components/TableComponent.vue";

defineProps({
  lista: Array,
  title: String,
});
const title = "Mesas";
const url_page = {
  listar:"mesa.listar",
  index: "mesa.index",
  create: "mesa.create",
  edit: "mesa.edit",
  delete: "mesa.delete",
  dispositivos: "mesa.dispositivos",
  sillas: "mesa.sillas",
  crear_partida: "mesa.crear_partida",
  finalizar_grupo: "mesa.finalizar_grupo",
  abrir_mesa: "mesa.abrir_mesa",
  cerrar_mesa: "mesa.cerrar_mesa",
  controlar_juego: "mesa.controlar_juego",
  vista_control_juego: "mesa.vista_grafica",
  configuracion_partida_actual: "mesa.configuracion_partida_actual",
};
var mesa_selec = null;

const delete_Registro = async (id) => {
  let resp = await Sweetpage_message.delete_register_confirmation();
  if (resp) {
    router.post(
      route(url_page.delete),
      {
        id: id,
      },
      {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
      }
    );
  }
};
const finalizar_grupo = async (id) => {
  let title_sw = "Estas seguro que quieres finalizar grupos jugados";
  let resp = await Sweetpage_message.accion_con_confirmation(title_sw);
  if (resp) {
    router.post(
      route(url_page.finalizar_grupo),
      {
        id: id,
      },
      {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
      }
    );
  }
};

const cerrar_mesa = async (id) => {
  try {
    let title_sw = "Estas seguro que quieres finalizar grupos jugados";
    let resp = await Sweetpage_message.accion_con_confirmation(title_sw);
    if (resp) {
      router.post(
        route(url_page.cerrar_mesa),
        {
          id: id,
        },
        {
          preserveState: false,
          onSuccess: () => showSweetMessage(true),
          onError: () => showSweetMessage(false),
        }
      );
    }
  } catch (error) {
    showSweetMessage(false);
    console.log(error);
  }
};

const abrir_mesa = async (id) => {
  let title_sw = "Estas seguro que quieres abrir la mesa";
  let resp = await Sweetpage_message.accion_con_confirmation(title_sw);
  if (resp) {
    router.post(
      route(url_page.abrir_mesa),
      {
        id: id,
      },
      {
        preserveState: false,
        onSuccess: () => showSweetMessage(true),
        onError: () => showSweetMessage(false),
      }
    );
  }
};

function mostrar_mensaje(titulo, texto) {
  Swal.fire({
    title: titulo,
    text: texto,
    icon: "info",
  });
}
function show_pregunta(mesa) {
  Swal.fire({
    title: "¿Está seguro de crear la partida?",
    text: "",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si",
  }).then((result) => {
    if (result.isConfirmed) {
      this.mesa_selec = mesa;
      this.action_post_create();
    }
  });
}
function show_pregunta_iniciar_partida(mesa) {
  Swal.fire({
    title: "¿Está seguro de iniciar la partida?",
    text: "",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si",
  }).then((result) => {
    if (result.isConfirmed) {
      this.mesa_selec = mesa;
      this.action_post_inciar_partida();
    }
  });
}
function show_pregunta_pausar_partida(mesa) {
  Swal.fire({
    title: "¿Está seguro de pausar la partida?",
    text: "",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si",
  }).then((result) => {
    if (result.isConfirmed) {
      this.mesa_selec = mesa;
      this.action_post_pausar_partida();
    }
  });
}

function show_pregunta_continuar_partida(mesa) {
  Swal.fire({
    title: "¿Está seguro de continuar la partida?",
    text: "",
    icon: "question",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si",
  }).then((result) => {
    if (result.isConfirmed) {
      this.mesa_selec = mesa;
      this.action_post_continuar_partida();
    }
  });
}

function validar_respuesta(data) {
  if (data.code === 200 && data.status === "success") {
    return true;
  }
  return false;
}
function delay(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}
async function action_post_create() {
  let data = {
    mesa_id: this.mesa_selec.id,
  };

  let resp = await axios.post("/admin/create_partida", data, null);

  if (this.validar_respuesta(resp.data)) {
    await this.mostrar_mensaje("Partida", resp.data.message);
    await this.delay(2000);

    router.get(route("mesa.index"));
    this.mesa_selec = null;
  } else {
    this.mostrar_mensaje("Partida", resp.data.message);
  }
}

async function action_post_inciar_partida() {
  let data = {
    mesa_id: this.mesa_selec.id,
  };

  let resp = await axios.post("/admin/iniciar_partida", data, null);

  if (this.validar_respuesta(resp.data)) {
    await this.mostrar_mensaje("Partida", resp.data.message);
    await this.delay(2000);

    router.get(route("mesa.index"));
    this.mesa_selec = null;
  } else {
    this.mostrar_mensaje("Partida", resp.data.message);
  }
}

async function action_post_pausar_partida() {
  let data = {
    mesa_id: this.mesa_selec.id,
  };

  let resp = await axios.post("/admin/pausar_partida", data, null);

  if (this.validar_respuesta(resp.data)) {
    await this.mostrar_mensaje("Partida", resp.data.message);
    await this.delay(2000);

    router.get(route("mesa.index"));
    this.mesa_selec = null;
  } else {
    this.mostrar_mensaje("Partida", resp.data.message);
  }
}

async function action_post_continuar_partida() {
  let data = {
    mesa_id: this.mesa_selec.id,
  };

  let resp = await axios.post("/admin/continuar_partida", data, null);

  if (this.validar_respuesta(resp.data)) {
    await this.mostrar_mensaje("Partida", resp.data.message);
    await this.delay(2000);

    router.get(route("mesa.index"));
    this.mesa_selec = null;
  } else {
    this.mostrar_mensaje("Partida", resp.data.message);
  }
}
const validar_crear_partida = (mesa) => {
  if (
    mesa.total_user_dispositivos_conectados >= mesa.min_jugadores &&
    mesa.partidas_esperando_inicio === 0 &&
    mesa.partidas_activa === 0 &&
    mesa.partidas_pausada === 0
  ) {
    return true;
  }
  return false;
};
const validar_iniciar_partida = (mesa) => {
  if (mesa.cant_silla_ocupado >= mesa.min_jugadores && mesa.partidas_esperando_inicio === 1) {
    return true;
  }
  return false;
};

const validar_pausar_partida = (mesa) => {
  if (
    mesa.total_user_dispositivos_conectados >= mesa.min_jugadores &&
    mesa.partidas_en_curso === 1
  ) {
    return true;
  }
  return false;
};

const validar_continuar_partida = (mesa) => {
  if (
    mesa.total_user_dispositivos_conectados >= mesa.min_jugadores &&
    mesa.partidas_pausada === 1
  ) {
    return true;
  }
  return false;
};
const showSweetMessage = (estado) => {
  Sweetpage_message.show_message_alert(estado);
};

function get_estado(item) {
  if (item.partidas_cerrada > 0) {
    return "Cerrada";
  }
  if (item.partidas_activa > 0) {
    return "Activa";
  }
  if (item.partidas_pausada > 0) {
    return "En pausa";
  }
  if (item.partidas_finalizada > 0) {
    return "Finalizada";
  }
  return "Esperando inicio";
}
function validate_partida(item) {
  if (
    item.total_usuario_conectado >= 2
  ) {
    return true;
  }
  return false;
}
onMounted(() => {
});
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
          <div><h3 class="card-title">Mesas</h3></div>
        </div>
      </div>
      <div class="card-body">
        <div class="d-flex gap-2" style="gap:1rem;">
          <inertia-link
            :href="route(url_page.create)"
            class="btn btn-success btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-plus"></i> &nbsp;Crear
          </inertia-link>
          <inertia-link
            :href="route(url_page.listar)"
            class="btn btn-info btn-sm float-right text-white"
            type="button"
          >
            <i class="fas fa-sync-alt"></i>
          </inertia-link>

          

        </div>

        <TableFilter
          ref="compTablaFiltro"
          sort-by="id"
          :ascending="false"
          :headers="[
            {
              key: 'descripcion',
              label: 'Descripción',
            },
            {
              key: 'modalidad',
              label: 'Modalidad',
            },
            {
              key: 'max_jugadores',
              label: 'Max. Jugadores',
            },
            {
              key: 'total_user_dispositivos',
              label: 'Cant. Disp.',
            },
            {
              key: 'total_user_dispositivos_conectados',
              label: 'Disp. Conect.',
            },
            {
              key: 'jugadores_activos',
              label: 'Jug. Activos',
            },
            {
              key: 'estado_mesa',
              label: 'Estado Mesa',
            },
            {
              key: 'partidas_esperando_inicio',
              label: 'Estado Partida',
            },
          ]"
          fetch-url="/admin/mesa-paginar"
          model-key="data"
        >
          <template #cells="{ key, item, value }">
            <span v-if="key === 'total_user_dispositivos'">
              <span
                class="badge bg-info text-dark fs-6"
                v-if="item.total_user_dispositivos >= 1"
                >{{ item.total_user_dispositivos }}</span
              >
              <span class="badge text-dark fs-6" style="background: gray" v-else>{{
                item.total_user_dispositivos
              }}</span>
            </span>
            <span v-else-if="key === 'total_user_dispositivos_conectados'">
              <span
                class="badge text-dark fs-6"
                style="background: green"
                v-if="item.total_user_dispositivos_conectados >= 1"
                >{{ item.total_user_dispositivos_conectados }}</span
              >
              <span class="badge text-dark fs-6" style="background: gray" v-else>{{
                item.total_user_dispositivos_conectados
              }}</span>
            </span>
            <span v-else-if="key === 'jugadores_activos'">
              <span
                class="badge text-dark fs-6"
                style="background: green"
                v-if="item.jugadores_activos >= 1"
                >{{ item.jugadores_activos }}</span
              >
              <span class="badge text-dark fs-6" style="background: gray" v-else>{{
                item.jugadores_activos
              }}</span>
            </span>
            
            <span v-else-if="key === 'estado_mesa'">
              <strong
                class="fw-bold badge text-dark fs-6 text-capitalize"
                style="background: #4cbb17; font-family: math"
              >
                {{ item.estado_mesa }}</strong
              >
            </span>
            <span v-else-if="key === 'partidas_esperando_inicio'">
              <span class="badge text-dark fs-6" style="background: gray">{{
                get_estado(item)
              }}</span>
            </span>
            <span v-else>
              {{ value }}
            </span>

            
          </template>
          <template #actions="{ item }">
            <div class="d-flex gap-2">
              <inertia-link
                :href="route(url_page.edit, item.slug)"
                class="btn btn-success btn-sm text-white"
                as="button"
                type="button"
                title="Editar"
              >
                <i class="fas fa-edit"></i>
              </inertia-link>

              <inertia-link
                :href="route(url_page.dispositivos, item.slug)"
                class="btn btn-success btn-sm text-white ms-1"
                as="button"
                type="button"
                title="Dispositivos"
              >
                <i class="fas fa-tablet-alt"></i>
              </inertia-link>
              <inertia-link
                :href="route(url_page.sillas, item.slug)"
                class="btn btn-success btn-sm text-white ms-1"
                as="button"
                type="button"
                title="Sillas"
              >
                <i class="fas fa-chair"></i>
              </inertia-link>

              <inertia-link
                v-if="validate_partida(item)"
                :href="route(url_page.controlar_juego, item.slug)"
                class="btn btn-info btn-sm ms-1"
                as="button"
                type="button"
                title="Controlar Juego"
              >
                <i class="fas fa-gamepad"></i>
              </inertia-link>
              <button
                v-if="item.partidas_activa >= 1"
                class="btn btn-danger btn-sm text-white ms-1"
                as="button"
                type="button"
                title="Cerrar Juegos"
                @click="cerrar_mesa(item.id)"
              >
                <i class="fas fa-stop"></i>
              </button>
              <button
                v-if="item.partidas_cerrada >= 1"
                class="btn btn-success btn-sm text-white ms-1"
                as="button"
                type="button"
                title="Abrir Juegos"
                @click="abrir_mesa(item.id)"
              >
                <i class="fas fa-play"></i>
              </button>
              <button
                v-if="item.partidas_cerrada >= 1"
                class="btn btn-danger btn-sm ms-1"
                @click="delete_Registro(item.id)"
                title="Eliminar"
              >
                <i class="fas fa-trash-alt"></i>
              </button>

              <inertia-link
                       :href="route(url_page.vista_control_juego, item.slug)"
                  class="btn btn-sm text-white ms-1"
                  style="background:#6366f1"
                  as="button"
                  type="button"
                  title="Vista gráfica de la mesa"
              >
                    <i class="fas fa-table"></i>
              </inertia-link>

               <inertia-link
              :href="route(url_page.configuracion_partida_actual,item.slug)"
              class="btn btn-info btn-sm float-right text-white"
              type="button"
            >
           <i class="fas fa-cog"></i>
            </inertia-link>



            </div>
          </template>
        </TableFilter>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.btn-opciones {
  margin: 1px;
}
.card .table {
  margin-bottom: 2px !important;
}
</style>
