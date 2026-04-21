<template>
  <aside
    :class="[
      'bg-dark text-white p-3',
      collapsed ? 'd-none' : 'd-block', // ocultar o mostrar dinámicamente
      'd-md-block', // forzar visibilidad en pantallas grandes
    ]"
    class="sidebar bg-dark text-white p-3 pt-md-5"
  >
    <ul class="nav flex-column pt-5 pt-md-4">
      <!-- Enlace de ejemplo -->

      <li class="nav-item" :class="{ active: route().current('admin.home') }">
        <inertia-link
          :href="route('admin.home')"
          :active="route().current('admin.home')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fa fa-home"></i>
          </span>
          <span class="sidebar-text">Home</span>
        </inertia-link>
      </li>

      <li class="nav-item" :class="{ active: route().current('mesa.listar') }">
        <inertia-link
          :href="route('mesa.listar')"
          :active="route().current('mesa.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-table"></i>
          </span>
          <span class="sidebar-text">Mesas </span>
        </inertia-link>
      </li>
      <li class="nav-item" :class="{ active: route().current('partida.listar') }">
        <inertia-link
          :href="route('partida.listar')"
          :active="route().current('partida.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
               <i class="fas fa-coins text-yellow-500"></i>
          </span>
          <span class="sidebar-text">Partidas </span>
        </inertia-link>
      </li>
       <li class="nav-item" :class="{ active: route().current('monitoreo.historial_partidas') }">
        <inertia-link
          :href="route('monitoreo.historial_partidas')"
          :active="route().current('monitoreo.historial_partidas')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
               <i class="fas fa-coins text-yellow-500"></i>
          </span>
          <span class="sidebar-text">Historial Partidas </span>
        </inertia-link>
      </li>
       <!-- <li class="nav-item" :class="{ active: route().current('partida.historial') }">
        <inertia-link
          :href="route('partida.historial')"
          :active="route().current('partida.historial')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
              <i class="fas fa-history"></i>
          </span>
          <span class="sidebar-text">Historial Partida </span>
        </inertia-link>
      </li> -->

      <li class="nav-item" :class="{ active: route().current('user.vista_360') }">
        <inertia-link
          :href="route('user.vista_360')"
          :active="route().current('user.vista_360')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
               <i class="fas fa-coins text-yellow-500"></i>
          </span>
          <span class="sidebar-text">Vista 360</span>
        </inertia-link>
      </li>

      <li class="nav-item" :class="{ active: route().current('dispositivo.listar') }">
        <inertia-link
          :href="route('dispositivo.listar')"
          :active="route().current('dispositivo.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-tablet-alt"></i>
          </span>
          <span class="sidebar-text">Dispositivos </span>
        </inertia-link>
      </li>

      <li class="nav-item" :class="{ active: route().current('user.listar') }">
        <inertia-link
          :href="route('user.listar')"
          :active="route().current('user.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-users"></i>
          </span>
          <span class="sidebar-text">Jugadores </span>
        </inertia-link>
      </li>
      <li class="nav-item" :class="{ active: route().current('carta.listar') }">
        <inertia-link
          :href="route('carta.listar')"
          :active="route().current('carta.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-layer-group"></i>
          </span>
          <span class="sidebar-text">Cartas </span>
        </inertia-link>
      </li>
      <!-- ...otros enlaces que ya tienes -->
      <li class="nav-item" :class="{ active: route().current('saldo.listar') }">
        <inertia-link
          :href="route('saldo.listar')"
          :active="route().current('saldo.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-money-check-alt"></i>
          </span>
          <span class="sidebar-text">Saldo</span>
        </inertia-link>
      </li>
      <!-- <li class="nav-item" :class="{ active: route().current('monitoreo.listar') }">
        <inertia-link
          :href="route('monitoreo.listar')"
          :active="route().current('monitoreo.listar')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-table"></i>
          </span>
          <span class="sidebar-text">Monitoreo</span>
        </inertia-link>
      </li> -->
 


      <li
        class="nav-item"
        :class="{
          active:
            route().current('motivos.index') ||
            route().current('configuracion.index'),
        }"
      >
        <div class="nav-link" @click="toggleSubmenu">
          <span class="sidebar-icon">
            <i class="fas fa-table"></i>
          </span>
          <span class="sidebar-text">Configuración</span>
          <span class="sidebar-chevron">
            &nbsp;<i class="fas fa-chevron-right" v-if="!submenuOpen"></i>
            <i class="fas fa-chevron-down" v-if="submenuOpen"></i>
          </span>
        </div>
        <ul class="submenu" :class="{ show: submenuOpen }">
          <li
            class="nav-item"
            :class="{ active: route().current('monedas_predefinidas.index') }"
          >
            <inertia-link
              :href="route('monedas_predefinidas.index')"
              :active="route().current('monedas_predefinidas.index')"
              class="nav-link"
            >
              <span class="sidebar-icon">
                <i class="fas fa-coins"></i>
              </span>
              <span class="sidebar-text">Fichas</span>
            </inertia-link>
          </li>
           <li
            class="nav-item"
            :class="{ active: route().current('motivos.index') }"
          >
            <inertia-link
              :href="route('motivos.index')"
              :active="route().current('motivos.index')"
              class="nav-link"
            >
              <span class="sidebar-icon">
                <i class="fas fa-tag"></i>
              </span>
              <span class="sidebar-text">Motivos</span>
            </inertia-link>
          </li>
          <li
            class="nav-item"
            :class="{ active: route().current('configuracion.index') }"
          >
            <inertia-link
              :href="route('configuracion.index')"
              :active="route().current('configuracion.index')"
              class="nav-link"
            >
              <span class="sidebar-icon">
                <i class="fas fa-cog"></i>
              </span>
              <span class="sidebar-text">Parámetros Generales</span>
            </inertia-link>
          </li>
          <!-- Puedes agregar más elementos de submenú aquí -->
        </ul>
      </li>



        <li class="nav-item" :class="{ active: route().current('bitacora.index') }">
        <inertia-link
          :href="route('bitacora.index')"
          :active="route().current('bitacora.index')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-book"></i>
          </span>
          <span class="sidebar-text">Bitácora</span>
        </inertia-link>
      </li>

      <!-- Botón Salir -->
      <li role="separator" class="dropdown-divider mt-4 mb-3 border-gray-700"></li>
      <li class="nav-item">
        <button
          class="btn btn-secondary d-flex align-items-center justify-content-center btn-upgrade-pro"
          @click="logout"
        >
          <span
            class="sidebar-icon d-inline-flex align-items-center justify-content-center"
          >
            <i class="fas fa-sign-out-alt"></i>
          </span>
          &nbsp; Cerrar Sesión
        </button>
      </li>
    </ul>
  </aside>
</template>

<script>
export default {
  props: {
    collapsed: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      submenuOpen: false,
    };
  },
  methods: {
    toggleSubmenu() {
      this.submenuOpen = !this.submenuOpen;
    },
    handleClick() {
      // Ocultar sidebar en móviles
      if (window.innerWidth < 768) {
        this.$emit("close-sidebar");
      }
    },
    logout() {
      this.$inertia.post(route("logout"));
    },
  },
};
</script>

<style>
@media (min-width: 768px) {
  .sidebar {
    width: 100%;
    max-width: 320px !important;
  }
}

@media (min-width: 992px) {
  .content {
    margin-left: 320px !important;
  }
}
.submenu {
  display: none;
  list-style: none;
  padding-left: 1.5rem;
  margin-top: 0;
}

.submenu.show {
  display: block;
}

.sidebar-chevron {
  margin-left: auto;
  transition: transform 0.3s ease;
}

.submenu.show ~ .nav-link .sidebar-chevron i {
  transform: rotate(180deg);
}
</style>
