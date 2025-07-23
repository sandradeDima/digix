<script setup>
import { ref, nextTick, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3';
/*import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
*/
import Sidebar from './Partials/Sidebar.vue';

defineProps({
    title: String,
});
// defineComponents({
//     JetDropdownLink,
//     Link,
//     Sidebar
// });

const showingNavigationDropdown = ref(false);

const switchToTeam = (team) => {
    router.put(route('current-team.update'), {
        team_id: team.id,
    }, {
        preserveState: false,
    });
};

const logout = () => {
    router.post(route('logout'));
};

 
 const collapsed = ref(false)

const toggleSidebar = () => {
  collapsed.value = !collapsed.value
}

// Ocultar automáticamente cuando se hace clic en un link del sidebar en móviles
const closeSidebar = () => {
  if (window.innerWidth < 768) {
    collapsed.value = true
  }
}

// Mostrar automáticamente en escritorio
onMounted(() => {
  const updateSidebar = () => {
    collapsed.value = window.innerWidth < 768
  }
  updateSidebar()
  window.addEventListener('resize', updateSidebar)
})


</script>
<style>
#content-sidebar {
  transition: margin-left 0.3s ease;
}

@media (min-width: 768px) {
  #content-sidebar {
    margin-left: 320px; /* o el valor que necesites */
  }
}
</style>
<template>
    <div>
      <!-- Header superior -->
           
      
       <header class="bg-primary text-white d-flex align-items-start px-3 shadow"
        style="height: 60px; width: 100%; position: fixed; top: 0; left: 0; z-index: 1050;">
            <span class="me-auto mt-3">Digix Poker</span>

            <!-- BOTÓN TOGGLE -->
                   <button class="navbar-toggler text-white border-0 mt-3"
                            type="button"
                            @click="toggleSidebar"
                            aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon">☰</span>
                    </button>

                <!----<button class="navbar-toggler text-white border-0 mt-3 d-md-none" type="button"
                        @click="toggleSidebar" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon">☰</span>
                </button> -->
                <!----
                <button class="navbar-toggler   collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false"
                        aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button> -->
            </header>


        <Head :title="title" />

        <!-- <Banner />  -->
       <!---- <nav class="navbar navbar-dark navbar-theme-primary px-4 col-12 d-lg-none">
            
            <div class="d-flex align-items-center">
                <button class="navbar-toggler d-lg-none collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false"
                        aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>
        </nav> -->

        <nav id="sidebarMenu"  ref="sidebar"  
        
          :class="['sidebar bg-gray-800 text-white', { collapse: collapsed }]"
     
        data-simplebar>
            <div class="sidebar-inner px-4 pt-3" style="padding-top: 70px !important;">
                
               <!----  <div
                    class="user-card d-flex d-md-none align-items-center justify-content-between justify-content-md-center pb-4">
                   <div class="d-flex align-items-center">
                        <div class="avatar-lg me-4">
                            <img v-if="$page.props.jetstream.managesProfilePhotos"
                                 class="avatar rounded-circle"
                                 width="32" height="32" :src="$page.props.user.profile_photo_url"
                                 :alt="$page.props.auth.user.name"/>
                        </div>
                        <div class="d-block">
                            <h2 class="h5 mb-3">{{ $page.props.auth.user.name }}</h2>
                                <form @submit.prevent="logout">
                                    <button
                                        class="btn btn-secondary d-flex align-items-center justify-content-center btn-upgrade-pro"
                                        @submit.prevent="logout">
                                    <span class="sidebar-icon d-inline-flex align-items-center justify-content-center">
                                        <i class="fas fa-sign-out-alt"></i>
                                    </span>
                                        Salir
                                    </button>
                                </form>

                        </div>
                    </div>  
                    <div class="collapse-close d-md-none">
                        <a href="#sidebarMenu" data-bs-toggle="collapse"
                           data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="true"
                           aria-label="Toggle navigation">
                            <svg class="icon icon-xs" fill="currentColor" viewBox="0 0 20 20"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd"
                                      d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                      clip-rule="evenodd"></path>
                            </svg>
                        </a>
                    </div>
                </div>  --->
                <!-- sidebar -->
                    <Sidebar :collapsed="collapsed" @close-sidebar="closeSidebar" />
                <!-- end sidebar -->

            </div>
        </nav>

        <main class="content" ref="content" id="content-sidebar"  style="padding-top: 80px; ">  <!---- aqui esta todo el siderbar--->

            <nav class="navbar navbar-top navbar-expand navbar-dashboard navbar-dark ps-0 pe-2 pb-0">
                <div class="container-fluid px-0">
                    <div class="d-flex justify-content-between w-100" id="navbarSupportedContent">

                        <div style="font-size: 2rem">
                            <slot name="header"></slot>
                        </div>
                        <!-- Navbar links -->
                       
                    </div>
                </div>
            </nav>
            <section style="min-height: 80vh">
                <slot></slot>
            </section>


            <footer class="bg-white rounded shadow p-5 mb-4 mt-4">
                <div class="row">
                    <div class="col-12 col-md-4 col-xl-6 mb-4 mb-md-0">
                        <p>DIGIXPOKER</p>
                    </div>
                </div>
            </footer>
        </main>
    </div>
</template>
