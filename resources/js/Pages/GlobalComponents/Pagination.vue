<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
defineProps({
    links: Array,
    });
</script>

<template>
    <div v-if="links.length > 3">
        <div class="d-flex flex-wrap  justify-center">
            <template v-for="(link, p) in links" :key="p">
                <Link v-if="link.url!==null"
                    class="mr-1 mi-boton-paginate fondo-normal"
                    :class="{ 'fondo-activo mi-boton-paginate mr-1': link.active }" :href="link.url" >
                    <template v-if="p==0">
                        <i class="fas fa-chevron-left icon-color"></i>
                    </template>
                    <template v-if="p==links.length-1">
                        <i class="fas fa-chevron-right icon-color"></i>
                    </template>
                    <template v-if="p>0 && p<links.length-1">
                        {{link.label}}
                    </template>
                </Link>
            </template>
        </div>
    </div>
</template>

<style scoped lang="scss">
$primario: #000000;
// verde 08731D
.mi-boton-paginate{
    padding: 2px 4px;
    font-size: 1.4rem;
    border-radius: 7px;
    margin-right: 3px;
    padding-top:0;
    padding-bottom: 0;
}
.icon-color{
    color: #000000;
}

.fondo-activo{
    background-color: $primario !important;
    color: white !important;
}

.fondo-normal{
    background-color: transparent;
    color: gray;
}

</style>
