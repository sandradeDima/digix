<template>
    <ul class="nav flex-column pt-3 pt-md-0"  >
        <li class="nav-item " :class="{ 'active': route().current('admin.home')}">
            <inertia-link :href="route('admin.home')" :active="route().current('admin.home')" class="nav-link">
                        <span class="sidebar-icon">
                        <i class="fa fa-chart-bar"></i>
                        </span>
                <span class="sidebar-text">Home</span>
            </inertia-link>
        </li>
        <!-- <li class="nav-item">
            <span
                class="nav-link  collapsed  d-flex justify-content-between align-items-center"
                data-bs-toggle="collapse" data-bs-target="#submenu-app">
                <span>
                <span class="sidebar-icon">
                    <i class="fa fa-table"></i>
                </span>
                <span class="sidebar-text">Dispositivos</span>
                </span>
                <span class="link-arrow">
                <i class="fa fa-chevron-right"></i>
                </span>
            </span>
            <div class="multi-level collapse "
                    role="list" id="submenu-app" aria-expanded="false">
                <ul class="flex-column nav">
                    <li class="nav-item " :class="{ 'active': route().current('user.index')}">
                        <inertia-link :href="route('user.index')"
                                    :active="route().current('user.index')" class="nav-link">
                            <span class="sidebar-icon">
                        <i class="fas fa-house-user"></i>
                                    </span>
                            <span class="sidebar-text">Jugadores activos</span>
                        </inertia-link>
                    </li>
                   
                   
                </ul>
            </div>
        </li> -->
        <li class="nav-item " :class="{ 'active': route().current('mesa.index')}">
            <inertia-link :href="route('mesa.index')"
                          :active="route().current('mesa.index')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
                    <i class="fas fa-table"></i>
                        </span>
                <span class="sidebar-text">Mesas </span>
            </inertia-link>
        </li>
        <!-- <li class="nav-item">
            <span
                class="nav-link  collapsed  d-flex justify-content-between align-items-center"
                data-bs-toggle="collapse" data-bs-target="#submenu-app">
                <span>
                <span class="sidebar-icon">
                    <i class="fa fa-table"></i>
                </span>
                <span class="sidebar-text">Dispositivos</span>
                </span>
                <span class="link-arrow">
                <i class="fa fa-chevron-right"></i>
                </span>
            </span>
            <div class="multi-level collapse "
                    role="list" id="submenu-app" aria-expanded="false">
                <ul class="flex-column nav">
                   
                    <li class="nav-item " :class="{ 'active': route().current('dispositivo.index')}">
                        <inertia-link :href="route('dispositivo.index')"
                                    :active="route().current('dispositivo.index')" class="nav-link">
                            <span class="sidebar-icon">
                        <i class="fas fa-house-user"></i>
                                    </span>
                            <span class="sidebar-text">Dispositivos </span>
                        </inertia-link>
                    </li>
                    <li class="nav-item " :class="{ 'active': route().current('dispositivo.inactivo')}">
                        <inertia-link :href="route('dispositivo.inactivo')"
                                    :active="route().current('dispositivo.inactivo')" class="nav-link">
                            <span class="sidebar-icon">
                        <i class="fas fa-house-user"></i>
                                    </span>
                            <span class="sidebar-text">Dispositivos inactivos </span>
                        </inertia-link>
                    </li>
                   
                   
                </ul>
            </div>
        </li> -->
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
        <!-- <li class="nav-item " :class="{ 'active': route().current('ficha.index')}">
            <inertia-link :href="route('ficha.index')"
                          :active="route().current('ficha.index')" class="nav-link">
                 <span class="sidebar-icon">
               <i class="fas fa-house-user"></i>
                        </span>
                <span class="sidebar-text">Fichas </span>
            </inertia-link>
        </li> -->
        <li class="nav-item " :class="{ 'active': route().current('saldo.index')}">
            <inertia-link :href="route('saldo.index')"
                          :active="route().current('saldo.index')" class="nav-link" @click="handleClick">
                 <span class="sidebar-icon">
               <!-- <i class="fas fa-house-user"></i> -->
               <i class="fas fa-money-check-alt"></i>
               
                        </span>
                <span class="sidebar-text">Saldo </span>
            </inertia-link>
        </li>
       







 



        <!-- btn exit -->
        <li role="separator" class="dropdown-divider mt-4 mb-3 border-gray-700">
                
           
        </li>
        <li class="nav-item">
            <button
                class="btn btn-secondary d-flex align-items-center justify-content-center btn-upgrade-pro"
                @click="logout()" >
                        <span class="sidebar-icon d-inline-flex align-items-center justify-content-center">
                            <i class="fas fa-sign-out-alt"></i>
                        </span>
                Salir  
            </button>
        </li>
    </ul>
</template>

<script>
import { defineProps, defineEmits } from 'vue'

export default {
  props: {
    collapsed: Boolean,
  },


    data() {
        return {

        }
    },

    methods: {
        handleClick() {
            // Emitimos al padre para cerrar el sidebar
            this.$emit('close-sidebar')
            },

        logout() {
            this.$inertia.post(route('logout'));
        },

        ocultar_slider(){
            console.log("lñoo");
             
        }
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

@media (min-width: 992px){
    .content {
        margin-left: 320px !important;
    }
}
</style>

