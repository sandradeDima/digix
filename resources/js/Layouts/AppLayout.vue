<script setup>
import { ref, onMounted } from "vue";
import { Head } from "@inertiajs/vue3";
import Sidebar from "./Partials/Sidebar.vue";
import LoadingOverlay from "@/Components/Poker/LoadingOverlay.vue";
import { useLoading } from "@/composables/useLoading";

const { loading } = useLoading();

defineProps({
  title: String,
});

const collapsed = ref(false);
const isMobile = ref(false);

const toggleSidebar = () => {
  collapsed.value = !collapsed.value;
};

const closeSidebar = () => {
  if (isMobile.value) {
    collapsed.value = true;
  }
};

onMounted(() => {
  const checkMobile = () => {
    isMobile.value = window.innerWidth < 768;
    if (isMobile.value) collapsed.value = true;
  };

  checkMobile();
  window.addEventListener("resize", checkMobile);

  return () => {
    window.removeEventListener("resize", checkMobile);
  };
});
</script>

<template>
  <div id="app">
    <LoadingOverlay :show="loading" />
    <!-- Header fijo -->
    <header class="app-header">
      <button class="sidebar-toggle" @click="toggleSidebar" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon" style="padding-top: 3px;">☰</span>
      </button>
      <span class="app-title">Digix Poker</span>
    </header>

    <Head :title="title" />

    <!-- Sidebar -->
    <nav id="sidebarMenu" :class="['sidebar', { collapse: collapsed }]">
      <div class="sidebar-inner">
        <Sidebar :collapsed="collapsed" @close-sidebar="closeSidebar" />
      </div>
    </nav>

    <!-- Contenido principal -->
    <main id="content-sidebar" :class="{ collapsed: collapsed }">
      <div class="content-container">
        <slot></slot>
      </div>

      <footer class="app-footer">
        <div class="footer-content">
          <p>DIGIXPOKER</p>
        </div>
      </footer>
    </main>
  </div>
</template>

<style>
/* Reset y estilos base */
body {
  margin: 0;
  padding: 0;
  font-family: Arial, sans-serif;
}

#app {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  position: relative;
  overflow-x: hidden;
}

/* Estilos del header */
.app-header {
  background-color: #2d3748;
  color: white;
  display: flex;
  align-items: center;
  padding: 0 15px;
  height: 60px;
  width: 100%;
  position: fixed;
  top: 0;
  left: 0;
  z-index: 1050;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Estilos mejorados para el botón del menú */
.sidebar-toggle {
  background: none;
  border: none;
  color: white;
  font-size: 1.5rem;
  margin-right: 10px;
  cursor: pointer;
  padding: 5px;
  transition: background-color 0.2s ease;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
}

/* Elimina el efecto gris al hacer hover */
.sidebar-toggle:hover {
  background-color: rgba(255, 255, 255, 0.1); /* Ligero efecto hover personalizado */
}

.sidebar-toggle:active {
  background-color: rgba(255, 255, 255, 0.2); /* Efecto al hacer clic */
}

/* Mejora el icono del menú */
.navbar-toggler-icon {
  display: inline-block;
  width: 100%;
  height: 100%;
  font-size: 1.5rem;
  line-height: 1;
  text-align: center;
}

.app-title {
  font-weight: bold;
  font-size: 1.2rem;
}

/* Estilos del sidebar */
#sidebarMenu {
  width: 320px;
  background-color: #2d3748;
  color: white;
  transition: transform 0.3s ease;
  position: fixed;
  top: 60px;
  left: 0;
  bottom: 0;
  z-index: 1040;
  overflow-y: auto;
}

.sidebar-inner {
  padding: 20px 15px;
  padding-top: 70px;
}

/* Estilos del contenido principal */
#content-sidebar {
  width: 100%;
  transition: all 0.3s ease;
  min-height: calc(100vh - 60px);
  margin-top: 60px;
  padding: 20px;
  box-sizing: border-box;
}

.content-container {
  min-height: 80vh;
}

/* Estilos del footer */
.app-footer {
  background-color: white;
  border-radius: 4px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  padding: 20px;
  margin: 20px 0;
}

.footer-content {
  text-align: left;
}

/* Estilos para móvil */
@media (max-width: 767px) {
  #sidebarMenu {
    transform: translateX(-100%);
  }

  #sidebarMenu:not(.collapse) {
    transform: translateX(0);
  }
}

/* Estilos para desktop */
@media (min-width: 768px) {
  #sidebarMenu.collapse {
    transform: translateX(-320px);
  }

  #content-sidebar:not(.collapsed) {
    margin-left: 320px;
    width: calc(100% - 320px);
  }

  #content-sidebar.collapsed {
    margin-left: 0;
    width: 100%;
  }
}
</style>
