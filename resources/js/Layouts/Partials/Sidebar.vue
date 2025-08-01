<template>
  <aside
    :class="[
      'bg-dark text-white p-3',
      collapsed ? 'd-none' : 'd-block', // ocultar o mostrar dinámicamente
      'd-md-block' // forzar visibilidad en pantallas grandes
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

       <li class="nav-item " :class="{ 'active': route().current('mesa.listar')}">
            <inertia-link :href="route('mesa.listar')"
                          :active="route().current('mesa.listar')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-table"></i>
                        </span>
                <span class="sidebar-text">Mesas </span>
            </inertia-link>
        </li>

        <li class="nav-item " :class="{ 'active': route().current('dispositivo.listar')}">
                <inertia-link :href="route('dispositivo.listar')"
                            :active="route().current('dispositivo.listar')" class="nav-link"    @click="handleClick">
                    <span class="sidebar-icon">
                        <i class="fas fa-tablet-alt"></i>
                            </span>
                    <span class="sidebar-text">Dispositivos </span>
                </inertia-link>
            </li>


        <li class="nav-item " :class="{ 'active': route().current('user.listar')}">
            <inertia-link :href="route('user.listar')"
                          :active="route().current('user.listar')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-users"></i>
                        </span>
                <span class="sidebar-text">Jugadores </span>
            </inertia-link>
        </li>
        <li class="nav-item " :class="{ 'active': route().current('carta.listar')}">
            <inertia-link :href="route('carta.listar')"
                          :active="route().current('carta.listar')" class="nav-link"  @click="handleClick">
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
 <li class="nav-item" :class="{ active: route().current('motivos_retiro.index') }">
        <inertia-link
          :href="route('motivos_retiro.index')"
          :active="route().current('motivos_retiro.index')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
         <i class="fas fa-cash-register"></i>
          </span>
          <span class="sidebar-text">Configuración cajero</span>
        </inertia-link>
      </li>   

       <li class="nav-item" :class="{ active: route().current('configuracion.index') }">
        <inertia-link
          :href="route('configuracion.index')"
          :active="route().current('configuracion.index')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
          <i class="fas fa-book"></i>
          </span>
          <span class="sidebar-text">Configuracion</span>
        </inertia-link>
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
          <span class="sidebar-icon d-inline-flex align-items-center justify-content-center">
            <i class="fas fa-sign-out-alt"></i>
          </span>
          &nbsp Cerrar Sesión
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
  methods: {
    handleClick() {
      // Ocultar sidebar en móviles
      if (window.innerWidth < 768) {
        this.$emit('close-sidebar')
      }
    },
    logout() {
      this.$inertia.post(route('logout'))
    },
  },
}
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



</style>
