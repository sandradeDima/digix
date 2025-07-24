<template>
  <aside
    :class="[
      'bg-dark text-white p-3',
      collapsed ? 'd-none' : 'd-block', // ocultar o mostrar dinámicamente
      'd-md-block' // forzar visibilidad en pantallas grandes
    ]"
    class="sidebar"
  >
    <ul class="nav flex-column pt-3 pt-md-0">
      <!-- Enlace de ejemplo -->
      <li class="nav-item" :class="{ active: route().current('admin.home') }">
        <inertia-link
          :href="route('admin.home')"
          :active="route().current('admin.home')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fa fa-chart-bar"></i>
          </span>
          <span class="sidebar-text">Home</span>
        </inertia-link>
      </li>

       <li class="nav-item " :class="{ 'active': route().current('mesa.index')}">
            <inertia-link :href="route('mesa.index')"
                          :active="route().current('mesa.index')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-table"></i>
                        </span>
                <span class="sidebar-text">Mesas </span>
            </inertia-link>
        </li>
        
        <li class="nav-item " :class="{ 'active': route().current('dispositivo.index')}">
                <inertia-link :href="route('dispositivo.index')"
                            :active="route().current('dispositivo.index')" class="nav-link"    @click="handleClick">
                    <span class="sidebar-icon">
                        <i class="fas fa-tablet-alt"></i>
                            </span>
                    <span class="sidebar-text">Dispositivos </span>
                </inertia-link>
            </li>
            
       
        <li class="nav-item " :class="{ 'active': route().current('user.index')}">
            <inertia-link :href="route('user.index')"
                          :active="route().current('user.index')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-users"></i>
                        </span>
                <span class="sidebar-text">Jugadores </span>
            </inertia-link>
        </li>
        <li class="nav-item " :class="{ 'active': route().current('carta.index')}">
            <inertia-link :href="route('carta.index')"
                          :active="route().current('carta.index')" class="nav-link"  @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-layer-group"></i>
                        </span>
                <span class="sidebar-text">Cartas </span>
            </inertia-link>
        </li>
      <!-- ...otros enlaces que ya tienes -->
      <li class="nav-item" :class="{ active: route().current('saldo.index') }">
        <inertia-link
          :href="route('saldo.index')"
          :active="route().current('saldo.index')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-money-check-alt"></i>
          </span>
          <span class="sidebar-text">Saldo</span>
        </inertia-link>
      </li>
     <!---- <li class="nav-item" :class="{ active: route().current('config_cajero.index') }">
        <inertia-link
          :href="route('config_cajero.index')"
          :active="route().current('config_cajero.index')"
          class="nav-link"
          @click="handleClick"
        >
          <span class="sidebar-icon">
            <i class="fas fa-money-check-alt"></i>
          </span>
          <span class="sidebar-text">Configuracion cajero</span>
        </inertia-link>
      </li> --->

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
          Salir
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
